<?php

namespace App\Actions\MasterData\Building;

use App\Enums\ActiveFlag;
use App\Models\MasterData\Building;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class SaveBuilding
{
    /** @param array<string, mixed> $columns */
    public function handle(array $columns, ?Building $building = null): Building
    {
        return DB::transaction(function () use ($columns, $building): Building {
            $locked = $building === null
                ? null
                : Building::query()->lockForUpdate()->findOrFail($building->id);

            $name = $columns['nama'] ?? null;
            if (is_string($name) && $name !== '') {
                $nameQuery = Building::query()->whereRaw('LOWER(nama) = LOWER(?)', [$name]);
                if ($locked !== null) {
                    $nameQuery->whereKeyNot($locked->id);
                }

                if ($nameQuery->lockForUpdate()->first(['id']) !== null) {
                    throw ValidationException::withMessages(['name' => 'Nama gedung sudah digunakan.']);
                }
            }

            $record = $locked ?? new Building([
                'status' => ActiveFlag::Active,
            ]);
            $record->fill($columns)->save();

            return $record->refresh();
        }, 5);
    }
}
