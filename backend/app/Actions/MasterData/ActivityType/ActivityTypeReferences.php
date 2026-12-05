<?php

namespace App\Actions\MasterData\ActivityType;

use App\Enums\DeletedMarker;
use App\Models\MasterData\ActivityType;
use App\Models\Scopes\NotDeletedScope;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

final class ActivityTypeReferences
{
    /** Jalankan selama transaksi setelah baris jenis kegiatan dikunci. */
    public function hasChildren(int $id): bool
    {
        return ActivityType::query()
            ->where('parent_id', $id)
            ->lockForUpdate()
            ->first(['id']) !== null;
    }

    /** Jalankan selama transaksi setelah baris jenis kegiatan dikunci. */
    public function inUse(int $id): bool
    {
        foreach ([
            'ref_grup_rad' => DeletedMarker::Null,
            'trx_jenis_kegiatan_neonatal' => DeletedMarker::Null,
        ] as $table => $marker) {
            if (! Schema::hasTable($table)) {
                continue;
            }

            $query = DB::table($table)->where('id_ref_jenis_kegiatan', $id);
            NotDeletedScope::constrain($query, 'deleted_at', $marker);

            if ($query->lockForUpdate()->first(['id_ref_jenis_kegiatan']) !== null) {
                return true;
            }
        }

        return false;
    }
}
