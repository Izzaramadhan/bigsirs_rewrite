<?php

namespace App\Actions\MasterData\Warehouse;

use App\Enums\ActiveFlag;
use App\Models\MasterData\Warehouse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class SaveWarehouse
{
    /** @param array<string, mixed> $columns */
    public function handle(array $columns, ?Warehouse $warehouse = null): Warehouse
    {
        return DB::transaction(function () use ($columns, $warehouse): Warehouse {
            $locked = $warehouse === null
                ? null
                : Warehouse::query()->lockForUpdate()->findOrFail($warehouse->id);

            $code = $columns['kode'] ?? null;
            if (is_string($code) && $code !== '') {
                $codeQuery = Warehouse::query()->whereRaw('LOWER(kode) = LOWER(?)', [$code]);
                if ($locked !== null) {
                    $codeQuery->whereKeyNot($locked->id);
                }

                if ($codeQuery->lockForUpdate()->first(['id']) !== null) {
                    throw ValidationException::withMessages(['code' => 'Kode gudang sudah digunakan.']);
                }
            }

            $name = $columns['nama'] ?? null;
            if (is_string($name) && $name !== '') {
                $nameQuery = Warehouse::query()->whereRaw('LOWER(nama) = LOWER(?)', [$name]);
                if ($locked !== null) {
                    $nameQuery->whereKeyNot($locked->id);
                }

                if ($nameQuery->lockForUpdate()->first(['id']) !== null) {
                    throw ValidationException::withMessages(['name' => 'Nama gudang sudah digunakan.']);
                }
            }

            $record = $locked ?? new Warehouse([
                'status' => ActiveFlag::Active,
            ]);
            $record->fill($columns)->save();

            return $record->refresh();
        }, 5);
    }
}
