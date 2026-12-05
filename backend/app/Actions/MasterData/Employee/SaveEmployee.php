<?php

namespace App\Actions\MasterData\Employee;

use App\Enums\ActiveFlag;
use App\Enums\DeletedMarker;
use App\Models\MasterData\Employee;
use App\Models\MasterData\MasterPersonIndex;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

final class SaveEmployee
{
    private const SIGNATURE_DIRECTORY = 'employees/signatures';

    /**
     * @param  array<string, mixed>  $personColumns
     * @param  array<string, mixed>  $employeeColumns
     */
    public function handle(
        array $personColumns,
        array $employeeColumns,
        ?Employee $employee = null,
        ?UploadedFile $signature = null,
        bool $removeSignature = false,
    ): Employee {
        $storedPath = null;
        if ($signature !== null) {
            $uploaded = Storage::disk('public')->putFile(self::SIGNATURE_DIRECTORY, $signature);
            if ($uploaded === false || $uploaded === '') {
                throw new RuntimeException('Gagal menyimpan file tanda tangan pegawai.');
            }

            $storedPath = $uploaded;
        }
        $previousSignature = null;

        try {
            $saved = DB::transaction(function () use (
                $personColumns,
                $employeeColumns,
                $employee,
                $storedPath,
                $removeSignature,
                &$previousSignature,
            ): Employee {
                if ($employee === null) {
                    $mpi = MasterPersonIndex::create([
                        'jenis_person' => 'karyawan',
                        'status' => ActiveFlag::Active,
                        'no_hp' => '',
                        ...$personColumns,
                    ]);

                    $payload = [
                        'id_mpi' => $mpi->id,
                        'status' => ActiveFlag::Active,
                        'deleted_at' => DeletedMarker::ZERO,
                        ...$employeeColumns,
                    ];
                    if ($storedPath !== null) {
                        $payload['ttd'] = $storedPath;
                    }

                    return Employee::create($payload);
                }

                $locked = Employee::query()->whereKey($employee->id)->lockForUpdate()->firstOrFail();
                $previousSignature = $locked->ttd;

                $mpi = $locked->id_mpi !== null
                    ? MasterPersonIndex::query()->whereKey($locked->id_mpi)->lockForUpdate()->first()
                    : null;

                if ($mpi === null) {
                    $mpi = MasterPersonIndex::create([
                        'jenis_person' => 'karyawan',
                        'status' => ActiveFlag::Active,
                        'no_hp' => '',
                        ...$personColumns,
                    ]);
                    $employeeColumns['id_mpi'] = $mpi->id;
                } elseif ($personColumns !== []) {
                    $mpi->fill($personColumns)->save();
                }

                if ($storedPath !== null) {
                    $employeeColumns['ttd'] = $storedPath;
                } elseif ($removeSignature) {
                    $employeeColumns['ttd'] = null;
                }

                $employeeColumns['deleted_at'] = DeletedMarker::ZERO;

                $locked->fill($employeeColumns)->save();

                return $locked;
            }, 3);
        } catch (Throwable $exception) {
            if ($storedPath !== null && Storage::disk('public')->exists($storedPath)) {
                Storage::disk('public')->delete($storedPath);
            }

            throw $exception;
        }

        if (($storedPath !== null || $removeSignature) && $this->isManagedSignaturePath($previousSignature) && $previousSignature !== $storedPath) {
            Storage::disk('public')->delete($previousSignature);
        }

        return $saved;
    }

    private function isManagedSignaturePath(?string $path): bool
    {
        return $path !== null
            && $path !== ''
            && str_starts_with($path, self::SIGNATURE_DIRECTORY.'/')
            && ! str_contains($path, '..');
    }
}
