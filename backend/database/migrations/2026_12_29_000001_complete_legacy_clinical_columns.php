<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $this->complete('ref_item_lab', [
            'lionic_code' => fn (Blueprint $table) => $table->string('lionic_code', 10)->nullable(),
            'lionic_name' => fn (Blueprint $table) => $table->string('lionic_name')->nullable(),
            'lionic_link' => fn (Blueprint $table) => $table->text('lionic_link')->nullable(),
        ]);

        $this->complete('trx_admisi', [
            'nama_keluarga_dekat' => fn (Blueprint $table) => $table->string('nama_keluarga_dekat')->nullable(),
            'hubungan_keluarga_dekat' => fn (Blueprint $table) => $table->string('hubungan_keluarga_dekat')->nullable(),
            'nohp_keluarga_dekat' => fn (Blueprint $table) => $table->string('nohp_keluarga_dekat')->nullable(),
            'alamat_keluarga_dekat' => fn (Blueprint $table) => $table->string('alamat_keluarga_dekat')->nullable(),
        ]);

        $this->complete('trx_rad_detail_pemeriksaan', [
            'status_cetak_resume' => fn (Blueprint $table) => $table->integer('status_cetak_resume')->nullable(),
        ]);

        $this->complete('trx_tindakan_waktu_penatalasana_vk', [
            'jml_tdk_pagi' => fn (Blueprint $table) => $table->integer('jml_tdk_pagi')->default(0),
            'jml_tdk_siang' => fn (Blueprint $table) => $table->integer('jml_tdk_siang')->default(0),
            'jml_tdk_malam' => fn (Blueprint $table) => $table->integer('jml_tdk_malam')->default(0),
        ]);
    }

    /** @param array<string, Closure(Blueprint): mixed> $columns */
    private function complete(string $name, array $columns): void
    {
        if (! Schema::hasTable($name)) {
            return;
        }

        Schema::table($name, function (Blueprint $table) use ($name, $columns): void {
            foreach ($columns as $column => $add) {
                if (! Schema::hasColumn($name, $column)) {
                    $add($table);
                }
            }
        });
    }

    public function down(): void
    {
        // Kolom bisa sudah berisi data SIMRS sebelum migrasi ini.
    }
};
