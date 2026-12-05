<?php

namespace App\Actions\MasterData\ProcedureUserMapping;

use App\Enums\ActiveFlag;
use App\Models\MasterData\Employee;
use App\Models\MasterData\MedicalProcedure;
use App\Models\MasterData\ProcedureUserMapping;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class SaveProcedureUserMapping
{
    public const RELATIONS = [
        'userMappings.employee.person:id,nama',
        'userMappings.employee.position:id,kode,jabatan',
    ];

    /**
     * @param  array<int, int>|null  $employeeIds
     */
    public function handle(
        ?int $procedureId = null,
        ?array $employeeIds = null,
        ?MedicalProcedure $existingProcedure = null,
    ): MedicalProcedure {
        return DB::transaction(function () use ($procedureId, $employeeIds, $existingProcedure): MedicalProcedure {
            if ($existingProcedure === null) {
                $targetProcedureId = $procedureId ?? 0;
                $procedure = MedicalProcedure::query()->lockForUpdate()->find($targetProcedureId);

                if ($procedure === null) {
                    throw ValidationException::withMessages(['procedure_id' => 'Tindakan tidak ditemukan.']);
                }

                if ($procedure->status !== '1') {
                    throw ValidationException::withMessages(['procedure_id' => 'Tindakan yang dipilih tidak aktif.']);
                }

                $alreadyMapped = ProcedureUserMapping::query()
                    ->where('id_ref_tindakan', $procedure->id)
                    ->lockForUpdate()
                    ->first(['id']);

                if ($alreadyMapped !== null) {
                    throw ValidationException::withMessages(['procedure_id' => 'Tindakan ini sudah mempunyai mapping.']);
                }

                $this->syncEmployees($procedure, $employeeIds ?? [], collect());

                return $procedure->refresh()->load(self::RELATIONS);
            }

            $locked = MedicalProcedure::query()->lockForUpdate()->findOrFail($existingProcedure->id);

            $existingPivots = ProcedureUserMapping::query()
                ->where('id_ref_tindakan', $locked->id)
                ->lockForUpdate()
                ->get()
                ->keyBy('id_aktor');

            if ($existingPivots->isEmpty()) {
                abort(404);
            }

            if ($procedureId !== null && $procedureId !== $locked->id) {
                throw ValidationException::withMessages(['procedure_id' => 'ID tindakan tidak cocok dengan mapping yang diubah.']);
            }

            if ($employeeIds !== null) {
                $this->syncEmployees($locked, $employeeIds, $existingPivots);
            }

            return $locked->refresh()->load(self::RELATIONS);
        }, 5);
    }

    /**
     * @param  array<int, int>  $employeeIds
     * @param  Collection<int, ProcedureUserMapping>  $existingPivots
     */
    private function syncEmployees(
        MedicalProcedure $procedure,
        array $employeeIds,
        Collection $existingPivots,
    ): void {
        $masters = Employee::query()
            ->whereIn('id', $employeeIds)
            ->lockForUpdate()
            ->get(['id', 'status', 'deleted_at'])
            ->keyBy('id');

        foreach ($employeeIds as $index => $employeeId) {
            $employee = $masters->get($employeeId);
            $isPreviouslyMapped = $existingPivots->has($employeeId);

            if ($employee === null) {
                throw ValidationException::withMessages([
                    'employee_ids' => 'Pegawai yang dipilih tidak ditemukan.',
                    "employee_ids.{$index}" => 'Pegawai tidak ditemukan.',
                ]);
            }

            if (! $isPreviouslyMapped && $employee->status !== ActiveFlag::Active) {
                throw ValidationException::withMessages([
                    'employee_ids' => 'Pegawai yang baru ditambahkan harus berstatus aktif.',
                    "employee_ids.{$index}" => 'Pegawai tidak aktif.',
                ]);
            }
        }

        foreach ($existingPivots as $actorId => $pivot) {
            if (in_array((int) $actorId, $employeeIds, true)) {
                $pivot->update(['status' => 1]);
            } else {
                $pivot->update(['status' => 0]);
                $pivot->delete();
            }
        }

        foreach ($employeeIds as $employeeId) {
            if (! $existingPivots->has($employeeId)) {
                ProcedureUserMapping::create([
                    'id_ref_tindakan' => $procedure->id,
                    'id_aktor' => $employeeId,
                    'status' => 1,
                ]);
            }
        }
    }
}
