<?php

namespace App\Actions\MasterData\Icd10Code;

use App\Enums\DeletedMarker;
use App\Models\Scopes\NotDeletedScope;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

final class Icd10CodeReferences
{
    /** Jalankan selama transaksi setelah baris ICD-10 dikunci. */
    public function exist(int $icd10CodeId): bool
    {
        if (Schema::hasTable('trx_diagnosa')) {
            $query = DB::table('trx_diagnosa')
                ->where('id_diagnosa', $icd10CodeId)
                ->where(static function (Builder $where): void {
                    $where->where('kodefikasi', 'icd_10')
                        ->orWhereNull('kodefikasi');
                });
            NotDeletedScope::constrain($query, 'deleted_at', DeletedMarker::ZeroDate);

            if ($query->lockForUpdate()->first(['id']) !== null) {
                return true;
            }
        }

        foreach (['trx_diagnosa_surveilans', 'trx_riwayat_penyakit'] as $table) {
            if (! Schema::hasTable($table)) {
                continue;
            }

            $query = DB::table($table)->where('id_diagnosa', $icd10CodeId);
            NotDeletedScope::constrain($query, 'deleted_at', DeletedMarker::ZeroDate);

            if ($query->lockForUpdate()->first(['id']) !== null) {
                return true;
            }
        }

        return false;
    }
}
