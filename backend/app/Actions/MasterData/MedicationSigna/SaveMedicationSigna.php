<?php

namespace App\Actions\MasterData\MedicationSigna;

use App\Models\MasterData\MedicationSigna;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class SaveMedicationSigna
{
    /** @param array<string, mixed> $columns */
    public function handle(array $columns, ?MedicationSigna $signa = null): MedicationSigna
    {
        return DB::transaction(function () use ($columns, $signa): MedicationSigna {
            $locked = $signa === null
                ? null
                : MedicationSigna::query()->lockForUpdate()->findOrFail($signa->id);

            $name = $columns['nama'] ?? null;
            if (is_string($name) && $name !== '') {
                $nameQuery = MedicationSigna::query()->whereRaw('LOWER(nama) = LOWER(?)', [$name]);
                if ($locked !== null) {
                    $nameQuery->whereKeyNot($locked->id);
                }

                if ($nameQuery->lockForUpdate()->first(['id']) !== null) {
                    throw ValidationException::withMessages(['name' => 'Nama signa obat sudah digunakan.']);
                }
            }

            $record = $locked ?? new MedicationSigna([
                'status' => 1,
            ]);
            $record->fill($columns)->save();

            return $record->refresh();
        }, 5);
    }
}
