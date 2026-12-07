<?php

namespace App\Actions\MasterData\RadiologyType;

use App\Models\MasterData\RadiologyType;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class SaveRadiologyType
{
    /** @param array<string, mixed> $columns */
    public function handle(array $columns, ?RadiologyType $type = null): RadiologyType
    {
        return DB::transaction(function () use ($columns, $type): RadiologyType {
            $locked = $type === null
                ? null
                : RadiologyType::query()->lockForUpdate()->findOrFail($type->id);

            $name = $columns['nama'] ?? null;
            if (is_string($name) && $name !== '') {
                $nameQuery = RadiologyType::query()->whereRaw('LOWER(nama) = LOWER(?)', [$name]);
                if ($locked !== null) {
                    $nameQuery->whereKeyNot($locked->id);
                }

                if ($nameQuery->lockForUpdate()->first(['id']) !== null) {
                    throw ValidationException::withMessages(['name' => 'Nama tipe radiologi sudah digunakan.']);
                }
            }

            $record = $locked ?? new RadiologyType([
                'status' => 1,
            ]);
            $record->fill($columns)->save();

            return $record->refresh();
        }, 5);
    }
}
