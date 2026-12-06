<?php

namespace App\Actions\MasterData\LaboratoryItem;

use App\Models\MasterData\LaboratoryItem;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class SaveLaboratoryItem
{
    /** @param array<string, mixed> $columns */
    public function handle(array $columns, ?LaboratoryItem $item = null): LaboratoryItem
    {
        return DB::transaction(function () use ($columns, $item): LaboratoryItem {
            $locked = $item === null
                ? null
                : LaboratoryItem::query()->lockForUpdate()->findOrFail($item->id);

            $name = $columns['nama'] ?? null;
            if (is_string($name) && $name !== '') {
                $nameQuery = LaboratoryItem::query()->whereRaw('LOWER(nama) = LOWER(?)', [$name]);
                if ($locked !== null) {
                    $nameQuery->whereKeyNot($locked->id);
                }

                if ($nameQuery->lockForUpdate()->first(['id']) !== null) {
                    throw ValidationException::withMessages(['name' => 'Nama item lab sudah digunakan.']);
                }
            }

            $record = $locked ?? new LaboratoryItem([
                'status' => '1',
            ]);
            $record->fill($columns)->save();

            return $record->refresh();
        }, 5);
    }
}
