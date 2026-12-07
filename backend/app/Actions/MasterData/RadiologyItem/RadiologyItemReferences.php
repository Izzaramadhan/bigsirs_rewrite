<?php

namespace App\Actions\MasterData\RadiologyItem;

use App\Enums\DeletedMarker;
use App\Models\Scopes\NotDeletedScope;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

final class RadiologyItemReferences
{
    /** Jalankan selama transaksi setelah baris item radiologi dikunci. */
    public function exist(int $itemId): bool
    {
        return $this->hasActiveRows('trx_rad_detail_pemeriksaan', 'id_item_rad', DeletedMarker::ZeroDate, $itemId);
    }

    private function hasActiveRows(string $table, string $column, DeletedMarker $marker, int $itemId): bool
    {
        if (! Schema::hasTable($table)) {
            return false;
        }

        $query = DB::table($table)->where($column, $itemId);
        NotDeletedScope::constrain($query, 'deleted_at', $marker);

        return $query->lockForUpdate()->first(['id']) !== null;
    }
}
