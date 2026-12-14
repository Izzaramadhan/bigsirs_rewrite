<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('lgs_faktur')) {
            return;
        }

        DB::table('lgs_faktur')
            ->where('status', 1)
            ->whereNull('deleted_at')
            ->whereRaw('ROUND(COALESCE(total, 0), 2) = 0')
            ->where(static function ($query): void {
                $query->where('lunas', '!=', 1)->orWhereNull('lunas');
            })
            ->update([
                'lunas' => 1,
                'jumlah_bayar' => DB::raw('COALESCE(jumlah_bayar, 0)'),
                'jatuh_tempo' => null,
                'tanggal_lunas' => DB::raw('COALESCE(tanggal_lunas, tanggal)'),
            ]);
    }

    public function down(): void
    {
        // Tidak membalikkan pelunasan faktur Rp0 agar konsistensi status tetap terjaga.
    }
};
