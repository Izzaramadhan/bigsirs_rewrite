<?php

namespace App\Actions\MasterData\RadiologyItem;

use App\Models\MasterData\RadiologyItem;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class SaveRadiologyItem
{
    /** @param array<string, mixed> $columns */
    public function handle(array $columns, ?RadiologyItem $item = null): RadiologyItem
    {
        return DB::transaction(function () use ($columns, $item): RadiologyItem {
            $locked = $item === null
                ? null
                : RadiologyItem::query()->lockForUpdate()->findOrFail($item->id);

            $name = $columns['nama'] ?? null;
            if (is_string($name) && $name !== '') {
                $nameQuery = RadiologyItem::query()->whereRaw('LOWER(nama) = LOWER(?)', [$name]);
                if ($locked !== null) {
                    $nameQuery->whereKeyNot($locked->id);
                }

                if ($nameQuery->lockForUpdate()->first(['id']) !== null) {
                    throw ValidationException::withMessages(['name' => 'Nama item radiologi sudah digunakan.']);
                }
            }

            $record = $locked ?? new RadiologyItem([
                'status' => 1,
            ]);
            $record->fill($columns)->save();

            return $record->refresh();
        }, 5);
    }
}
