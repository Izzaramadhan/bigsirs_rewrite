<?php

namespace App\Actions\MasterData\LetterType;

use App\Enums\ActiveFlag;
use App\Models\MasterData\LetterType;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class SaveLetterType
{
    /** @param array{nama: string, deskripsi?: ?string, resource?: ?string, status?: ActiveFlag} $columns */
    public function handle(array $columns, ?LetterType $letterType = null): LetterType
    {
        return DB::transaction(function () use ($columns, $letterType): LetterType {
            $locked = $letterType === null
                ? null
                : LetterType::query()->lockForUpdate()->findOrFail($letterType->id);

            $query = LetterType::query()->whereRaw('LOWER(nama) = LOWER(?)', [$columns['nama']]);
            if ($locked !== null) {
                $query->whereKeyNot($locked->id);
            }

            if ($query->lockForUpdate()->first(['id']) !== null) {
                throw ValidationException::withMessages(['name' => 'Nama surat sudah digunakan.']);
            }

            $record = $locked ?? new LetterType(['status' => ActiveFlag::Active]);
            $record->fill($columns)->save();

            return $record->refresh();
        }, 5);
    }
}
