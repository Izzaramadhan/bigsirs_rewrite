<?php

namespace App\Actions\MasterData\MedicineRoute;

use App\Enums\DeletedMarker;
use App\Models\Scopes\NotDeletedScope;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

final class MedicineRouteReferences
{
    /** Jalankan selama transaksi setelah baris jalur masuk obat dikunci. */
    public function exist(int $routeId): bool
    {
        return $this->usedByMedicines($routeId)
            || $this->usedByPrescriptions($routeId);
    }

    public function usedByMedicines(int $routeId): bool
    {
        return $this->hasActiveRows('ref_obat', 'id_obat_jalur_masuk', DeletedMarker::Null, $routeId)
            || $this->hasActiveRows('ref_obat_ori', 'id_obat_jalur_masuk', DeletedMarker::Null, $routeId);
    }

    public function usedByPrescriptions(int $routeId): bool
    {
        return $this->hasActiveRows('trx_racikan', 'id_ref_obat_jalur_masuk', DeletedMarker::Null, $routeId)
            || $this->hasActiveRows('trx_resep_detail', 'id_ref_obat_jalur_masuk', DeletedMarker::Null, $routeId);
    }

    private function hasActiveRows(string $table, string $column, DeletedMarker $marker, int $routeId): bool
    {
        if (! Schema::hasTable($table)) {
            return false;
        }

        $query = DB::table($table)->where($column, $routeId);
        NotDeletedScope::constrain($query, 'deleted_at', $marker);

        return $query->lockForUpdate()->first(['id']) !== null;
    }
}
