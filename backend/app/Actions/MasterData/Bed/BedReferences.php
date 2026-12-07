<?php

namespace App\Actions\MasterData\Bed;

use App\Enums\DeletedMarker;
use App\Models\Scopes\NotDeletedScope;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

final class BedReferences
{
    /** Jalankan selama transaksi setelah baris bed dikunci. */
    public function exist(int $bedId): bool
    {
        foreach ([
            ['table' => 'trx_bed', 'key' => 'id', 'marker' => DeletedMarker::ZeroDate],
            ['table' => 'trx_assesment_pra_operasi', 'key' => 'id', 'marker' => DeletedMarker::Null],
            ['table' => 'trx_jadwal_operasi', 'key' => 'id', 'marker' => DeletedMarker::Null],
            ['table' => 'trx_pengawasan_pemulihan', 'key' => 'id', 'marker' => DeletedMarker::Null],
        ] as $ref) {
            if (! Schema::hasTable($ref['table'])) {
                continue;
            }

            $query = DB::table($ref['table'])->where('id_bed', $bedId);
            NotDeletedScope::constrain($query, 'deleted_at', $ref['marker']);

            if ($query->lockForUpdate()->first([$ref['key']]) !== null) {
                return true;
            }
        }

        return false;
    }
}
