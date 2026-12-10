<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * Mengadopsi tabel ref_asal_rujukan, trx_admisi, trx_visit, dan trx_antrian
 * sesuai DDL SIMRS agar instalasi baru dan database eksisting konsisten.
 */
return new class extends Migration
{
    public function up(): void
    {
        $isMysql = DB::connection()->getDriverName() === 'mysql';

        if (! Schema::hasTable('ref_asal_rujukan')) {
            Schema::create('ref_asal_rujukan', function (Blueprint $table): void {
                $table->engine = 'InnoDB';
                $table->charset = 'latin1';
                $table->collation = 'latin1_swedish_ci';

                $table->bigInteger('id', true);
                $table->string('kode', 10)->nullable();
                $table->string('nama', 100)->nullable();
                $table->string('alamat', 100)->nullable();
                $table->dateTime('updated_at')->nullable();
                $table->timestamp('created_at')->useCurrent();
                $table->dateTime('deleted_at')->nullable();
                $table->smallInteger('status')->default(1);
                $table->smallInteger('id_user');
                $table->integer('is_inacbg')->nullable();
                $table->string('kode_inacbg', 10)->nullable();
            });
        }

        if (! Schema::hasTable('trx_admisi')) {
            Schema::create('trx_admisi', function (Blueprint $table) use ($isMysql): void {
                $table->engine = 'InnoDB';
                $table->charset = 'latin1';
                $table->collation = 'latin1_swedish_ci';

                $table->integer('id', true);
                $table->integer('id_pasien');
                $table->integer('id_rs_rujukan')->nullable();
                $table->integer('id_spesialisasi')->nullable();
                $table->text('keterangan')->nullable();
                $table->dateTime('waktu_admisi')->nullable();
                $table->dateTime('waktu_keluar')->nullable();
                $table->string('alasan_datang', 50)->nullable();
                $table->integer('id_jenis_asuransi')->nullable();
                $table->string('no_bpjs', 30)->nullable();
                $table->enum('cara_masuk', ['poliklinik', 'igd', 'rujukan', 'non_rujukan'])->nullable();
                $table->bigInteger('id_asal_rujukan')->nullable();
                $table->string('asal_rujukan', 255)->nullable();
                $table->enum('status', ['0', '1', '2'])->default('1');
                $table->dateTime('created_at')->useCurrent();
                $table->dateTime('updated_at')->nullable()->useCurrentOnUpdate();
                $table->dateTime('deleted_at')->nullable();
                $table->integer('id_user')->nullable();
                $table->enum('cara_datang', ['sendiri', 'ambulans', 'diantar polisi', 'lainnya'])->nullable();
                $table->string('no_polisi', 45)->nullable();
                $table->time('waktu_kecelakaan')->nullable();
                $table->string('tempat_kecelakaan', 45)->nullable();
                $table->string('ket_cara_datang_lain', 45)->nullable();
                $table->date('tanggal_kecelakaan')->nullable();
                $table->string('kode_booking', 50)->nullable();
                $table->string('nama_keluarga_dekat', 255)->nullable();
                $table->string('hubungan_keluarga_dekat', 255)->nullable();
                $table->string('nohp_keluarga_dekat', 255)->nullable();
                $table->string('alamat_keluarga_dekat', 255)->nullable();
                $table->integer('id_poliklinik_kontrol')->nullable();
                $table->date('tanggal_kontrol')->nullable();
                $table->integer('id_dokter_kontrol')->nullable();
                $table->time('jam_masuk_igd')->nullable();
                $table->date('tanggal_masuk_igd')->nullable();
                $table->string('kelas_rawat', 255)->nullable();
                $table->text('alasan_aps')->nullable();

                $table->index('id_pasien', $isMysql ? 'id_pasien' : null, 'btree');
                $table->index('id_rs_rujukan', $isMysql ? 'id_rs_rujukan' : null, 'btree');
                $table->index('id_spesialisasi', $isMysql ? 'id_spesialisasi' : null, 'btree');
                $table->index('id_jenis_asuransi', $isMysql ? 'id_jenis_asuransi' : null);
                $table->index('id_asal_rujukan', $isMysql ? 'id_asal_rujukan' : null);
                $table->index('id_poliklinik_kontrol', $isMysql ? 'id_poliklinik_kontrol' : null);
                $table->index('id_dokter_kontrol', $isMysql ? 'id_dokter_kontrol' : null);
            });
        }

        if (! Schema::hasTable('trx_visit')) {
            Schema::create('trx_visit', function (Blueprint $table) use ($isMysql): void {
                $table->engine = 'InnoDB';
                $table->charset = 'latin1';
                $table->collation = 'latin1_swedish_ci';

                $table->integer('id', true);
                $table->integer('id_admisi');
                $table->integer('id_poliklinik')->nullable();
                $table->integer('id_rs')->nullable();
                $table->enum('order_visum', ['ya', 'tidak']);
                $table->string('rujukan_internal', 50);
                $table->integer('id_poliklinik_previous');
                $table->integer('id_dokter');
                $table->integer('id_perawat');
                $table->integer('id_user_triase');
                $table->integer('id_penanganan_lanjutan')->nullable();
                $table->enum('status_dilayani', ['Tidak', 'Proses', 'Ya'])->nullable()->default('Tidak');
                $table->enum('status_triase', ['Tidak', 'Proses', 'Ya'])->nullable()->default('Tidak');
                $table->enum('status_janjian', ['Tidak', 'Ya'])->nullable()->default('Tidak');
                $table->enum('status_surveilans', ['Tidak', 'Ya'])->nullable()->default('Tidak');
                $table->enum('cek_farmasi', ['Tidak', 'Ya'])->nullable()->default('Tidak');
                $table->enum('cek_billing', ['Tidak', 'Ya'])->nullable()->default('Tidak');
                $table->enum('status_akses', ['Open', 'Close'])->nullable()->default('Close');
                $table->enum('status_lama_kunjungan', ['kurang dari 3 bulan', 'lebih dari 3 bulan'])->nullable();
                $table->string('kasus', 50)->nullable();
                $table->integer('status')->default(1);
                $table->enum('status_coding', ['belum_coding', 'proses_coding', 'selesai_coding'])->nullable()->default('belum_coding');
                $table->dateTime('created_at')->useCurrent();
                $table->dateTime('updated_at');
                $table->dateTime('deleted_at');
                $table->integer('id_user')->nullable();
                $table->dateTime('waktu_mulai_periksa')->nullable()->useCurrent();
                $table->integer('id_dpjp_residen');
                $table->enum('cek_lunas_visit', ['sudah bayar', 'kurang bayar', 'belum bayar'])->nullable()->default('belum bayar');
                $table->integer('id_jenis_layanan')->nullable();
                $table->string('kondisi_akhir_pasien', 45)->nullable();
                $table->string('transportasi_pasien_pulang', 45)->nullable();
                $table->string('transportasi_pasien_pulang_lain', 45)->nullable();
                $table->text('edukasi_pasien_pulang')->nullable();
                $table->dateTime('waktu_selesai_pelayanan_igd')->nullable();
                $table->dateTime('waktu_keluar_igd')->nullable();
                $table->dateTime('waktu_selesai_periksa')->nullable();
                $table->integer('is_online')->nullable();
                $table->bigInteger('harga_diagnosis')->nullable();
                $table->string('ihs_id', 255)->nullable();
                $table->string('kode_booking', 15)->nullable();
                $table->text('alasan_rujuk_internal')->nullable();
                $table->enum('persetujuan_surat_kontrol', ['tidak', 'ya'])->nullable()->default('tidak');
                $table->time('waktu_periksa_triase')->nullable();
                $table->string('fhir_id', 255)->nullable();
                $table->integer('id_dpjp_konsultasi')->nullable();
                $table->integer('jawaban_konsulan')->nullable();
                $table->integer('status_raber')->nullable();
                $table->integer('status_alih_rawat')->nullable();
                $table->string('tipe_kunjungan_anc', 10)->nullable();
                $table->string('episode_of_care_id', 100)->nullable();

                $table->index('id_admisi', $isMysql ? 'id_admisi' : null);
                $table->index('id_poliklinik', $isMysql ? 'id_poliklinik' : null);
                $table->index('id_poliklinik_previous', $isMysql ? 'id_poliklinik_previous' : null);
                $table->index('id_penanganan_lanjutan', $isMysql ? 'id_penanganan_lanjutan' : null);
                $table->index('id_jenis_layanan', $isMysql ? 'id_jenis_layanan' : null);
                $table->index('id_rs', $isMysql ? 'id_rs' : null);
                $table->index('id_dokter', $isMysql ? 'id_dokter' : null, 'btree');
                $table->index('id_dokter', $isMysql ? 'id_perawat' : 'trx_visit_id_perawat_index', 'btree');
                $table->index('id_user_triase', $isMysql ? 'id_user_triase' : null, 'btree');
                $table->index('id_user', $isMysql ? 'id_user' : null);

                $table->foreign('id_poliklinik', 'trx_visit_ibfk_4')
                    ->references('id')
                    ->on('ref_poliklinik')
                    ->cascadeOnDelete()
                    ->cascadeOnUpdate();
            });
        }

        if ($isMysql) {
            $foreignKeys = collect(Schema::getForeignKeys('trx_visit'));
            if (! $foreignKeys->contains('name', 'trx_visit_ibfk_4')) {
                Schema::table('trx_visit', function (Blueprint $table): void {
                    $table->foreign('id_poliklinik', 'trx_visit_ibfk_4')
                        ->references('id')
                        ->on('ref_poliklinik')
                        ->cascadeOnDelete()
                        ->cascadeOnUpdate();
                });
            }
        }

        if (! Schema::hasTable('trx_antrian')) {
            Schema::create('trx_antrian', function (Blueprint $table) use ($isMysql): void {
                $table->engine = 'InnoDB';
                $table->charset = 'latin1';
                $table->collation = 'latin1_swedish_ci';

                $table->integer('id', true);
                $table->integer('id_poliklinik');
                $table->string('no_rm', 20)->nullable();
                $table->integer('id_dokter')->nullable();
                $table->string('no_antrian', 10);
                $table->date('tanggal');
                $table->integer('id_admisi');
                $table->integer('id_visit');
                $table->enum('dilayani', ['0', '1'])->nullable()->default('0');
                $table->enum('status_panggil', ['0', '1'])->nullable()->default('0');
                $table->enum('status', ['0', '1', '2'])->default('0');
                $table->dateTime('created_at')->useCurrent();
                $table->dateTime('updated_at')->nullable();
                $table->dateTime('deleted_at')->nullable();
                $table->integer('id_user');
                $table->integer('is_jkn')->nullable()->default(0);
                $table->string('kode_booking', 20)->nullable();
                $table->integer('id_pasien')->nullable();
                $table->string('jenis_asuransi', 10)->nullable();
                $table->string('jenis_antrian', 20)->nullable();
                $table->string('no_bpjs', 15)->nullable();
                $table->string('no_rujukan', 50)->nullable();
                $table->enum('tipe_faskes', ['faskes1', 'faskes2'])->nullable();
                $table->enum('tipe_kunjungan', ['Rujukan', 'Kontrol'])->nullable();
                $table->integer('is_online')->nullable()->default(0);
                $table->integer('estimasi_tunggu')->nullable();
                $table->string('no_antrian_pendaftaran', 10)->nullable();
                $table->integer('status_pakai')->nullable()->default(0);

                $table->index('id_admisi', $isMysql ? 'id_admisi' : null);
                $table->index('id_visit', $isMysql ? 'id_visit' : null);
                $table->index('id_poliklinik', $isMysql ? 'id_poliklinik' : null);
                $table->index('id_dokter', $isMysql ? 'id_dokter' : null, 'btree');
                $table->index('id_pasien', $isMysql ? 'id_pasien' : null, 'btree');
            });
        }
    }

    public function down(): void
    {
        // Tabel transaksi & referensi SIMRS tetap dipertahankan.
    }
};
