<?php

namespace App\Actions\MasterData\Icd10Code;

use App\Enums\ActiveFlag;
use App\Enums\DeletedMarker;
use App\Models\MasterData\Icd10Code;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class SaveIcd10Code
{
    /** @param array<string, mixed> $columns */
    public function handle(array $columns, ?Icd10Code $icd10Code = null): Icd10Code
    {
        return DB::transaction(function () use ($columns, $icd10Code): Icd10Code {
            $locked = $icd10Code === null
                ? null
                : Icd10Code::query()->whereKey($icd10Code->id)->lockForUpdate()->firstOrFail();

            $targetCode = array_key_exists('code', $columns) ? $columns['code'] : $locked?->code;
            if (is_string($targetCode) && $targetCode !== '') {
                $codeQuery = Icd10Code::query()->whereRaw('LOWER(code) = LOWER(?)', [$targetCode]);
                if ($locked !== null) {
                    $codeQuery->whereKeyNot($locked->id);
                }

                if ($codeQuery->lockForUpdate()->first(['id']) !== null) {
                    throw ValidationException::withMessages(['code' => 'Kode ICD-10 sudah digunakan.']);
                }
            }

            if (array_key_exists('code', $columns) && is_string($columns['code']) && $columns['code'] !== '') {
                $columns['code_root'] = substr(explode('.', $columns['code'], 2)[0], 0, 11);
            }

            // Pastikan baris non-arsip (termasuk data legacy dengan deleted_at bertanggal) tetap terbaca sebagai aktif/nonaktif normal.
            $columns['deleted_at'] = DeletedMarker::ZERO;

            $record = $locked ?? new Icd10Code([
                'riwayat_penyakit' => ActiveFlag::Inactive,
                'status' => ActiveFlag::Active,
            ]);
            $record->fill($columns)->save();

            return $record->refresh();
        }, 5);
    }
}
