<?php

namespace App\Actions\MasterData\MedicineUnit;

use App\Models\MasterData\MedicineUnit;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class SaveMedicineUnit
{
    /** @param array<string, mixed> $columns */
    public function handle(array $columns, ?MedicineUnit $unit = null): MedicineUnit
    {
        return DB::transaction(function () use ($columns, $unit): MedicineUnit {
            $locked = $unit === null
                ? null
                : MedicineUnit::query()->lockForUpdate()->findOrFail($unit->id);

            $name = $columns['nama'] ?? null;
            if (is_string($name) && $name !== '') {
                $nameQuery = MedicineUnit::query()->whereRaw('LOWER(nama) = LOWER(?)', [$name]);
                if ($locked !== null) {
                    $nameQuery->whereKeyNot($locked->id);
                }

                if ($nameQuery->lockForUpdate()->first(['id']) !== null) {
                    throw ValidationException::withMessages(['name' => 'Nama satuan obat sudah digunakan.']);
                }
            }

            $record = $locked ?? new MedicineUnit([
                'status' => '1',
            ]);
            $record->fill($columns)->save();

            return $record->refresh();
        }, 5);
    }
}
