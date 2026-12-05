<?php

namespace App\Actions\MasterData\Doctor;

use App\Enums\ActiveFlag;
use App\Models\MasterData\Doctor;
use App\Models\MasterData\MasterPersonIndex;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

final class SaveDoctor
{
    private const SIGNATURE_DIRECTORY = 'doctors/signatures';

    /**
     * @param  array<string, mixed>  $personColumns
     * @param  array<string, mixed>  $doctorColumns
     */
    public function handle(
        array $personColumns,
        array $doctorColumns,
        ?Doctor $doctor = null,
        ?UploadedFile $signature = null,
        bool $removeSignature = false,
    ): Doctor {
        $storedPath = null;
        if ($signature !== null) {
            $uploaded = Storage::disk('public')->putFile(self::SIGNATURE_DIRECTORY, $signature);
            if ($uploaded === false || $uploaded === '') {
                throw new RuntimeException('Gagal menyimpan file tanda tangan dokter.');
            }

            $storedPath = $uploaded;
        }
        $previousSignature = null;

        try {
            $saved = DB::transaction(function () use (
                $personColumns,
                $doctorColumns,
                $doctor,
                $storedPath,
                $removeSignature,
                &$previousSignature,
            ): Doctor {
                if ($doctor === null) {
                    $mpi = MasterPersonIndex::create([
                        'jenis_person' => 'dokter',
                        'status' => ActiveFlag::Active,
                        ...$personColumns,
                    ]);

                    $payload = [
                        'id_mpi' => $mpi->id,
                        'status' => ActiveFlag::Active,
                        ...$doctorColumns,
                    ];
                    if ($storedPath !== null) {
                        $payload['ttd'] = $storedPath;
                    }

                    return Doctor::create($payload);
                }

                $locked = Doctor::query()->whereKey($doctor->id)->lockForUpdate()->firstOrFail();
                $previousSignature = $locked->ttd;

                $mpi = $locked->id_mpi !== null
                    ? MasterPersonIndex::query()->whereKey($locked->id_mpi)->lockForUpdate()->first()
                    : null;

                if ($mpi === null) {
                    $mpi = MasterPersonIndex::create([
                        'jenis_person' => 'dokter',
                        'status' => ActiveFlag::Active,
                        'no_hp' => '',
                        ...$personColumns,
                    ]);
                    $doctorColumns['id_mpi'] = $mpi->id;
                } elseif ($personColumns !== []) {
                    $mpi->fill($personColumns)->save();
                }

                if ($storedPath !== null) {
                    $doctorColumns['ttd'] = $storedPath;
                } elseif ($removeSignature) {
                    $doctorColumns['ttd'] = null;
                }

                $locked->fill($doctorColumns)->save();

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
            && str_starts_with($path, self::SIGNATURE_DIRECTORY.'/')
            && Storage::disk('public')->exists($path);
    }
}
