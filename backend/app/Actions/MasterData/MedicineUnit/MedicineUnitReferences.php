<?php

namespace App\Actions\MasterData\MedicineUnit;

use App\Enums\DeletedMarker;
use App\Models\Scopes\NotDeletedScope;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

final class MedicineUnitReferences
{
    /** Jalankan selama transaksi setelah baris satuan obat dikunci. */
    public function exist(int $unitId): bool
    {
        return $this->hasActiveRows('ref_obat', 'id_satuan_obat', DeletedMarker::Null, $unitId)
            || $this->hasActiveRows('ref_obat_ori', 'id_satuan_obat', DeletedMarker::Null, $unitId);
    }

    private function hasActiveRows(string $table, string $column, DeletedMarker $marker, int $unitId): bool
    {
        if (! Schema::hasTable($table)) {
            return false;
        }

        $query = DB::table($table)->where($column, $unitId);
        NotDeletedScope::constrain($query, 'deleted_at', $marker);

        return $query->lockForUpdate()->first(['id']) !== null;
    }
}
