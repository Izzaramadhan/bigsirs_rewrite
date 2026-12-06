<?php

namespace App\Actions\MasterData\LaboratoryCategory;

use App\Models\MasterData\LaboratoryCategory;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class SaveLaboratoryCategory
{
    /** @param array<string, mixed> $columns */
    public function handle(array $columns, ?LaboratoryCategory $category = null): LaboratoryCategory
    {
        return DB::transaction(function () use ($columns, $category): LaboratoryCategory {
            $locked = $category === null
                ? null
                : LaboratoryCategory::query()->lockForUpdate()->findOrFail($category->id);

            $name = $columns['nama'] ?? null;
            if (is_string($name) && $name !== '') {
                $nameQuery = LaboratoryCategory::query()->whereRaw('LOWER(nama) = LOWER(?)', [$name]);
                if ($locked !== null) {
                    $nameQuery->whereKeyNot($locked->id);
                }

                if ($nameQuery->lockForUpdate()->first(['id']) !== null) {
                    throw ValidationException::withMessages(['name' => 'Nama kategori lab sudah digunakan.']);
                }
            }

            $record = $locked ?? new LaboratoryCategory([
                'status' => '1',
            ]);
            $record->fill($columns)->save();

            return $record->refresh();
        }, 5);
    }
}
