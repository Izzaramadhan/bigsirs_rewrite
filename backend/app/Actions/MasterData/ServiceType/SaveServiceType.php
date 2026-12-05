<?php

namespace App\Actions\MasterData\ServiceType;

use App\Enums\ActiveFlag;
use App\Models\MasterData\ServiceType;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class SaveServiceType
{
    /** @param array{nama: string, tipe?: ?string, status?: ActiveFlag} $columns */
    public function handle(array $columns, ?ServiceType $serviceType = null): ServiceType
    {
        return DB::transaction(function () use ($columns, $serviceType): ServiceType {
            $locked = $serviceType === null
                ? null
                : ServiceType::query()->lockForUpdate()->findOrFail($serviceType->id);

            $query = ServiceType::query()->whereRaw('LOWER(nama) = LOWER(?)', [$columns['nama']]);
            if ($locked !== null) {
                $query->whereKeyNot($locked->id);
            }

            if ($query->lockForUpdate()->first(['id']) !== null) {
                throw ValidationException::withMessages(['name' => 'Nama jenis layanan sudah digunakan.']);
            }

            $record = $locked ?? new ServiceType(['status' => ActiveFlag::Active]);

            if ($locked === null) {
                // Kolom created_at di ref_jenis_layanan SIMRS ber-default '0000-00-00 00:00:00'.
                $record->forceFill(['created_at' => $record->freshTimestampString()]);
            }

            $record->fill($columns)->save();

            return $record->refresh();
        }, 5);
    }
}
