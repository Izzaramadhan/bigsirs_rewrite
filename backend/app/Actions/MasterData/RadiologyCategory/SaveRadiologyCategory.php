<?php

namespace App\Actions\MasterData\RadiologyCategory;

use App\Models\MasterData\RadiologyCategory;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class SaveRadiologyCategory
{
    /** @param array<string, mixed> $columns */
    public function handle(array $columns, ?RadiologyCategory $category = null): RadiologyCategory
    {
        return DB::transaction(function () use ($columns, $category): RadiologyCategory {
            $locked = $category === null
                ? null
                : RadiologyCategory::query()->lockForUpdate()->findOrFail($category->id);

            $name = $columns['nama'] ?? null;
            if (is_string($name) && $name !== '') {
                $nameQuery = RadiologyCategory::query()->whereRaw('LOWER(nama) = LOWER(?)', [$name]);
                if ($locked !== null) {
                    $nameQuery->whereKeyNot($locked->id);
                }

                if ($nameQuery->lockForUpdate()->first(['id']) !== null) {
                    throw ValidationException::withMessages(['name' => 'Nama kategori radiologi sudah digunakan.']);
                }
            }

            $record = $locked ?? new RadiologyCategory([
                'status' => '1',
            ]);
            $record->fill($columns)->save();

            return $record->refresh();
        }, 5);
    }
}
