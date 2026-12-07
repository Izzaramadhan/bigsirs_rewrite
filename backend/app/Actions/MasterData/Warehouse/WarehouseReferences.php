<?php

namespace App\Actions\MasterData\Warehouse;

use App\Enums\DeletedMarker;
use App\Models\Scopes\NotDeletedScope;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

final class WarehouseReferences
{
    /** Jalankan selama transaksi setelah baris gudang dikunci. */
    public function exist(int $warehouseId): bool
    {
        return $this->usedByPolyclinic($warehouseId)
            || $this->usedByLogistics($warehouseId);
    }

    public function usedByPolyclinic(int $warehouseId): bool
    {
        return $this->hasActiveRows('ref_poliklinik', 'id_gudang', DeletedMarker::ZeroDate, $warehouseId);
    }

    public function usedByLogistics(int $warehouseId): bool
    {
        return $this->hasActiveRows('lgs_log_stok', 'id_gudang', DeletedMarker::Null, $warehouseId)
            || $this->hasActiveRows('lgs_mutasi', 'id_gudang_asal', DeletedMarker::Null, $warehouseId)
            || $this->hasActiveRows('lgs_mutasi', 'id_gudang_tujuan', DeletedMarker::Null, $warehouseId);
    }

    private function hasActiveRows(string $table, string $column, DeletedMarker $marker, int $warehouseId): bool
    {
        if (! Schema::hasTable($table)) {
            return false;
        }

        $query = DB::table($table)->where($column, $warehouseId);
        NotDeletedScope::constrain($query, 'deleted_at', $marker);

        return $query->lockForUpdate()->first(['id']) !== null;
    }
}
