<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('trx_pemeriksaan_obsteri_bidan')) {
            Schema::create('trx_pemeriksaan_obsteri_bidan', function (Blueprint $table): void {
                $table->increments('id');
                $table->unsignedInteger('id_visit')->index();
                $table->unsignedInteger('id_bidan')->default(0)->index();
                $table->string('tanggal', 20)->nullable();
                $table->string('jam', 20)->nullable();
                $table->string('keluhan_utama', 255)->nullable();
                $table->string('hpht', 20)->nullable();
                $table->string('hpl', 20)->nullable();
                $table->string('usia_kehamilan_minggu', 10)->nullable();
                $table->string('usia_kehamilan_hari', 10)->nullable();
                $table->json('payload')->nullable();
                $table->unsignedTinyInteger('status')->default(1);
                $table->timestamps();
            });

            return;
        }

        Schema::table('trx_pemeriksaan_obsteri_bidan', function (Blueprint $table): void {
            if (! Schema::hasColumn('trx_pemeriksaan_obsteri_bidan', 'id_bidan')) {
                $table->unsignedInteger('id_bidan')->default(0)->index();
            }
            if (! Schema::hasColumn('trx_pemeriksaan_obsteri_bidan', 'tanggal')) {
                $table->string('tanggal', 20)->nullable();
            }
            if (! Schema::hasColumn('trx_pemeriksaan_obsteri_bidan', 'jam')) {
                $table->string('jam', 20)->nullable();
            }
            if (! Schema::hasColumn('trx_pemeriksaan_obsteri_bidan', 'keluhan_utama')) {
                $table->string('keluhan_utama', 255)->nullable();
            }
            if (! Schema::hasColumn('trx_pemeriksaan_obsteri_bidan', 'hpht')) {
                $table->string('hpht', 20)->nullable();
            }
            if (! Schema::hasColumn('trx_pemeriksaan_obsteri_bidan', 'hpl')) {
                $table->string('hpl', 20)->nullable();
            }
            if (! Schema::hasColumn('trx_pemeriksaan_obsteri_bidan', 'usia_kehamilan_minggu')) {
                $table->string('usia_kehamilan_minggu', 10)->nullable();
            }
            if (! Schema::hasColumn('trx_pemeriksaan_obsteri_bidan', 'usia_kehamilan_hari')) {
                $table->string('usia_kehamilan_hari', 10)->nullable();
            }
            if (! Schema::hasColumn('trx_pemeriksaan_obsteri_bidan', 'payload')) {
                $table->json('payload')->nullable();
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('trx_pemeriksaan_obsteri_bidan')) {
            return;
        }

        Schema::table('trx_pemeriksaan_obsteri_bidan', function (Blueprint $table): void {
            $dropCols = array_values(array_filter(
                ['id_bidan', 'tanggal', 'jam', 'keluhan_utama', 'hpht', 'hpl', 'usia_kehamilan_minggu', 'usia_kehamilan_hari', 'payload'],
                static fn (string $col): bool => Schema::hasColumn('trx_pemeriksaan_obsteri_bidan', $col),
            ));

            if ($dropCols !== []) {
                $table->dropColumn($dropCols);
            }
        });
    }
};
