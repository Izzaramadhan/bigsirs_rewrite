<?php

namespace App\Actions\MasterData\ProcedureCategory;

use App\Models\MasterData\ProcedureCategory;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class SaveProcedureCategory
{
    /** @param array<string, mixed> $columns */
    public function handle(array $columns, ?ProcedureCategory $category = null): ProcedureCategory
    {
        return DB::transaction(function () use ($columns, $category): ProcedureCategory {
            $locked = $category === null
                ? null
                : ProcedureCategory::query()->lockForUpdate()->findOrFail($category->id);

            $name = $columns['nama'] ?? null;
            if (is_string($name) && $name !== '') {
                $nameQuery = ProcedureCategory::query()->whereRaw('LOWER(nama) = LOWER(?)', [$name]);
                if ($locked !== null) {
                    $nameQuery->whereKeyNot($locked->id);
                }

                if ($nameQuery->lockForUpdate()->first(['id']) !== null) {
                    throw ValidationException::withMessages(['name' => 'Nama kategori tindakan sudah digunakan.']);
                }
            }

            if (array_key_exists('kode', $columns) && is_string($columns['kode']) && $columns['kode'] !== '') {
                $codeQuery = ProcedureCategory::query()->whereRaw('LOWER(kode) = LOWER(?)', [$columns['kode']]);
                if ($locked !== null) {
                    $codeQuery->whereKeyNot($locked->id);
                }

                if ($codeQuery->lockForUpdate()->first(['id']) !== null) {
                    throw ValidationException::withMessages(['code' => 'Kode kategori tindakan sudah digunakan.']);
                }
            }

            $record = $locked ?? new ProcedureCategory([
                'deskripsi' => '',
                'status' => 1,
            ]);
            $record->fill($columns)->save();

            return $record->refresh();
        }, 5);
    }
}
