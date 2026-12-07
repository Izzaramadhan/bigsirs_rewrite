<?php

namespace App\Actions\MasterData\LaboratoryGroup;

use App\Enums\DeletedMarker;
use App\Models\Scopes\NotDeletedScope;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

final class LaboratoryGroupReferences
{
    /** Jalankan selama transaksi setelah baris grup lab dikunci. */
    public function exist(int $groupId): bool
    {
        return $this->hasActiveRows('trx_lab_detail_pemeriksaan', 'id_grup_lab', DeletedMarker::Null, $groupId)
            || $this->hasActiveRows('trx_maping_lab', 'id_grup', DeletedMarker::ZeroDate, $groupId)
            || $this->hasActiveBillingRows($groupId);
    }

    private function hasActiveBillingRows(int $groupId): bool
    {
        if (! Schema::hasTable('trx_billing_detail')) {
            return false;
        }

        $query = DB::table('trx_billing_detail')
            ->where('jenis', 'LAB')
            ->where('ref_id', $groupId);
        NotDeletedScope::constrain($query, 'deleted_at', DeletedMarker::Null);

        return $query->lockForUpdate()->first(['id']) !== null;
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
