<?php

namespace App\Actions\MasterData\Medicine;

use App\Enums\DeletedMarker;
use App\Models\Scopes\NotDeletedScope;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

final class MedicineReferences
{
    /** Jalankan selama transaksi setelah baris obat dikunci. */
    public function exist(int $medicineId): bool
    {
        return $this->hasActiveRows('lgs_faktur_detail', 'id_obat', DeletedMarker::Null, $medicineId)
            || $this->hasActiveStockRows($medicineId)
            || $this->hasActivePackageRows($medicineId)
            || $this->hasActiveRows('trx_obat_masuk_detail', 'id_obat', DeletedMarker::ZeroDate, $medicineId)
            || $this->hasActiveRows('trx_resep_surveilans', 'id_obat', DeletedMarker::ZeroDate, $medicineId);
    }

    private function hasActiveStockRows(int $medicineId): bool
    {
        if (! Schema::hasTable('lgs_log_stok') || ! Schema::hasTable('lgs_faktur_detail')) {
            return false;
        }

        $query = DB::table('lgs_log_stok')
            ->join('lgs_faktur_detail', 'lgs_faktur_detail.id', '=', 'lgs_log_stok.id_lgs_faktur_detail')
            ->where('lgs_faktur_detail.id_obat', $medicineId);
        NotDeletedScope::constrain($query, 'lgs_log_stok.deleted_at', DeletedMarker::Null);

        return $query->lockForUpdate()->first(['lgs_log_stok.id']) !== null;
    }

    private function hasActiveRows(string $table, string $column, DeletedMarker $marker, int $medicineId): bool
    {
        if (! Schema::hasTable($table)) {
            return false;
        }

        $query = DB::table($table)->where($column, $medicineId);
        NotDeletedScope::constrain($query, 'deleted_at', $marker);

        return $query->lockForUpdate()->first(['id']) !== null;
    }

    private function hasActivePackageRows(int $medicineId): bool
    {
        if (! Schema::hasTable('map_paket_obat')) {
            return false;
        }

        $query = DB::table('map_paket_obat')
            ->where('id_ref_obat', $medicineId)
            ->where(static function (Builder $where): void {
                $where->whereNull('deleted_at')
                    ->orWhere('deleted_at', '')
                    ->orWhere('deleted_at', DeletedMarker::ZERO);
            });

        return $query->lockForUpdate()->first(['id']) !== null;
    }
}
