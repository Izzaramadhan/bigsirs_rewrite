<?php

namespace App\Actions\MasterData\Guarantor;

use App\Enums\DeletedMarker;
use App\Models\Scopes\NotDeletedScope;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

final class GuarantorReferences
{
    /** Jalankan selama transaksi setelah baris jenis asuransi dikunci. */
    public function exist(int $id): bool
    {
        foreach ([
            'ref_pasien' => DeletedMarker::ZeroDate,
            'trx_admisi' => DeletedMarker::ZeroDate,
        ] as $table => $marker) {
            if (! Schema::hasTable($table)) {
                continue;
            }

            $query = DB::table($table)->where('id_jenis_asuransi', $id);
            NotDeletedScope::constrain($query, 'deleted_at', $marker);

            if ($query->lockForUpdate()->first(['id_jenis_asuransi']) !== null) {
                return true;
            }
        }

        return false;
    }
}
