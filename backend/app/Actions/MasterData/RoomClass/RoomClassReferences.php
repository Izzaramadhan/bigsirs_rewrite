<?php

namespace App\Actions\MasterData\RoomClass;

use App\Enums\DeletedMarker;
use App\Models\Scopes\NotDeletedScope;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

final class RoomClassReferences
{
    /** Jalankan selama transaksi setelah baris kelas dikunci. */
    public function exist(int $roomClassId): bool
    {
        foreach ([
            ['table' => 'ref_kamar', 'key' => 'id', 'marker' => DeletedMarker::ZeroDate],
            ['table' => 'ref_ruang', 'key' => 'id_ruang', 'marker' => DeletedMarker::Null],
        ] as $ref) {
            if (! Schema::hasTable($ref['table'])) {
                continue;
            }

            $query = DB::table($ref['table'])->where('id_kelas', $roomClassId);
            NotDeletedScope::constrain($query, 'deleted_at', $ref['marker']);

            if ($query->lockForUpdate()->first([$ref['key']]) !== null) {
                return true;
            }
        }

        return false;
    }
}
