<?php

namespace App\Actions\MasterData\Medicine;

use App\Models\MasterData\Medicine;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class SaveMedicine
{
    public const RELATIONS = [
        'unit:id,nama,status',
        'category:id,nama,status',
        'classification:id,name,status',
        'route:id,rute_obat,status',
        'generic:id,nama_objek,status',
    ];

    /** @param array<string, mixed> $columns */
    public function handle(array $columns, ?Medicine $medicine = null): Medicine
    {
        return DB::transaction(function () use ($columns, $medicine): Medicine {
            $locked = $medicine === null
                ? null
                : Medicine::query()->lockForUpdate()->findOrFail($medicine->id);

            $code = $columns['kode'] ?? null;
            if (is_string($code) && $code !== '') {
                $codeQuery = Medicine::query()->whereRaw('LOWER(kode) = LOWER(?)', [$code]);
                if ($locked !== null) {
                    $codeQuery->whereKeyNot($locked->id);
                }

                if ($codeQuery->lockForUpdate()->first(['id']) !== null) {
                    throw ValidationException::withMessages(['code' => 'Kode obat sudah digunakan.']);
                }
            }

            $name = $columns['nama'] ?? null;
            if (is_string($name) && $name !== '') {
                $nameQuery = Medicine::query()->whereRaw('LOWER(nama) = LOWER(?)', [$name]);
                if ($locked !== null) {
                    $nameQuery->whereKeyNot($locked->id);
                }

                if ($nameQuery->lockForUpdate()->first(['id']) !== null) {
                    throw ValidationException::withMessages(['name' => 'Nama obat sudah digunakan.']);
                }
            }

            $record = $locked ?? new Medicine([
                'status' => '1',
            ]);
            $record->fill($columns)->save();

            return $record->refresh()->load(self::RELATIONS);
        }, 5);
    }
}
