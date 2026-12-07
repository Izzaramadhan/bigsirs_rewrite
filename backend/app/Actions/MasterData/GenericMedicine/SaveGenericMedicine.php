<?php

namespace App\Actions\MasterData\GenericMedicine;

use App\Models\MasterData\GenericMedicine;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class SaveGenericMedicine
{
    /** @param array<string, mixed> $columns */
    public function handle(array $columns, ?GenericMedicine $generic = null): GenericMedicine
    {
        return DB::transaction(function () use ($columns, $generic): GenericMedicine {
            $locked = $generic === null
                ? null
                : GenericMedicine::query()->lockForUpdate()->findOrFail($generic->id);

            $name = $columns['nama_objek'] ?? null;
            if (is_string($name) && $name !== '') {
                $nameQuery = GenericMedicine::query()->whereRaw('LOWER(nama_objek) = LOWER(?)', [$name]);
                if ($locked !== null) {
                    $nameQuery->whereKeyNot($locked->id);
                }

                if ($nameQuery->lockForUpdate()->first(['id']) !== null) {
                    throw ValidationException::withMessages(['name' => 'Nama generik sudah terdaftar.']);
                }
            }

            $record = $locked ?? new GenericMedicine([
                'status' => 1,
            ]);
            $record->fill($columns)->save();

            return $record->refresh();
        }, 5);
    }
}
