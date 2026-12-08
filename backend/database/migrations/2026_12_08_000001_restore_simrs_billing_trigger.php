<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $connection = DB::connection();
        if ($connection->getDriverName() !== 'mysql') {
            return;
        }

        $trigger = $connection->table('information_schema.TRIGGERS')
            ->where('TRIGGER_SCHEMA', $connection->getDatabaseName())
            ->where('TRIGGER_NAME', 'INSERTJASPELTDK')
            ->where('EVENT_OBJECT_TABLE', 'trx_billing_detail')
            ->value('ACTION_STATEMENT');

        // Hanya kembalikan empat definisi yang pernah dipasang oleh Master Data.
        // Dump baru sudah memuat trigger asli. Backup bisa memuat trigger khusus rumah sakit.
        if (! is_string($trigger) || ! in_array(hash('sha256', (string) preg_replace('/\\s+/', ' ', trim($trigger))), [
            'ed1576f3a09d58d7b0edd44dd312df93ea19859f13a59cfd37a88c1b49866707',
            '1d63d0e21cb0dd3abe7a6867acb0e8b554553b1128668b7bbf3eadee198f23b5',
            'e8723c9d90631566fdfdfd46759532e595c413e2e962b0594a32b7a9313aafc0',
            '8244dcfce3714e66bc2536a8909d7c4b7974057e2782540237cda7ba84b4d6cb',
        ], true)) {
            return;
        }

        $connection->unprepared('SET @bigsirs_saved_trigger_sql_mode = @@SESSION.sql_mode');
        try {
            $connection->unprepared("SET SESSION sql_mode = 'STRICT_TRANS_TABLES,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION'");
            $connection->unprepared('DROP TRIGGER IF EXISTS `INSERTJASPELTDK`');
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
            $connection->unprepared('SET SESSION sql_mode = @bigsirs_saved_trigger_sql_mode');
        }
    }

    public function down(): void
    {
        // Jangan aktifkan kembali aturan billing yang dicabut.
    }
};
