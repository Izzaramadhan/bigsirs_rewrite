<?php

namespace App\Actions\MasterData\Village;

use App\Enums\DeletedMarker;
use App\Models\Scopes\NotDeletedScope;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

final class VillageReferences
{
    /** Jalankan selama transaksi setelah baris kelurahan dikunci. */
    public function exist(int $id): bool
    {
        foreach ([
            'master_person_index' => DeletedMarker::ZeroDate,
            'tbl_profile' => DeletedMarker::None,
            'ref_tb_wilayah' => DeletedMarker::None,
        ] as $table => $marker) {
            // Dump SIMRS berisi tabel terkait. SQLite hanya memuat migration.
            if (! Schema::hasTable($table)) {
                continue;
            }

            $value = $table === 'master_person_index' ? (string) $id : $id;
            $query = DB::table($table)->where('id_kelurahan', $value);
            NotDeletedScope::constrain($query, 'deleted_at', $marker);

            if ($query->lockForUpdate()->first(['id_kelurahan']) !== null) {
                return true;
            }
        }

        return false;
    }
}
