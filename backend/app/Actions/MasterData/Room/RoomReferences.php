<?php

namespace App\Actions\MasterData\Room;

use App\Enums\DeletedMarker;
use App\Models\Scopes\NotDeletedScope;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

final class RoomReferences
{
    /** Jalankan selama transaksi setelah baris kamar dikunci. */
    public function exist(int $roomId): bool
    {
        return $this->hasBed($roomId) || $this->hasRuang($roomId);
    }

    /** Jalankan selama transaksi setelah baris kamar dikunci. */
    public function hasBed(int $roomId): bool
    {
        return $this->hasReferenceRow('ref_bed', 'id', $roomId, DeletedMarker::ZeroDate);
    }

    /** Jalankan selama transaksi setelah baris kamar dikunci. */
    public function hasRuang(int $roomId): bool
    {
        return $this->hasReferenceRow('ref_ruang', 'id_ruang', $roomId, DeletedMarker::Null);
    }

    private function hasReferenceRow(string $table, string $key, int $roomId, DeletedMarker $marker): bool
    {
        if (! Schema::hasTable($table)) {
            return false;
        }

        $query = DB::table($table)->where('id_kamar', $roomId);
        NotDeletedScope::constrain($query, 'deleted_at', $marker);

        return $query->lockForUpdate()->first([$key]) !== null;
    }
}
