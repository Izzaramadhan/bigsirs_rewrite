<?php

namespace App\Actions\MasterData\ProcedurePackage;

use App\Enums\DeletedMarker;
use App\Models\Scopes\NotDeletedScope;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

final class ProcedurePackageReferences
{
    /** Jalankan selama transaksi setelah baris paket tindakan dikunci. */
    public function exist(int $packageId): bool
    {
        $checks = [
            ['table' => 'trx_paket_tindakan', 'column' => 'id_ref_paket_tindakan', 'marker' => DeletedMarker::Null],
        ];

        foreach ($checks as $check) {
            if (! Schema::hasTable($check['table'])) {
                continue;
            }

            $query = DB::table($check['table'])->where($check['column'], $packageId);
            NotDeletedScope::constrain($query, 'deleted_at', $check['marker']);

            if ($query->lockForUpdate()->first(['id']) !== null) {
                return true;
            }
        }

        return false;
    }
}
