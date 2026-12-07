<?php

namespace App\Actions\MasterData\RadiologyItemGroup;

use App\Models\MasterData\RadiologyItemGroup;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class SaveRadiologyItemGroup
{
    /** @param array<string, mixed> $columns */
    public function handle(array $columns, ?RadiologyItemGroup $group = null): RadiologyItemGroup
    {
        return DB::transaction(function () use ($columns, $group): RadiologyItemGroup {
            $locked = $group === null
                ? null
                : RadiologyItemGroup::query()->lockForUpdate()->findOrFail($group->id);

            $name = $columns['nama'] ?? null;
            if (is_string($name) && $name !== '') {
                $nameQuery = RadiologyItemGroup::query()->whereRaw('LOWER(nama) = LOWER(?)', [$name]);
                if ($locked !== null) {
                    $nameQuery->whereKeyNot($locked->id);
                }

                if ($nameQuery->lockForUpdate()->first(['id']) !== null) {
                    throw ValidationException::withMessages(['name' => 'Nama kelompok item radiologi sudah digunakan.']);
                }
            }

            $record = $locked ?? new RadiologyItemGroup([
                'status' => '1',
            ]);
            $record->fill($columns)->save();

            return $record->refresh();
        }, 5);
    }
}
