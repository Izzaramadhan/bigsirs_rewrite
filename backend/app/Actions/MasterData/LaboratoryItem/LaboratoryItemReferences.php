<?php

namespace App\Actions\MasterData\LaboratoryItem;

use App\Enums\DeletedMarker;
use App\Models\Scopes\NotDeletedScope;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

final class LaboratoryItemReferences
{
    /** Jalankan selama transaksi setelah baris item lab dikunci. */
    public function exist(int $itemId): bool
    {
        return $this->hasActiveRows('map_grup_item_lab', 'id_item', DeletedMarker::ZeroDate, $itemId)
            || $this->hasActiveRows('trx_lab_detail_pemeriksaan', 'id_item_lab', DeletedMarker::Null, $itemId)
            || $this->hasActiveRows('trx_maping_lab', 'id_item', DeletedMarker::ZeroDate, $itemId);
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
