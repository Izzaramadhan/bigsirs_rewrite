<?php

namespace App\Actions\Examination;

use App\Models\Admission\Visit;
use App\Models\Examination\Odontogram;
use App\Models\Examination\PatientIcd9;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class SavePatientIcd9
{
    public function __construct(private readonly VisitFinder $finder) {}

    /** @param array<string, mixed> $columns */
    public function handle(int $visitId, array $columns, ?int $recordId = null): PatientIcd9
    {
        return DB::transaction(function () use ($visitId, $columns, $recordId): PatientIcd9 {
            $visit = $this->finder->findOrFail($visitId, ['polyclinic'], lock: true);
            $this->finder->assertServiceEditable($visit);

            $existing = null;
            if ($recordId !== null) {
                $existing = PatientIcd9::query()
                    ->where('id_visit', $visit->id)
                    ->where('status', 1)
                    ->whereKey($recordId)
                    ->lockForUpdate()
                    ->first();

                if (! $existing instanceof PatientIcd9) {
                    throw (new ModelNotFoundException)->setModel(PatientIcd9::class, [$recordId]);
                }
            }

            $targetIcd9Id = $columns['has_icd9_id']
                ? (int) $columns['id_icd_9']
                : ($existing instanceof PatientIcd9 ? $existing->id_icd_9 : 0);

            $targetOdontogramId = $columns['has_odontogram_id']
                ? (int) ($columns['id_odontogram'] ?? 0)
                : ($existing instanceof PatientIcd9 ? $existing->id_odontogram : 0);

            if ($targetOdontogramId > 0) {
                $ownsOdontogram = Odontogram::query()
                    ->whereKey($targetOdontogramId)
                    ->where('id_visit', $visit->id)
                    ->where('status', 1)
                    ->lockForUpdate()
                    ->exists();

                if (! $ownsOdontogram) {
                    throw ValidationException::withMessages([
                        'odontogram_id' => ['Data odontogram yang dipilih bukan milik kunjungan ini atau sudah tidak aktif.'],
                    ]);
                }
            }

            $defaultGroup = $this->resolveDefaultGroup($visit, $targetOdontogramId);
            $targetGroup = $columns['has_group']
                ? (string) $columns['group']
                : ($targetOdontogramId > 0 ? 'gigi' : ($existing instanceof PatientIcd9 ? $existing->group : $defaultGroup));

            $duplicate = PatientIcd9::query()
                ->where('id_visit', $visit->id)
                ->where('id_icd_9', $targetIcd9Id)
                ->where('id_odontogram', $targetOdontogramId)
                ->where('status', 1)
                ->when($existing !== null, static fn (Builder $q): Builder => $q->where('id', '!=', $existing->id))
                ->lockForUpdate()
                ->exists();

            if ($duplicate) {
                throw ValidationException::withMessages([
                    'icd9_id' => ['Kode prosedur ICD-9 tersebut sudah tercatat pada kunjungan ini.'],
                ]);
            }

            $attributes = [
                'id_visit' => $visit->id,
                'id_icd_9' => $targetIcd9Id,
                'id_odontogram' => $targetOdontogramId,
                'group' => $targetGroup,
                'status' => 1,
            ];

            if ($existing instanceof PatientIcd9) {
                $existing->fill($attributes);
                $existing->save();
                $this->finder->markVisitInProgress($visit);

                return $existing->load(['icd9:id,kode,nama,status', 'odontogram:id,id_visit,no_gigi,kategori_gigi,status']);
            }

            $created = PatientIcd9::create([
                ...$attributes,
                'created_at' => now('Asia/Jakarta'),
            ]);
            $this->finder->markVisitInProgress($visit);

            return $created->load(['icd9:id,kode,nama,status', 'odontogram:id,id_visit,no_gigi,kategori_gigi,status']);
        });
    }

    private function resolveDefaultGroup(Visit $visit, int $odontogramId): string
    {
        if ($odontogramId > 0) {
            return 'gigi';
        }

        $poli = $visit->polyclinic;
        if ($poli !== null && str_contains(strtolower($poli->nama), 'gigi')) {
            return 'gigi';
        }

        return 'umum';
    }
}
