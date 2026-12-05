<?php

namespace App\Actions\MasterData\Position;

use App\Models\MasterData\Employee;
use Illuminate\Support\Facades\Schema;

final class PositionReferences
{
    /** Jalankan selama transaksi setelah baris jabatan dikunci. */
    public function exist(int $positionId): bool
    {
        if (! Schema::hasTable('ref_pegawai')) {
            return false;
        }

        return Employee::query()
            ->where('id_jabatan', $positionId)
            ->lockForUpdate()
            ->first(['id']) !== null;
    }
}
