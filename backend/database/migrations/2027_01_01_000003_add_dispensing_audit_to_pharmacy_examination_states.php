<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('pharmacy_examination_states')) {
            Schema::table('pharmacy_examination_states', function (Blueprint $table): void {
                if (! Schema::hasColumn('pharmacy_examination_states', 'dispensed_at')) {
                    $table->dateTime('dispensed_at')->nullable()->after('completed_by');
                }
                if (! Schema::hasColumn('pharmacy_examination_states', 'dispensed_by')) {
                    $table->integer('dispensed_by')->nullable()->after('dispensed_at');
                }
            });
        }

        if (Schema::hasTable('trx_resep')) {
            Schema::table('trx_resep', function (Blueprint $table): void {
                if (! Schema::hasColumn('trx_resep', 'penyerahan_obat')) {
                    $table->enum('penyerahan_obat', ['Belum', 'Sudah'])->default('Belum');
                }
                if (! Schema::hasColumn('trx_resep', 'petugas_penyerahan_obat')) {
                    $table->integer('petugas_penyerahan_obat')->nullable();
                }
            });
        }
    }

    public function down(): void
    {
        // Pertahankan kolom audit & historis penyerahan obat.
    }
};
