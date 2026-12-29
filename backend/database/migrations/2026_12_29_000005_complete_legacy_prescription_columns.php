<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Migrasi adopsi melewati tabel SIMRS yang sudah ada. Lengkapi kolom yang
        // ditulis saat simpan resep, termasuk atribut bawaan model detail.
        $this->complete('trx_resep', [
            'detail_rujukan' => fn (Blueprint $table) => $table->text('detail_rujukan')->nullable(),
            'naratif' => fn (Blueprint $table) => $table->text('naratif')->nullable(),
            'dibawa_pulang' => fn (Blueprint $table) => $table->enum('dibawa_pulang', ['tidak', 'ya'])->default('tidak'),
            'penyerahan_obat' => fn (Blueprint $table) => $table->enum('penyerahan_obat', ['Belum', 'Sudah'])->default('Belum'),
        ]);

        $this->complete('trx_resep_detail', [
            'aturan_pakai' => fn (Blueprint $table) => $table->string('aturan_pakai')->nullable(),
            'send_bpjs' => fn (Blueprint $table) => $table->integer('send_bpjs')->nullable()->default(0),
            'jenis' => fn (Blueprint $table) => $table->string('jenis', 50)->nullable(),
            'obat_kronis' => function (Blueprint $table): void {
                $flag = $table->enum('obat_kronis', ['0', '1'])->nullable()->default('0');
                if (Schema::getConnection()->getDriverName() === 'mysql') {
                    $flag->charset('latin1')->collation('latin1_swedish_ci');
                }
            },
            'id_satuan' => fn (Blueprint $table) => $table->integer('id_satuan')->nullable(),
        ]);

        $this->complete('trx_racikan', [
            'aturan_pakai' => fn (Blueprint $table) => $table->string('aturan_pakai')->nullable(),
            'dibawa_pulang' => fn (Blueprint $table) => $table->enum('dibawa_pulang', ['ya', 'tidak'])->nullable(),
        ]);
    }

    /** @param array<string, Closure(Blueprint): mixed> $columns */
    private function complete(string $name, array $columns): void
    {
        if (! Schema::hasTable($name)) {
            return;
        }

        $missing = array_diff_key($columns, array_flip(Schema::getColumnListing($name)));
        if ($missing !== []) {
            Schema::table($name, function (Blueprint $table) use ($missing): void {
                foreach ($missing as $add) {
                    $add($table);
                }
            });
        }
    }

    public function down(): void
    {
        // Pertahankan data resep dan kolom yang mungkin sudah ada sebelum migrasi.
    }
};
