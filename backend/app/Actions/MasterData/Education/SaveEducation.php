<?php

namespace App\Actions\MasterData\Education;

use App\Enums\ActiveFlag;
use App\Models\MasterData\Education;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class SaveEducation
{
    /** @param array{pendidikan: string, status?: ActiveFlag} $columns */
    public function handle(array $columns, ?Education $education = null): Education
    {
        return DB::transaction(function () use ($columns, $education): Education {
            $locked = $education === null
                ? null
                : Education::query()->lockForUpdate()->findOrFail($education->id);

            $query = Education::query()->whereRaw('LOWER(pendidikan) = LOWER(?)', [$columns['pendidikan']]);
            if ($locked !== null) {
                $query->whereKeyNot($locked->id);
            }

            if ($query->lockForUpdate()->first(['id']) !== null) {
                throw ValidationException::withMessages(['name' => 'Nama pendidikan sudah digunakan.']);
            }

            $record = $locked ?? new Education(['status' => ActiveFlag::Active]);
            $record->fill($columns)->save();

            return $record->refresh();
        }, 5);
    }
}
