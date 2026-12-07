<?php

namespace App\Actions\MasterData\Supplier;

use App\Models\MasterData\Supplier;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class SaveSupplier
{
    /** @param array<string, mixed> $columns */
    public function handle(array $columns, ?Supplier $supplier = null): Supplier
    {
        return DB::transaction(function () use ($columns, $supplier): Supplier {
            $locked = $supplier === null
                ? null
                : Supplier::query()->lockForUpdate()->findOrFail($supplier->id);

            $name = $columns['nama'] ?? null;
            if (is_string($name) && $name !== '') {
                $nameQuery = Supplier::query()->whereRaw('LOWER(nama) = LOWER(?)', [$name]);
                if ($locked !== null) {
                    $nameQuery->whereKeyNot($locked->id);
                }

                if ($nameQuery->lockForUpdate()->first(['id']) !== null) {
                    throw ValidationException::withMessages(['name' => 'Nama supplier sudah digunakan.']);
                }
            }

            $record = $locked ?? new Supplier([
                'status' => 1,
            ]);
            $record->fill($columns)->save();

            return $record->refresh();
        }, 5);
    }
}
