<?php

namespace App\Actions\MasterData\RadiologyGroup;

use App\Enums\DeletedMarker;
use App\Models\Scopes\NotDeletedScope;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

final class RadiologyGroupReferences
{
    /** Jalankan selama transaksi setelah baris grup radiologi dikunci. */
    public function exist(int $groupId): bool
    {
        return $this->hasActiveRows('trx_rad_detail', 'id_grup_rad', DeletedMarker::ZeroDate, $groupId)
            || $this->hasActiveRows('trx_rad_detail_image', 'id_group_rad', DeletedMarker::Null, $groupId)
            || $this->hasActiveRows('trx_rad_detail_pemeriksaan', 'id_grup_rad', DeletedMarker::ZeroDate, $groupId)
            || $this->hasActiveBillingRows($groupId);
    }

    private function hasActiveBillingRows(int $groupId): bool
    {
        if (! Schema::hasTable('trx_billing_detail') || ! Schema::hasTable('trx_rad_detail')) {
            return false;
        }

        $query = DB::table('trx_billing_detail')
            ->join('trx_rad_detail', 'trx_rad_detail.id', '=', 'trx_billing_detail.ref_id')
            ->where('trx_billing_detail.jenis', 'RAD')
            ->where('trx_rad_detail.id_grup_rad', $groupId);
        NotDeletedScope::constrain($query, 'trx_billing_detail.deleted_at', DeletedMarker::Null);

        return $query->lockForUpdate()->first(['trx_billing_detail.id']) !== null;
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
