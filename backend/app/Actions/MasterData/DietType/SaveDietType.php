<?php

namespace App\Actions\MasterData\DietType;

use App\Enums\ActiveFlag;
use App\Models\MasterData\DietType;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class SaveDietType
{
    /** @param array{nama: string, deskripsi?: ?string, status?: ActiveFlag} $columns */
    public function handle(array $columns, ?DietType $dietType = null): DietType
    {
        return DB::transaction(function () use ($columns, $dietType): DietType {
            $locked = $dietType === null
                ? null
                : DietType::query()->lockForUpdate()->findOrFail($dietType->id);

            $query = DietType::query()->whereRaw('LOWER(nama) = LOWER(?)', [$columns['nama']]);
            if ($locked !== null) {
                $query->whereKeyNot($locked->id);
            }

            if ($query->lockForUpdate()->first(['id']) !== null) {
                throw ValidationException::withMessages(['name' => 'Nama asuhan gizi sudah digunakan.']);
            }

            $record = $locked ?? new DietType(['status' => ActiveFlag::Active]);
            $record->fill($columns)->save();

            return $record->refresh();
        }, 5);
    }
}
