<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::connection()->getDriverName() !== 'mysql') {
            return;
        }

        if (Schema::hasTable('ref_grup_lab')) {
            DB::statement('ALTER TABLE `ref_grup_lab` MODIFY `harga` FLOAT NULL, MODIFY `diskon` FLOAT NULL, MODIFY `harga_jaspel` FLOAT NULL');
        }

        if (! Schema::hasTable('trx_billing_detail')) {
            return;
        }

        DB::unprepared('DROP TRIGGER IF EXISTS `INSERTJASPELTDK`');
        DB::unprepared(<<<'SQL'
CREATE TRIGGER `INSERTJASPELTDK` BEFORE INSERT ON `trx_billing_detail` FOR EACH ROW
BEGIN
    IF NEW.jenis = 'TDK' THEN
        SET NEW.harga_jaspel = (
            SELECT map_tarif_tindakan_komponen.harga
            FROM map_tarif_tindakan_komponen
            JOIN ref_tarif_tindakan
                ON ref_tarif_tindakan.id = map_tarif_tindakan_komponen.id_tarif_tindakan
            JOIN map_jenis_tarif_komponen
                ON map_tarif_tindakan_komponen.id_map_jenis_tarif_komponen = map_jenis_tarif_komponen.id
            JOIN ref_komponen
                ON map_jenis_tarif_komponen.id_komponen = ref_komponen.id
            WHERE map_tarif_tindakan_komponen.id_tarif_tindakan = NEW.ref_id
                AND ref_tarif_tindakan.deleted_at = '0000-00-00 00:00:00'
                AND (ref_tarif_tindakan.id_jenis_tarif IS NULL OR map_jenis_tarif_komponen.id_jenis_tarif = ref_tarif_tindakan.id_jenis_tarif)
                AND map_tarif_tindakan_komponen.deleted_at IS NULL
                AND map_tarif_tindakan_komponen.status = '1'
                AND map_jenis_tarif_komponen.deleted_at IS NULL
                AND map_jenis_tarif_komponen.status = '1'
                AND ref_komponen.deleted_at IS NULL
                AND ref_komponen.kode = 'jaspel'
            ORDER BY map_tarif_tindakan_komponen.id DESC
            LIMIT 1
        );
    ELSEIF NEW.jenis = 'LAB' THEN
        SET NEW.harga_jaspel = COALESCE((
            SELECT ref_grup_lab.harga_jaspel
            FROM ref_grup_lab
            WHERE ref_grup_lab.id = NEW.ref_id
                AND ref_grup_lab.deleted_at IS NULL
            LIMIT 1
        ), 0);
    ELSEIF NEW.jenis = 'RAD' THEN
        SET NEW.harga_jaspel = (
            SELECT ref_grup_rad.harga_interpretasi
            FROM ref_grup_rad
            JOIN trx_rad_detail ON ref_grup_rad.id = trx_rad_detail.id_grup_rad
            WHERE trx_rad_detail.id = NEW.ref_id
            LIMIT 1
        );
    ELSEIF NEW.jenis = 'OBT' THEN
        SET NEW.harga_jaspel = (
            SELECT lgs_log_stok.harga_jual
            FROM lgs_log_stok
            JOIN lgs_faktur_detail ON lgs_faktur_detail.id = lgs_log_stok.id_lgs_faktur_detail
            JOIN trx_resep_detail ON lgs_log_stok.id = trx_resep_detail.id_lgs_log_stok
            JOIN trx_billing_detail ON trx_resep_detail.id = trx_billing_detail.ref_id
            WHERE trx_resep_detail.id = NEW.ref_id
            LIMIT 1
        );
    ELSE
        SET NEW.harga_jaspel = 0;
    END IF;
END
SQL);
    }

    public function down(): void
    {
        // Perubahan skema FLOAT dan trigger billing SIMRS tetap dipertahankan.
    }
};
