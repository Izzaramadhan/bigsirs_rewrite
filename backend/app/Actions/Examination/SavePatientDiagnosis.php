<?php

namespace App\Actions\Examination;

use App\Enums\PolyclinicServiceType;
use App\Models\Admission\Visit;
use App\Models\Examination\Odontogram;
use App\Models\Examination\PatientDiagnosis;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class SavePatientDiagnosis
{
    public function __construct(private readonly VisitFinder $finder) {}

    /** @param array<string, mixed> $columns */
    public function handle(int $visitId, array $columns, ?int $diagnosisId = null): PatientDiagnosis
    {
        return DB::transaction(function () use ($visitId, $columns, $diagnosisId): PatientDiagnosis {
            $visit = $this->finder->findOrFail($visitId, ['polyclinic'], lock: true);
            $this->finder->assertServiceEditable($visit);

            $existing = null;
            if ($diagnosisId !== null) {
                $existing = PatientDiagnosis::query()
                    ->where('id_visit', $visit->id)
                    ->where('status', 1)
                    ->whereKey($diagnosisId)
                    ->lockForUpdate()
                    ->first();

                if (! $existing instanceof PatientDiagnosis) {
                    throw (new ModelNotFoundException)->setModel(PatientDiagnosis::class, [$diagnosisId]);
                }
            }

            $targetIcd10Id = $columns['has_diagnosis_id']
                ? (int) $columns['id_diagnosa']
                : ($existing instanceof PatientDiagnosis ? $existing->id_diagnosa : 0);

            if ($existing instanceof PatientDiagnosis && $this->isIntegrationSynced($existing) && $targetIcd10Id !== $existing->id_diagnosa) {
                throw ValidationException::withMessages([
                    'diagnosis_id' => ['Diagnosis sudah terkirim ke integrasi (IHS/FHIR/INA-CBG) sehingga kode ICD-10 tidak dapat diganti.'],
                ]);
            }

            $targetOdontogramId = $columns['has_odontogram_id']
                ? $columns['id_odontogram']
                : ($existing instanceof PatientDiagnosis ? $existing->id_odontogram : null);

            if ($targetOdontogramId !== null) {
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
                : ($targetOdontogramId !== null ? 'gigi' : ($existing instanceof PatientDiagnosis ? $existing->group : $defaultGroup));

            $targetKategori = $columns['has_kategori']
                ? (string) $columns['kategori']
                : ($existing instanceof PatientDiagnosis ? $existing->kategori : 'Sekunder');

            $targetKasus = $columns['has_kasus']
                ? (string) $columns['kasus']
                : ($existing instanceof PatientDiagnosis ? $existing->kasus : 'Kasus Baru');

            $targetJenis = $columns['has_jenis']
                ? $columns['jenis_diagnosis']
                : ($existing instanceof PatientDiagnosis ? $existing->jenis_diagnosis : 'kerja');

            $targetCatatan = $columns['has_catatan']
                ? (string) $columns['catatan']
                : ($existing instanceof PatientDiagnosis ? $existing->catatan : '');

            // Cek duplikasi kode ICD-10 + odontogram pada visit yang sama
            $duplicate = PatientDiagnosis::query()
                ->where('id_visit', $visit->id)
                ->where('id_diagnosa', $targetIcd10Id)
                ->where('status', 1)
                ->when(
                    $targetOdontogramId !== null,
                    static fn (Builder $q): Builder => $q->where('id_odontogram', $targetOdontogramId),
                    static fn (Builder $q): Builder => $q->whereNull('id_odontogram'),
                )
                ->when($existing !== null, static fn (Builder $q): Builder => $q->where('id', '!=', $existing->id))
                ->lockForUpdate()
                ->exists();

            if ($duplicate) {
                throw ValidationException::withMessages([
                    'diagnosis_id' => ['Diagnosis ICD-10 tersebut sudah tercatat pada kunjungan ini.'],
                ]);
            }

            // Satu kunjungan hanya boleh memiliki satu diagnosis Primer aktif
            if ($targetKategori === 'Primer') {
                $otherPrimerExists = PatientDiagnosis::query()
                    ->where('id_visit', $visit->id)
                    ->where('kategori', 'Primer')
                    ->where('status', 1)
                    ->when($existing !== null, static fn (Builder $q): Builder => $q->where('id', '!=', $existing->id))
                    ->lockForUpdate()
                    ->exists();

                if ($otherPrimerExists) {
                    throw ValidationException::withMessages([
                        'type' => ['Kunjungan ini sudah memiliki diagnosis Utama (Primer). Ubah diagnosis Primer sebelumnya ke Sekunder terlebih dahulu.'],
                    ]);
                }
            }

            $attributes = [
                'id_visit' => $visit->id,
                'id_diagnosa' => $targetIcd10Id,
                'id_odontogram' => $targetOdontogramId,
                'kasus' => $targetKasus,
                'group' => $targetGroup,
                'kategori' => $targetKategori,
                'jenis_diagnosis' => $targetJenis,
                'catatan' => $targetCatatan,
                'kodefikasi' => 'icd_10',
                'status' => 1,
            ];

            if ($existing instanceof PatientDiagnosis) {
                $existing->fill($attributes);
                $existing->save();
                $this->finder->markVisitInProgress($visit);

                return $existing->load(['icd10:id,code,nama,status', 'odontogram:id,id_visit,no_gigi,kategori_gigi,status']);
            }

            $now = now('Asia/Jakarta');
            $created = PatientDiagnosis::create([
                ...$attributes,
                'created_at' => $now,
            ]);
            $this->finder->markVisitInProgress($visit);

            return $created->load(['icd10:id,code,nama,status', 'odontogram:id,id_visit,no_gigi,kategori_gigi,status']);
        });
    }

    private function isIntegrationSynced(PatientDiagnosis $diagnosis): bool
    {
        return ($diagnosis->status_send_inacbg !== null && (int) $diagnosis->status_send_inacbg !== 0)
            || trim((string) ($diagnosis->ihs_id ?? '')) !== ''
            || trim((string) ($diagnosis->fhir_id ?? '')) !== '';
    }

    private function resolveDefaultGroup(Visit $visit, ?int $odontogramId): string
    {
        if ($odontogramId !== null) {
            return 'gigi';
        }

        $poli = $visit->polyclinic;
        if ($poli?->jenis === PolyclinicServiceType::RawatInap) {
            return 'ranap';
        }
        if ($poli !== null && str_contains(strtolower($poli->nama), 'gigi')) {
            return 'gigi';
        }

        return 'umum';
    }
}
