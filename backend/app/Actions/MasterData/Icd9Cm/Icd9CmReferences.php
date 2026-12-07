<?php

namespace App\Actions\MasterData\Icd9Cm;

use App\Enums\DeletedMarker;
use App\Models\MasterData\Icd9Cm;
use App\Models\Scopes\NotDeletedScope;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

final class Icd9CmReferences
{
    /** Jalankan selama transaksi setelah baris ICD-9 dikunci. */
    public function exist(Icd9Cm $icd9Cm): bool
    {
        if (Schema::hasTable('trx_icd_9')) {
            $query = DB::table('trx_icd_9')->where('id_icd_9', $icd9Cm->id);
            NotDeletedScope::constrain($query, 'deleted_at', DeletedMarker::ZeroDate);

            if ($query->lockForUpdate()->first(['id']) !== null) {
                return true;
            }
        }

        if (Schema::hasTable('trx_diagnosa')) {
            $query = DB::table('trx_diagnosa')
                ->where('id_diagnosa', $icd9Cm->id)
                ->where('kodefikasi', 'icd_9');
            NotDeletedScope::constrain($query, 'deleted_at', DeletedMarker::ZeroDate);

            if ($query->lockForUpdate()->first(['id']) !== null) {
                return true;
            }
        }

        if (Schema::hasTable('ref_tarif_tindakan') && $icd9Cm->kode !== '') {
            $query = DB::table('ref_tarif_tindakan')->where('icd9_code', $icd9Cm->kode);
            NotDeletedScope::constrain($query, 'deleted_at', DeletedMarker::ZeroDate);

            if ($query->lockForUpdate()->first(['id']) !== null) {
                return true;
            }
        }

        return false;
    }
}
