<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['ref_kelurahan', 'ref_jabatan', 'ref_grup_rad', 'ref_generik', 'ref_item_lab', 'ref_obat', 'ref_pasien'] as $table) {
            $column = collect(Schema::getColumns($table))->firstWhere('name', 'deleted_at');
            if (! $column) {
                continue;
            }

            if (! $column['nullable'] || str_starts_with((string) $column['default'], '0000-00-00')) {
                Schema::table($table, function (Blueprint $blueprint) use ($column): void {
                    $blueprint->{$column['type_name']}('deleted_at')->nullable()->change();
                });
            }

            DB::table($table)->whereRaw("CAST(deleted_at AS CHAR) = '0000-00-00 00:00:00'")
                ->update(['deleted_at' => null]);
        }

        if (Schema::hasColumn('ref_poliklinik', 'jenis')) {
            $jenis = collect(Schema::getColumns('ref_poliklinik'))->firstWhere('name', 'jenis');
            DB::table('ref_poliklinik')->whereIn('jenis', ['', '2'])
                ->update(['jenis' => $jenis['nullable'] ? null : 'rawat-jalan']);
        }

        // Status kosong tidak membuktikan bahwa baris aktif. Status antrean 2 sah di SIMRS.
        foreach (['trx_antrian', 'ref_jenis_diet', 'ref_spesialisasi'] as $table) {
            if (Schema::hasColumn($table, 'status')) {
                DB::table($table)->whereIn('status', $table === 'trx_antrian' ? [''] : ['', '2'])
                    ->update(['status' => '0']);
            }
        }
    }

    public function down(): void
    {
        // Nilai lama tidak dapat dibedakan dari nilai valid setelah normalisasi.
    }
};
