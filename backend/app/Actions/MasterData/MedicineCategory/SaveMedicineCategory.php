<?php

namespace App\Actions\MasterData\MedicineCategory;

use App\Models\MasterData\MedicineCategory;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class SaveMedicineCategory
{
    /** @param array<string, mixed> $columns */
    public function handle(array $columns, ?MedicineCategory $category = null): MedicineCategory
    {
        return DB::transaction(function () use ($columns, $category): MedicineCategory {
            $locked = $category === null
                ? null
                : MedicineCategory::query()->lockForUpdate()->findOrFail($category->id);

            $name = $columns['nama'] ?? null;
            if (is_string($name) && $name !== '') {
                $nameQuery = MedicineCategory::query()->whereRaw('LOWER(nama) = LOWER(?)', [$name]);
                if ($locked !== null) {
                    $nameQuery->whereKeyNot($locked->id);
                }

                if ($nameQuery->lockForUpdate()->first(['id']) !== null) {
                    throw ValidationException::withMessages(['name' => 'Nama kategori obat sudah digunakan.']);
                }
            }

            $record = $locked ?? new MedicineCategory([
                'status' => '1',
            ]);
            $record->fill($columns)->save();

            return $record->refresh();
        }, 5);
    }
}
