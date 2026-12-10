<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * Mengadopsi tabel billing rawat jalan dan sumber order klinis SIMRS sesuai DDL
 * eksisting agar instalasi baru (termasuk trigger INSERTJASPELTDK di MySQL) dan
 * database SIMRS produksi tetap identik.
 */
return new class extends Migration
{
    public function up(): void
    {
        $isMysql = DB::connection()->getDriverName() === 'mysql';

        if (! Schema::hasTable('trx_billing')) {
            Schema::create('trx_billing', function (Blueprint $table) use ($isMysql): void {
                $table->engine = 'InnoDB';
                $table->charset = 'latin1';
                $table->collation = 'latin1_swedish_ci';

                $table->integer('id', true);
                $table->integer('id_admisi');
                $table->integer('id_visit')->nullable();
                $table->integer('id_user')->nullable();
                $table->string('no_invoice', 255)->nullable();
                $table->date('tgl_transaksi')->nullable();
                $table->integer('cara_bayar')->nullable();
                $table->text('catatan')->nullable();
                $table->bigInteger('kembali')->nullable();
                $table->bigInteger('bayar')->nullable();
                $table->enum('status_lunas', ['belum bayar', 'kurang bayar', 'sudah bayar', 'menunggu bayar'])
                    ->default('belum bayar');
                $table->bigInteger('total_bayar')->nullable();
                $table->enum('status', ['0', '1'])->default('1');
                $table->dateTime('created_at')->useCurrent();
                if ($isMysql) {
                    $table->dateTime('updated_at')->nullable()->useCurrentOnUpdate();
                } else {
                    $table->dateTime('updated_at')->nullable();
                }
                $table->dateTime('deleted_at')->nullable();
                $table->bigInteger('diskon')->nullable();

                $table->index('id_admisi', $isMysql ? 'id_admisi' : null, 'btree');
                $table->index('id_visit', $isMysql ? 'id_visit' : null, 'btree');
            });
        }

        if (! Schema::hasTable('trx_billing_detail')) {
            Schema::create('trx_billing_detail', function (Blueprint $table) use ($isMysql): void {
                $table->engine = 'InnoDB';
                $table->charset = 'latin1';
                $table->collation = 'latin1_swedish_ci';

                $table->bigInteger('id', true);
                $table->integer('id_billing')->nullable();
                $table->enum('jenis', ['TDK', 'LAB', 'RAD', 'OBT', 'ADM', 'INP', 'RCK', 'AMB'])->nullable();
                $table->integer('ref_id')->nullable()->comment('diisi dengan id ref_tindakan / ref_lab / ref_rad / ref_lab_gigi');
                $table->string('kode', 255)->nullable();
                $table->string('nama', 255)->nullable();
                $table->float('harga')->nullable();
                $table->integer('jumlah_item')->nullable();
                $table->float('total')->nullable();
                $table->enum('status_lunas', ['belum bayar', 'kurang bayar', 'sudah bayar'])->nullable();
                $table->dateTime('updated_at')->nullable();
                $table->timestamp('created_at')->useCurrent();
                $table->dateTime('deleted_at')->nullable();
                $table->smallInteger('status')->default(1);
                $table->smallInteger('id_user')->nullable();
                $table->integer('diskon')->nullable();
                $table->integer('sub_total');
                $table->integer('id_visit')->nullable();
                $table->string('cara_bayar', 45)->nullable();
                $table->integer('ref_id_trx_tindakan')->nullable();
                $table->integer('id_billing_detail_diskon')->nullable();
                $table->bigInteger('harga_jaspel')->nullable();
                $table->string('koas', 255)->nullable();
                $table->integer('ref_id_trx_lab')->nullable();
                $table->integer('id_trx_resep')->nullable();
                $table->string('kode_billing', 255)->nullable();

                $table->index('id_billing', $isMysql ? 'id_billing' : null, 'btree');
                $table->index('id_visit', $isMysql ? 'id_visit' : null, 'btree');
                $table->index('ref_id', $isMysql ? 'ref_id' : null);
                $table->index('id_billing_detail_diskon', $isMysql ? 'id_billing_detail_diskon' : null);
                $table->index('ref_id_trx_lab', $isMysql ? 'ref_id_trx_lab' : null);
                $table->index('ref_id_trx_tindakan', $isMysql ? 'ref_id_trx_tindakan' : null);
            });
        }

        if (! Schema::hasTable('trx_billing_detail_diskon')) {
            Schema::create('trx_billing_detail_diskon', function (Blueprint $table) use ($isMysql): void {
                $table->engine = 'InnoDB';
                $table->charset = 'utf8';
                $table->collation = 'utf8_general_ci';

                $table->integer('id', true);
                $table->integer('id_billing')->nullable();
                $table->integer('diskon_total')->nullable();
                $table->integer('harga_total')->nullable();
                $table->integer('total_bayar')->nullable();
                $table->integer('sisa_bayar')->nullable();
                $table->text('catatan')->nullable();
                $table->enum('status', ['0', '1'])->nullable()->default('1');
                $table->timestamp('created_at')->nullable()->useCurrent();
                $table->dateTime('updated_at')->nullable();
                $table->dateTime('deleted_at')->nullable();
                $table->integer('id_user')->nullable();
                $table->integer('checklist_ke')->nullable();
                $table->string('cara_bayar', 45)->nullable();
                $table->dateTime('tgl_transaksi')->nullable();
                $table->string('no_invoice', 45)->nullable();

                $table->index('id_billing', $isMysql ? 'id_billing' : null);
            });
        }

        if (! Schema::hasTable('trx_tindakan')) {
            Schema::create('trx_tindakan', function (Blueprint $table) use ($isMysql): void {
                $table->engine = 'InnoDB';
                $table->charset = 'latin1';
                $table->collation = 'latin1_swedish_ci';

                $table->integer('id', true);
                $table->integer('id_visit');
                $table->integer('id_tindakan');
                $table->integer('id_odontogram')->nullable();
                $table->integer('qty')->nullable()->default(1);
                $table->integer('diskon');
                $table->enum('group', ['umum', 'gigi', 'ranap']);
                $table->text('keterangan')->nullable();
                $table->timestamp('created_at')->useCurrent();
                $table->dateTime('updated_at');
                $table->dateTime('deleted_at');
                $table->integer('id_user')->nullable();
                $table->integer('status')->default(1);
                $table->timestamp('create_time_stamp')->useCurrent();
                $table->enum('jenis_kala', ['1', '2', '3', '4'])->nullable();

                $table->index('id_visit', $isMysql ? 'id_visit' : null, 'btree');
                $table->index('id_tindakan', $isMysql ? 'id_tindakan' : null, 'btree');
                $table->index('id_odontogram', $isMysql ? 'id_odontogram' : null);
            });
        }

        if (! Schema::hasTable('trx_racikan')) {
            Schema::create('trx_racikan', function (Blueprint $table): void {
                $table->engine = 'InnoDB';
                $table->charset = 'utf8mb4';
                $table->collation = 'utf8mb4_unicode_ci';

                $table->integer('id', true);
                $table->string('name', 255);
                $table->decimal('jml_item', 10, 0)->default(0);
                $table->decimal('jml_item_farmasi', 10, 0)->nullable()->default(0);
                $table->string('signa', 100)->nullable();
                $table->bigInteger('harga')->nullable();
                $table->text('catatan');
                $table->text('keterangan');
                $table->enum('cek_farmasi', ['0', '1'])->nullable()->default('0');
                $table->date('tgl_mulai_pemberian')->nullable();
                $table->date('tgl_selesai_pemberian')->nullable();
                $table->integer('approve')->nullable()->default(1);
                $table->timestamp('created_at')->useCurrent();
                $table->dateTime('updated_at')->nullable();
                $table->dateTime('deleted_at')->nullable();
                $table->integer('status')->default(1);
                $table->integer('id_user')->nullable();
                $table->string('aturan_pakai', 255)->nullable();
                $table->integer('id_ref_obat_jalur_masuk')->nullable();
                $table->enum('dibawa_pulang', ['ya', 'tidak'])->nullable();
            });
        }

        if (! Schema::hasTable('trx_resep')) {
            Schema::create('trx_resep', function (Blueprint $table) use ($isMysql): void {
                $table->engine = 'InnoDB';
                $table->charset = 'utf8mb4';
                $table->collation = 'utf8mb4_unicode_ci';

                $table->integer('id', true);
                $table->integer('id_visit');
                $table->integer('dokter_pengirim')->nullable();
                $table->integer('apoteker')->nullable();
                $table->integer('asisten_apoteker')->nullable();
                $table->text('keterangan')->nullable();
                $table->text('detail_rujukan')->nullable();
                $table->enum('status_resep', ['order', 'proses', 'selesai', 'menunggu_bayar'])->nullable()->default('order');
                $table->timestamp('created_at')->useCurrent();
                $table->dateTime('updated_at');
                $table->dateTime('deleted_at');
                $table->integer('status')->default(1);
                $table->integer('id_user')->nullable();
                $table->timestamp('create_time_stamp')->useCurrent();
                $table->enum('penyerahan_obat', ['Belum', 'Sudah'])->default('Belum');
                $table->integer('petugas_penyerahan_obat')->nullable();
                $table->text('naratif')->nullable();
                $table->enum('dibawa_pulang', ['tidak', 'ya'])->default('tidak');
                $table->string('ihs_id', 255)->nullable();

                $table->index('id_visit', $isMysql ? 'id_visit' : null, 'btree');
            });
        }

        if (! Schema::hasTable('trx_resep_detail')) {
            Schema::create('trx_resep_detail', function (Blueprint $table) use ($isMysql): void {
                $table->engine = 'InnoDB';
                $table->charset = 'utf8mb4';
                $table->collation = 'utf8mb4_unicode_ci';

                $table->integer('id', true);
                $table->integer('id_resep');
                $table->integer('id_racikan')->nullable();
                $table->integer('id_lgs_log_stok');
                $table->decimal('jml_item', 10, 0)->default(0);
                $table->decimal('jml_item_farmasi', 10, 0)->nullable()->default(0);
                $table->string('signa', 100)->nullable();
                $table->text('catatan');
                $table->text('fungsi')->nullable();
                $table->text('keterangan');
                $table->enum('cek_farmasi', ['0', '1'])->nullable()->default('0');
                $table->date('tgl_mulai_pemberian')->nullable();
                $table->date('tgl_selesai_pemberian')->nullable();
                $table->integer('approve')->nullable()->default(1);
                $table->timestamp('created_at')->useCurrent();
                $table->dateTime('updated_at')->nullable();
                $table->dateTime('deleted_at')->nullable();
                $table->integer('status')->default(1);
                $table->integer('id_user')->nullable();
                $table->string('aturan_pakai', 255)->nullable();
                $table->integer('id_ref_obat_jalur_masuk')->nullable();
                $table->float('signa1_bpjs')->nullable();
                $table->float('signa2_bpjs')->nullable();
                $table->integer('send_bpjs')->nullable()->default(0);
                $table->string('jenis', 50)->nullable();
                if ($isMysql) {
                    $table->enum('obat_kronis', ['0', '1'])->nullable()->default('0')->charset('latin1')->collation('latin1_swedish_ci');
                } else {
                    $table->enum('obat_kronis', ['0', '1'])->nullable()->default('0');
                }
                $table->text('ihs_id')->nullable();
                $table->integer('id_satuan')->nullable();

                $table->index('id_lgs_log_stok', $isMysql ? 'id_lgs_log_stok' : null, 'btree');
                $table->index('id_racikan', $isMysql ? 'id_racikan' : null, 'btree');
                $table->index('id_resep', $isMysql ? 'id_resep' : null, 'btree');
            });
        }

        if (! Schema::hasTable('trx_lab')) {
            Schema::create('trx_lab', function (Blueprint $table) use ($isMysql): void {
                $table->engine = 'InnoDB';
                $table->charset = 'utf8mb4';
                $table->collation = 'utf8mb4_unicode_ci';

                $table->integer('id', true);
                $table->integer('id_visit')->nullable();
                $table->integer('dokter_pengirim')->nullable();
                $table->integer('dokter_lab')->nullable();
                $table->integer('laboran')->nullable();
                $table->text('keterangan')->nullable();
                $table->text('detail_rujukan')->nullable();
                $table->enum('status_pemeriksaan', ['proses', 'selesai'])->default('proses');
                $table->text('resume')->nullable();
                $table->timestamp('created_at')->useCurrent();
                if ($isMysql) {
                    $table->dateTime('updated_at')->nullable()->useCurrentOnUpdate();
                } else {
                    $table->dateTime('updated_at')->nullable();
                }
                $table->dateTime('deleted_at')->nullable();
                $table->integer('status')->nullable()->default(1);
                $table->integer('id_user')->nullable();
                $table->dateTime('waktu_ambil_sample')->nullable();
                $table->timestamp('create_time_stamp')->useCurrent();
                $table->dateTime('waktu_pelaporan')->nullable();
                $table->string('no_register', 255)->nullable();
                $table->string('jenis', 50)->nullable();
                $table->text('ihs_id')->nullable();

                $table->index('id_visit', $isMysql ? 'id_visit' : null, 'btree');
                $table->index('dokter_pengirim', $isMysql ? 'dokter_pengirim' : null, 'btree');
                $table->index('dokter_lab', $isMysql ? 'dokter_lab' : null, 'btree');
                $table->index('laboran', $isMysql ? 'laboran' : null, 'btree');
            });
        }

        if (! Schema::hasTable('trx_lab_detail_pemeriksaan')) {
            Schema::create('trx_lab_detail_pemeriksaan', function (Blueprint $table) use ($isMysql): void {
                $table->engine = 'InnoDB';
                $table->charset = 'utf8mb4';
                $table->collation = 'utf8mb4_unicode_ci';

                $table->integer('id', true);
                $table->integer('id_trx_lab')->nullable();
                $table->integer('id_grup_lab')->nullable();
                $table->integer('id_item_lab')->nullable();
                $table->text('hasil')->nullable();
                $table->text('catatan')->nullable();
                $table->text('keterangan')->nullable();
                $table->enum('status_normal', ['0', '1', '2', '3'])->nullable()->default('1');
                $table->enum('status_pemeriksaan', ['proses', 'selesai', 'update'])->nullable()->default('proses');
                $table->timestamp('created_at')->useCurrent();
                if ($isMysql) {
                    $table->dateTime('updated_at')->nullable()->useCurrentOnUpdate();
                } else {
                    $table->dateTime('updated_at')->nullable();
                }
                $table->dateTime('deleted_at')->nullable();
                $table->integer('status')->nullable()->default(1);
                $table->integer('id_user')->nullable();
                $table->text('fhir_content')->nullable();
                $table->enum('status_kritis', ['tidak', 'kritis'])->nullable()->default('tidak');
                $table->text('nama_grup_lab')->nullable();
                $table->binary('ihs_id', 255)->nullable();
                $table->string('fhir_id', 255)->nullable();
                $table->string('keterangan_nilai_rujukan', 100)->nullable();
                $table->string('observation_id', 255)->nullable();
                $table->string('diagnostic_report_id', 255)->nullable();

                $table->index('id_trx_lab', $isMysql ? 'id_trx_lab' : null, 'btree');
                $table->index('id_grup_lab', $isMysql ? 'id_grup_lab' : null, 'btree');
                $table->index('id_item_lab', $isMysql ? 'id_item_lab' : null, 'btree');
            });
        }

        if (! Schema::hasTable('trx_rad')) {
            Schema::create('trx_rad', function (Blueprint $table) use ($isMysql): void {
                $table->engine = 'InnoDB';
                $table->charset = 'utf8mb4';
                $table->collation = 'utf8mb4_unicode_ci';

                $table->integer('id', true);
                $table->integer('id_visit')->nullable();
                $table->integer('dokter_pengirim')->nullable();
                $table->integer('dokter_rad')->nullable();
                $table->integer('radiografer')->nullable();
                $table->text('keterangan')->nullable();
                $table->text('detail_rujukan')->nullable();
                $table->enum('status_pemeriksaan', ['proses', 'selesai'])->nullable()->default('proses');
                $table->timestamp('created_at')->useCurrent();
                if ($isMysql) {
                    $table->dateTime('updated_at')->default('0000-00-00 00:00:00')->useCurrentOnUpdate();
                } else {
                    $table->dateTime('updated_at')->default('0000-00-00 00:00:00');
                }
                $table->dateTime('deleted_at');
                $table->enum('status', ['1', '0'])->nullable()->default('1');
                $table->integer('id_user')->nullable();
                $table->timestamp('create_time_stamp')->useCurrent();
                $table->dateTime('waktu_periksa')->nullable();
                $table->text('catatan')->nullable();
                $table->text('ihs_id')->nullable();
                $table->string('accession_number', 100)->nullable();

                $table->index('id_visit', $isMysql ? 'id_visit' : null);
                $table->index('dokter_pengirim', $isMysql ? 'dokter_pengirim' : null);
                $table->index('dokter_rad', $isMysql ? 'dokter_rad' : null);
                $table->index('radiografer', $isMysql ? 'radiografer' : null);
            });
        }

        if (! Schema::hasTable('trx_rad_detail')) {
            Schema::create('trx_rad_detail', function (Blueprint $table) use ($isMysql): void {
                $table->engine = 'InnoDB';
                $table->charset = 'utf8mb4';
                $table->collation = 'utf8mb4_unicode_ci';

                $table->integer('id', true);
                $table->integer('id_trx_rad')->nullable();
                $table->integer('id_grup_rad')->nullable();
                $table->text('keterangan')->nullable();
                $table->smallInteger('status_pemeriksaan')->nullable();
                $table->smallInteger('interpretasi')->default(0);
                $table->timestamp('created_at')->useCurrent();
                if ($isMysql) {
                    $table->dateTime('updated_at')->default('0000-00-00 00:00:00')->useCurrentOnUpdate();
                } else {
                    $table->dateTime('updated_at')->default('0000-00-00 00:00:00');
                }
                $table->dateTime('deleted_at');
                $table->enum('status', ['1', '0'])->nullable()->default('1');
                $table->integer('id_user')->nullable();

                $table->index('id_trx_rad', $isMysql ? 'id_trx_rad' : null);
                $table->index('id_grup_rad', $isMysql ? 'id_grup_rad' : null);
            });
        }

        if (! Schema::hasTable('trx_rad_detail_pemeriksaan')) {
            Schema::create('trx_rad_detail_pemeriksaan', function (Blueprint $table) use ($isMysql): void {
                $table->engine = 'InnoDB';
                $table->charset = 'utf8mb4';
                $table->collation = 'utf8mb4_unicode_ci';

                $table->integer('id', true);
                $table->integer('id_trx_rad')->nullable();
                $table->integer('id_grup_rad')->nullable();
                $table->integer('id_kelompok_item_rad')->nullable();
                $table->integer('id_item_rad')->nullable();
                $table->text('hasil')->nullable();
                $table->text('catatan')->nullable();
                $table->text('keterangan')->nullable();
                $table->enum('status_normal', ['0', '1', '2'])->nullable()->default('1');
                $table->enum('status_pemeriksaan', ['0', '1'])->nullable();
                $table->timestamp('created_at')->useCurrent();
                if ($isMysql) {
                    $table->dateTime('updated_at')->default('0000-00-00 00:00:00')->useCurrentOnUpdate();
                } else {
                    $table->dateTime('updated_at')->default('0000-00-00 00:00:00');
                }
                $table->dateTime('deleted_at');
                $table->enum('status', ['1', '0'])->nullable()->default('1');
                $table->integer('id_user')->nullable();
                $table->enum('status_hasil', ['Tidak Kritis', 'Kritis'])->nullable();
                $table->text('ihs_id')->nullable();
                $table->text('diagnostic_report_id')->nullable();
                $table->integer('status_cetak_resume')->nullable();

                $table->index('id_trx_rad', $isMysql ? 'id_trx_rad' : null);
                $table->index('id_grup_rad', $isMysql ? 'id_grup_rad' : null);
                $table->index('id_kelompok_item_rad', $isMysql ? 'id_kelompok_item_rad' : null);
                $table->index('id_item_rad', $isMysql ? 'id_item_rad' : null);
            });
        }

        if ($isMysql) {
            $connection = DB::connection();
            $exists = $connection->table('information_schema.TRIGGERS')
                ->where('TRIGGER_SCHEMA', $connection->getDatabaseName())
                ->where('TRIGGER_NAME', 'INSERTJASPELTDK')
                ->where('EVENT_OBJECT_TABLE', 'trx_billing_detail')
                ->exists();

            if (! $exists) {
                $connection->unprepared('SET @bigsirs_saved_billing_trigger_sql_mode = @@SESSION.sql_mode');
                try {
                    $connection->unprepared("SET SESSION sql_mode = 'STRICT_TRANS_TABLES,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION'");
                    $connection->unprepared(<<<'SQL'
CREATE TRIGGER `INSERTJASPELTDK` BEFORE INSERT ON `trx_billing_detail` FOR EACH ROW BEGIN
 BEGIN
     IF NEW.jenis = 'TDK' THEN
       SET NEW.harga_jaspel =
       (
	SELECT map_tarif_tindakan_komponen.harga
	FROM map_tarif_tindakan_komponen
	JOIN map_jenis_tarif_komponen ON map_tarif_tindakan_komponen.id_map_jenis_tarif_komponen =  map_jenis_tarif_komponen.id
	JOIN ref_komponen ON map_jenis_tarif_komponen.id_komponen = ref_komponen.id
	WHERE map_tarif_tindakan_komponen.`id_tarif_tindakan` = NEW.ref_id
	AND ref_komponen.kode = "jaspel" LIMIT 1
	);
     ELSE
	IF NEW.jenis = 'LAB' THEN
		SET NEW.harga_jaspel =
	       (
		SELECT ref_grup_lab.harga_jaspel
		FROM ref_grup_lab
		WHERE ref_grup_lab.id = NEW.ref_id
		LIMIT 1
		);
	ELSE
	   IF NEW.jenis = 'RAD' THEN
		 SET NEW.harga_jaspel =
	       (
		SELECT ref_grup_rad.harga_interpretasi
		FROM ref_grup_rad
		JOIN trx_rad_detail ON ref_grup_rad.id = trx_rad_detail.id_grup_rad
		WHERE trx_rad_detail.id = NEW.ref_id
		LIMIT 1
		);
	   ELSE
		IF NEW.jenis = 'OBT' THEN
			 SET NEW.harga_jaspel =
		       (
			SELECT lgs_log_stok.harga_jual
			FROM lgs_log_stok
				JOIN lgs_faktur_detail ON lgs_faktur_detail.id = lgs_log_stok.id_lgs_faktur_detail
				JOIN trx_resep_detail ON lgs_log_stok.id = trx_resep_detail.`id_lgs_log_stok`
				JOIN trx_billing_detail ON trx_resep_detail.id = trx_billing_detail.`ref_id`
			WHERE trx_resep_detail.id = NEW.ref_id
			LIMIT 1
			);
ELSE
SET NEW.harga_jaspel=0;
		END IF;
	   END IF;
	END IF;
     END IF;
END;

END
SQL);
                } finally {
                    $connection->unprepared('SET SESSION sql_mode = @bigsirs_saved_billing_trigger_sql_mode');
                }
            }
        }
    }

    public function down(): void
    {
        // Tabel dan trigger SIMRS eksisting tidak dijatuhkan saat rollback pengembangan.
    }
};
