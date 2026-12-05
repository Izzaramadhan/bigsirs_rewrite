<?php

namespace App\Actions\MasterData\Occupation;

use App\Enums\ActiveFlag;
use App\Models\MasterData\Occupation;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class SaveOccupation
{
    /** @param array{pekerjaan: string, status?: ActiveFlag} $columns */
    public function handle(array $columns, ?Occupation $occupation = null): Occupation
    {
        return DB::transaction(function () use ($columns, $occupation): Occupation {
            $locked = $occupation === null
                ? null
                : Occupation::query()->lockForUpdate()->findOrFail($occupation->id);

            $query = Occupation::query()->whereRaw('LOWER(pekerjaan) = LOWER(?)', [$columns['pekerjaan']]);
            if ($locked !== null) {
                $query->whereKeyNot($locked->id);
            }

            if ($query->lockForUpdate()->first(['id']) !== null) {
                throw ValidationException::withMessages(['name' => 'Nama pekerjaan sudah digunakan.']);
            }

            $record = $locked ?? new Occupation(['status' => ActiveFlag::Active]);
            $record->fill($columns)->save();

            return $record->refresh();
        }, 5);
    }
}
