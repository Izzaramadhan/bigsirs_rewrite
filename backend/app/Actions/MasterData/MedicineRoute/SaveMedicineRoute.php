<?php

namespace App\Actions\MasterData\MedicineRoute;

use App\Models\MasterData\MedicineRoute;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class SaveMedicineRoute
{
    /** @param array<string, mixed> $columns */
    public function handle(array $columns, ?MedicineRoute $route = null): MedicineRoute
    {
        return DB::transaction(function () use ($columns, $route): MedicineRoute {
            $locked = $route === null
                ? null
                : MedicineRoute::query()->lockForUpdate()->findOrFail($route->id);

            $name = $columns['rute_obat'] ?? null;
            if (is_string($name) && $name !== '') {
                $nameQuery = MedicineRoute::query()->whereRaw('LOWER(rute_obat) = LOWER(?)', [$name]);
                if ($locked !== null) {
                    $nameQuery->whereKeyNot($locked->id);
                }

                if ($nameQuery->lockForUpdate()->first(['id']) !== null) {
                    throw ValidationException::withMessages(['name' => 'Nama jalur masuk obat sudah digunakan.']);
                }
            }

            $record = $locked ?? new MedicineRoute([
                'status' => 1,
            ]);
            $record->fill($columns)->save();

            return $record->refresh();
        }, 5);
    }
}
