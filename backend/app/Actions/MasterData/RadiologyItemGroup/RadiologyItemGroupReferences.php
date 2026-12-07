<?php

namespace App\Actions\MasterData\RadiologyItemGroup;

use App\Enums\DeletedMarker;
use App\Models\Scopes\NotDeletedScope;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

final class RadiologyItemGroupReferences
{
    /** Jalankan selama transaksi setelah baris kelompok item radiologi dikunci. */
    public function blockingReason(int $groupId): ?string
    {
        if ($this->hasActiveRows('ref_item_rad', 'id_kelompok_item_rad', DeletedMarker::ZeroDate, $groupId)) {
            return 'Kelompok item radiologi masih digunakan oleh item radiologi. Gunakan fitur nonaktifkan status.';
        }

        if ($this->hasActiveRows('map_grup_kelompok_rad', 'id_kelompok_rad', DeletedMarker::ZeroDate, $groupId)) {
            return 'Kelompok item radiologi masih digunakan oleh grup radiologi. Gunakan fitur nonaktifkan status.';
        }

        if ($this->hasActiveRows('trx_rad_detail_pemeriksaan', 'id_kelompok_item_rad', DeletedMarker::ZeroDate, $groupId)) {
            return 'Kelompok item radiologi masih digunakan oleh transaksi radiologi.';
        }

        return null;
    }

    private function hasActiveRows(string $table, string $column, DeletedMarker $marker, int $groupId): bool
    {
        if (! Schema::hasTable($table)) {
            return false;
        }

        $query = DB::table($table)->where($column, $groupId);
        NotDeletedScope::constrain($query, 'deleted_at', $marker);

        return $query->lockForUpdate()->first(['id']) !== null;
    }
}
