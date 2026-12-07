<?php

namespace App\Actions\MasterData\MedicationSigna;

use App\Enums\DeletedMarker;
use App\Models\Scopes\NotDeletedScope;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

final class MedicationSignaReferences
{
    /** Jalankan selama transaksi setelah baris signa obat dikunci. */
    public function exist(?string $signaName): bool
    {
        $normalized = trim((string) $signaName);
        if ($normalized === '') {
            return false;
        }

        return $this->hasActiveSignaUsage('trx_racikan', DeletedMarker::Null, $normalized)
            || $this->hasActiveSignaUsage('trx_resep_detail', DeletedMarker::Null, $normalized)
            || $this->hasActiveSignaUsage('trx_resep_surveilans', DeletedMarker::ZeroDate, $normalized);
    }

    private function hasActiveSignaUsage(string $table, DeletedMarker $marker, string $signaName): bool
    {
        if (! Schema::hasTable($table)) {
            return false;
        }

        $query = DB::table($table)->whereRaw('LOWER(TRIM(signa)) = LOWER(?)', [$signaName]);
        NotDeletedScope::constrain($query, 'deleted_at', $marker);

        return $query->lockForUpdate()->first(['id']) !== null;
    }
}
