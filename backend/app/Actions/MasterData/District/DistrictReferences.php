<?php

namespace App\Actions\MasterData\District;

use App\Enums\DeletedMarker;
use App\Models\Scopes\NotDeletedScope;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

final class DistrictReferences
{
    /** Jalankan selama transaksi setelah baris kecamatan dikunci. */
    public function exist(string $id): bool
    {
        foreach ([
            'ref_kelurahan' => DeletedMarker::ZeroDate,
            'master_person_index' => DeletedMarker::ZeroDate,
            'tbl_profile' => DeletedMarker::None,
            'ref_tb_wilayah' => DeletedMarker::None,
        ] as $table => $marker) {
            if (! Schema::hasTable($table) || ($table === 'tbl_profile' && ! ctype_digit($id))) {
                continue;
            }

            $query = DB::table($table)->where('id_kecamatan', $id);
            NotDeletedScope::constrain($query, 'deleted_at', $marker);

            if ($query->lockForUpdate()->first(['id_kecamatan']) !== null) {
                return true;
            }
        }

        return false;
    }
}
