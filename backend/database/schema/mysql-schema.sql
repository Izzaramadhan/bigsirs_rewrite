-- Skema awal BigSIMRS.
-- Sumber: dump struktur db_simrs_jepara_new (MySQL 5.7.44), tanpa data.
-- Diolah: tanpa CREATE DATABASE/USE, tanpa tabel log MySQL (general_log, slow_log), tanpa DEFINER.
-- Jangan diedit manual. Tabel baru dibuat lewat migration di database/migrations.
-- Tabel SIMRS yang sudah dipindah ke migration (struktur sama persis, dikeluarkan dari file ini):
--   tbl_user, tbl_user_group, tbl_user_privileges, tbl_user_modul, tbl_user_access_privileges

-- MySQL dump 10.13  Distrib 5.7.44, for Linux (x86_64)
--
-- Host: localhost    Database: db_simrs_jepara_new
-- ------------------------------------------------------
-- Server version	5.7.44

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

--
--



--
-- Table structure for table `assesment_ews`
--

DROP TABLE IF EXISTS `assesment_ews`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `assesment_ews` (
  `id` bigint(20) NOT NULL AUTO_INCREMENT,
  `id_visit` int(11) NOT NULL,
  `date` date DEFAULT NULL,
  `time` time DEFAULT NULL,
  `id_pegawai` int(11) DEFAULT NULL,
  `resp_ge25` int(5) DEFAULT NULL,
  `resp_21_24` int(5) DEFAULT NULL,
  `resp_12_20` int(5) DEFAULT NULL,
  `resp_9_11` int(5) DEFAULT NULL,
  `resp_le8` int(5) DEFAULT NULL,
  `spo2_ge96` int(5) DEFAULT NULL,
  `spo2_94_95` int(5) DEFAULT NULL,
  `spo2_92_93` int(5) DEFAULT NULL,
  `spo2_le91` int(5) DEFAULT NULL,
  `inspired_o2` int(5) DEFAULT NULL,
  `temp_ge39` int(5) DEFAULT NULL,
  `temp_38` int(5) DEFAULT NULL,
  `temp_37` int(5) DEFAULT NULL,
  `temp_36` int(5) DEFAULT NULL,
  `temp_le35` int(5) DEFAULT NULL,
  `temp_baris_merah` int(5) DEFAULT NULL,
  `systolic_230` int(5) DEFAULT NULL,
  `systolic_220` int(5) DEFAULT NULL,
  `systolic_210` int(5) DEFAULT NULL,
  `systolic_200` int(5) DEFAULT NULL,
  `systolic_190` int(5) DEFAULT NULL,
  `systolic_180` int(5) DEFAULT NULL,
  `systolic_170` int(5) DEFAULT NULL,
  `systolic_160` int(5) DEFAULT NULL,
  `systolic_150` int(5) DEFAULT NULL,
  `systolic_140` int(5) DEFAULT NULL,
  `systolic_130` int(5) DEFAULT NULL,
  `systolic_120` int(5) DEFAULT NULL,
  `systolic_110` int(5) DEFAULT NULL,
  `systolic_100` int(5) DEFAULT NULL,
  `systolic_90` int(5) DEFAULT NULL,
  `systolic_80` int(5) DEFAULT NULL,
  `systolic_70` int(5) DEFAULT NULL,
  `systolic_60` int(5) DEFAULT NULL,
  `systolic_50` int(5) DEFAULT NULL,
  `systolic_baris_merah` int(5) DEFAULT NULL,
  `heart_gt140` int(5) DEFAULT NULL,
  `heart_130` int(5) DEFAULT NULL,
  `heart_120` int(5) DEFAULT NULL,
  `heart_110` int(5) DEFAULT NULL,
  `heart_100` int(5) DEFAULT NULL,
  `heart_90` int(5) DEFAULT NULL,
  `heart_80` int(5) DEFAULT NULL,
  `heart_70` int(5) DEFAULT NULL,
  `heart_60` int(5) DEFAULT NULL,
  `heart_50` int(5) DEFAULT NULL,
  `heart_40` int(5) DEFAULT NULL,
  `heart_30` int(5) DEFAULT NULL,
  `conscious_alert` int(5) DEFAULT NULL,
  `conscious_vpu` int(5) DEFAULT NULL,
  `blood_sugar` int(5) DEFAULT NULL,
  `total_score` int(5) DEFAULT NULL,
  `id_user` int(11) DEFAULT NULL,
  `status` enum('1','0') DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `assesment_nyeri`
--

DROP TABLE IF EXISTS `assesment_nyeri`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `assesment_nyeri` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_visit` int(11) DEFAULT NULL,
  `date` date DEFAULT NULL,
  `time` time DEFAULT NULL,
  `penyebab_nyeri` varchar(255) DEFAULT NULL,
  `kualitas_nyeri` varchar(255) DEFAULT NULL,
  `lokasi_nyeri` varchar(255) DEFAULT NULL,
  `skala_nyeri` varchar(255) DEFAULT NULL,
  `lama_nyeri` varchar(255) DEFAULT NULL,
  `metode_nrs` enum('1','0') DEFAULT '0',
  `metode_wong_baker` enum('1','0') DEFAULT '0',
  `metode_nips` enum('1','0') DEFAULT '0',
  `metode_cpot` enum('1','0') DEFAULT '0',
  `metode_flacc` enum('1','0') DEFAULT '0',
  `intervensi_panas_hangat` enum('1','0') DEFAULT '0',
  `intervensi_dingin` enum('1','0') DEFAULT '0',
  `intervensi_reposisi` enum('1','0') DEFAULT '0',
  `intervensi_membaca_menonton_tv` enum('1','0') DEFAULT '0',
  `intervensi_humor_musik` enum('1','0') DEFAULT '0',
  `intervensi_nafas_dalam` enum('1','0') DEFAULT '0',
  `intervensi_pijat_massage` enum('1','0') DEFAULT '0',
  `intervensi_hobi_permainan` enum('1','0') DEFAULT '0',
  `intervensi_relaksasi` enum('1','0') DEFAULT '0',
  `terapi_farmakologis_1` varchar(255) DEFAULT NULL,
  `terapi_farmakologis_2` varchar(255) DEFAULT NULL,
  `terapi_farmakologis_3` varchar(255) DEFAULT NULL,
  `terapi_farmakologis_4` varchar(255) DEFAULT NULL,
  `id_perawat` int(11) DEFAULT NULL,
  `id_user` int(11) DEFAULT NULL,
  `status` enum('1','0') DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `assesment_risiko_jatuh`
--

DROP TABLE IF EXISTS `assesment_risiko_jatuh`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `assesment_risiko_jatuh` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_visit` int(11) DEFAULT NULL,
  `riwayat_jatuh` enum('Ya','Tidak') DEFAULT NULL,
  `diagnosa_sekunder` enum('Ya','Tidak') DEFAULT NULL,
  `alat_bantu` enum('Benda di sekitar, kursi, dinding, dll','Kruk, tongkat, tripod, dll') DEFAULT NULL,
  `terapi` enum('Ya','Tidak') DEFAULT NULL,
  `gaya_berjalan` enum('Terganggu','Lemah','Normal / Bed Rest / Kursi Roda') DEFAULT NULL,
  `status_mental` enum('Lupa akan keterbatasan / Pelupa','Menyadari kemampuan') DEFAULT NULL,
  `obat_obatan` enum('Resiko Tinggi','Tidak') DEFAULT NULL,
  `permintaan_dokter` enum('Resiko Tinggi','Tidak') DEFAULT NULL,
  `id_perawat` int(11) DEFAULT NULL,
  `date` date DEFAULT NULL,
  `time` time DEFAULT NULL,
  `status` enum('1','0') DEFAULT '1',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `edukasi_pasien_assessment`
--

DROP TABLE IF EXISTS `edukasi_pasien_assessment`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `edukasi_pasien_assessment` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_visit` int(11) NOT NULL,
  `tinggal_bersama` varchar(100) DEFAULT NULL,
  `hambatan` varchar(50) DEFAULT NULL,
  `hambatan_uraian` varchar(100) DEFAULT NULL,
  `jenis_hambatan` varchar(100) DEFAULT NULL,
  `edukasi_diberikan_kepada` varchar(100) DEFAULT NULL,
  `kemampuan_bahasa` varchar(50) DEFAULT NULL,
  `bahasa_daerah` varchar(50) DEFAULT NULL,
  `bahasa_asing` varchar(50) DEFAULT NULL,
  `perlu_penerjemah` varchar(50) DEFAULT NULL,
  `baca_tulis` varchar(50) DEFAULT NULL,
  `pendidikan_terakhir` varchar(50) DEFAULT NULL,
  `pendidikan_lainnya` varchar(50) DEFAULT NULL,
  `agama` varchar(50) DEFAULT NULL,
  `kepercayaan_lainnya` varchar(50) DEFAULT NULL,
  `kepercayaan_uraian` varchar(50) DEFAULT NULL,
  `kesediaan_menerima` varchar(50) DEFAULT NULL,
  `cara_edukasi` varchar(50) DEFAULT NULL,
  `kebutuhan_edukasi` varchar(50) DEFAULT NULL,
  `edukasi_lainnya` varchar(50) DEFAULT NULL,
  `id_user` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `edukasi_pasien_evaluasi`
--

DROP TABLE IF EXISTS `edukasi_pasien_evaluasi`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `edukasi_pasien_evaluasi` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_assessment` int(11) NOT NULL,
  `id_visit` varchar(11) NOT NULL,
  `date` date DEFAULT NULL,
  `time` time DEFAULT NULL,
  `materi_edukasi` varchar(255) DEFAULT NULL,
  `kode_leaflet` varchar(100) DEFAULT NULL,
  `profesi_pemberi` varchar(100) DEFAULT NULL,
  `lama_edukasi` int(11) DEFAULT NULL,
  `hasil_verifikasi` varchar(255) DEFAULT NULL,
  `tanggal_ulang` date DEFAULT NULL,
  `id_pegawai` int(11) DEFAULT NULL,
  `nama_penerima` varchar(100) DEFAULT NULL,
  `hubungan_penerima` varchar(100) DEFAULT NULL,
  `id_user` int(11) DEFAULT NULL,
  `status` enum('1','0') DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `fhir_map`
--

DROP TABLE IF EXISTS `fhir_map`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `fhir_map` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_fhir_resource_type` int(11) NOT NULL,
  `id_parrent` int(11) DEFAULT NULL,
  `fhir` varchar(100) NOT NULL,
  `simrs` varchar(100) NOT NULL,
  `static` tinyint(1) NOT NULL DEFAULT '0',
  `keterangan` longtext NOT NULL,
  PRIMARY KEY (`id`),
  KEY `id_fhir_resource_type` (`id_fhir_resource_type`) USING BTREE,
  KEY `id_parrent` (`id_parrent`) USING BTREE,
  CONSTRAINT `fhir_map_ibfk_1` FOREIGN KEY (`id_fhir_resource_type`) REFERENCES `fhir_resource_type` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fhir_map_ibfk_2` FOREIGN KEY (`id_parrent`) REFERENCES `fhir_map` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=16 DEFAULT CHARSET=utf8 ROW_FORMAT=COMPACT;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `fhir_resource_type`
--

DROP TABLE IF EXISTS `fhir_resource_type`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `fhir_resource_type` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8 ROW_FORMAT=COMPACT;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `formulir_general_consent`
--

DROP TABLE IF EXISTS `formulir_general_consent`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `formulir_general_consent` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_visit` int(11) NOT NULL,
  `informasi_kerohanian` tinyint(1) DEFAULT '0',
  `pelayanan_kerohanian` tinyint(1) DEFAULT '0',
  `kerahasiaan_informasi` tinyint(1) DEFAULT '0',
  `informasi_penjamin` tinyint(1) DEFAULT '0',
  `informasi_keluarga` tinyint(1) DEFAULT '0',
  `wewenang_keluarga` tinyint(1) DEFAULT '0',
  `akses_pengunjung` tinyint(1) DEFAULT '0',
  `privasi_khusus` tinyint(1) DEFAULT '0',
  `barang_berharga` tinyint(1) DEFAULT '0',
  `pemeliharaan_fasilitas` tinyint(1) DEFAULT '0',
  `jam_besuk` tinyint(1) DEFAULT '0',
  `identitas_pengunjung` tinyint(1) DEFAULT '0',
  `persetujuan_pelayanan` tinyint(1) DEFAULT '0',
  `keterbatasan_hasil` tinyint(1) DEFAULT '0',
  `ikuti_pengobatan` tinyint(1) DEFAULT '0',
  `administrasi` tinyint(1) DEFAULT '0',
  `kerusakan` tinyint(1) DEFAULT '0',
  `pengobatan_dokter` tinyint(1) DEFAULT '0',
  `hormati_petugas` tinyint(1) DEFAULT '0',
  `privasi_pasien` tinyint(1) DEFAULT '0',
  `tanggung_jawab_penolakan` tinyint(1) DEFAULT '0',
  `informasi_biaya` tinyint(1) DEFAULT '0',
  `satu_sehat` tinyint(1) DEFAULT '0',
  `keluarga_ditunjuk` varchar(255) DEFAULT NULL,
  `tempat` varchar(50) DEFAULT NULL,
  `date` date DEFAULT NULL,
  `time` time DEFAULT NULL,
  `id_pegawai` int(11) DEFAULT NULL,
  `status` enum('1','0') DEFAULT '1',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `formulir_mpp`
--

DROP TABLE IF EXISTS `formulir_mpp`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `formulir_mpp` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_visit` int(11) NOT NULL,
  `skrining_date` date DEFAULT NULL,
  `skrining_time` time DEFAULT NULL,
  `skrining` varchar(255) DEFAULT NULL,
  `asesmen_date` date DEFAULT NULL,
  `asesmen_time` time DEFAULT NULL,
  `asesmen` varchar(255) DEFAULT NULL,
  `identifikasi_masalah_date` date DEFAULT NULL,
  `identifikasi_masalah_time` time DEFAULT NULL,
  `identifikasi_masalah` varchar(255) DEFAULT NULL,
  `perencanaan_date` date DEFAULT NULL,
  `perencanaan_time` time DEFAULT NULL,
  `perencanaan` varchar(255) DEFAULT NULL,
  `pelaksanaan_date` date DEFAULT NULL,
  `pelaksanaan_time` time DEFAULT NULL,
  `pelaksanaan` varchar(255) DEFAULT NULL,
  `monitoring_date` date DEFAULT NULL,
  `monitoring_time` time DEFAULT NULL,
  `monitoring` varchar(255) DEFAULT NULL,
  `fasilitasi_date` date DEFAULT NULL,
  `fasilitasi_time` time DEFAULT NULL,
  `fasilitasi` varchar(255) DEFAULT NULL,
  `advokasi_date` date DEFAULT NULL,
  `advokasi_time` time DEFAULT NULL,
  `advokasi` varchar(255) DEFAULT NULL,
  `hasil_pelayanan_date` date DEFAULT NULL,
  `hasil_pelayanan_time` time DEFAULT NULL,
  `hasil_pelayanan` varchar(255) DEFAULT NULL,
  `terminasi_date` date DEFAULT NULL,
  `terminasi_time` time DEFAULT NULL,
  `terminasi` varchar(255) DEFAULT NULL,
  `alamat` varchar(100) DEFAULT NULL,
  `tanggal_surat` date DEFAULT NULL,
  `id_dokter` int(11) DEFAULT NULL,
  `id_user` int(11) DEFAULT NULL,
  `status` enum('1','0') DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `formulir_transfer_pasien`
--

DROP TABLE IF EXISTS `formulir_transfer_pasien`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `formulir_transfer_pasien` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_admisi` int(11) DEFAULT NULL,
  `tanggal_dikirim` date DEFAULT NULL,
  `jam_dikirim` time DEFAULT NULL,
  `ke_ruang` varchar(25) DEFAULT NULL,
  `cara_transportasi` enum('Jalan Sendiri','Dengan Kursi Roda','Dengan Brancard','Incubator') DEFAULT NULL,
  `id_petugas_pendamping` int(11) DEFAULT NULL,
  `petugas_pendorong` varchar(100) DEFAULT NULL,
  `diagnosa_kerja` varchar(100) DEFAULT NULL,
  `masalah_medis` varchar(255) DEFAULT NULL,
  `a` varchar(100) DEFAULT NULL,
  `b` varchar(100) DEFAULT NULL,
  `c` varchar(100) DEFAULT NULL,
  `kesadaran` varchar(100) DEFAULT NULL,
  `gcs` varchar(100) DEFAULT NULL,
  `riwayat` varchar(100) DEFAULT NULL,
  `tensi` varchar(100) DEFAULT NULL,
  `nadi` varchar(100) DEFAULT NULL,
  `respirasi` varchar(100) DEFAULT NULL,
  `suhu` varchar(100) DEFAULT NULL,
  `tfu` varchar(100) DEFAULT NULL,
  `djj` varchar(100) DEFAULT NULL,
  `indikasi_dirawat` varchar(100) DEFAULT NULL,
  `tindakan` varchar(100) DEFAULT NULL,
  `obat_rutin` varchar(255) DEFAULT NULL,
  `status_obat_rutin` varchar(100) DEFAULT NULL,
  `obat_sebelum` varchar(255) DEFAULT NULL,
  `status_obat_sebelum` varchar(100) DEFAULT NULL,
  `obat_sudah_diberikan` varchar(255) DEFAULT NULL,
  `status_obat_sudah_diberikan` varchar(100) DEFAULT NULL,
  `derajat_transfer` enum('1','2','3') DEFAULT NULL,
  `id_dokter` int(11) DEFAULT NULL,
  `tanggal_diterima` date DEFAULT NULL,
  `jam_diterima` time DEFAULT NULL,
  `diagnosa_kerja_diterima` varchar(100) DEFAULT NULL,
  `masalah_medis_diterima` varchar(255) DEFAULT NULL,
  `a_diterima` varchar(100) DEFAULT NULL,
  `b_diterima` varchar(100) DEFAULT NULL,
  `c_diterima` varchar(100) DEFAULT NULL,
  `kesadaran_diterima` varchar(100) DEFAULT NULL,
  `gcs_diterima` varchar(100) DEFAULT NULL,
  `riwayat_diterima` varchar(100) DEFAULT NULL,
  `tensi_diterima` varchar(100) DEFAULT NULL,
  `nadi_diterima` varchar(100) DEFAULT NULL,
  `respirasi_diterima` varchar(100) DEFAULT NULL,
  `suhu_diterima` varchar(100) DEFAULT NULL,
  `tfu_diterima` varchar(100) DEFAULT NULL,
  `djj_diterima` varchar(100) DEFAULT NULL,
  `berkas_diberikan` varchar(255) DEFAULT NULL,
  `alat_bantu_terpasang` varchar(255) DEFAULT NULL,
  `id_perawat_pengirim` int(11) DEFAULT NULL,
  `id_perawat_penerima` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;


--
-- Table structure for table `ibs_assesment_praoperasi_penandaan_lokasi`
--

DROP TABLE IF EXISTS `ibs_assesment_praoperasi_penandaan_lokasi`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `ibs_assesment_praoperasi_penandaan_lokasi` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_visit` int(11) DEFAULT NULL,
  `tanggal_masuk` date DEFAULT NULL,
  `id_dpjp` int(11) DEFAULT NULL,
  `id_dokter_operator` int(11) DEFAULT NULL,
  `tanggal_praoperasi` date DEFAULT NULL,
  `jam_praoperasi` time DEFAULT NULL,
  `anamnesis_subyektif` text CHARACTER SET utf8,
  `anamnesis_objektif` text CHARACTER SET utf8,
  `diagnosis_praoperasi` text,
  `rencana_operasi` text CHARACTER SET utf8,
  `posisi_pasien` varchar(255) CHARACTER SET utf8 DEFAULT NULL,
  `ket_posisi_lain` varchar(255) CHARACTER SET utf8 DEFAULT NULL,
  `waktu_estimasi_operasi` varchar(10) CHARACTER SET utf8 DEFAULT NULL,
  `catatan_khusus` text CHARACTER SET utf8,
  `deskripsi` text CHARACTER SET utf8,
  `status` int(11) DEFAULT '1',
  `id_user` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `id_visit` (`id_visit`),
  KEY `id_dpjp` (`id_dpjp`),
  KEY `id_dokter_operator` (`id_dokter_operator`)
) ENGINE=InnoDB AUTO_INCREMENT=22 DEFAULT CHARSET=latin1 ROW_FORMAT=COMPACT;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `ibs_assesment_prasedasi`
--

DROP TABLE IF EXISTS `ibs_assesment_prasedasi`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `ibs_assesment_prasedasi` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_visit` int(11) DEFAULT NULL,
  `menikah` enum('ya','tidak') DEFAULT NULL,
  `merokok` enum('ya','tidak') DEFAULT NULL,
  `alkohol` enum('ya','tidak') DEFAULT NULL,
  `kopi_teh_soda` enum('ya','tidak') DEFAULT NULL,
  `olah_raga` enum('ya','tidak') DEFAULT NULL,
  `keterangan_merokok` varchar(255) DEFAULT NULL,
  `keterangan_alkohol` varchar(255) DEFAULT NULL,
  `keterangan_kopi_teh_soda` varchar(255) DEFAULT NULL,
  `aspirin` enum('ya','tidak') DEFAULT NULL,
  `obat_anti_sakit` enum('ya','tidak') DEFAULT NULL,
  `injeksi_steroid` enum('ya','tidak') DEFAULT NULL,
  `alergi_obat` enum('ya','tidak') DEFAULT NULL,
  `alergi_latex` enum('ya','tidak') DEFAULT NULL,
  `alergi_plester` enum('ya','tidak') DEFAULT NULL,
  `alergi_makanan` enum('ya','tidak') DEFAULT NULL,
  `keterangan_aspirin` varchar(255) DEFAULT NULL,
  `keterangan_obat_anti_sakit` varchar(255) DEFAULT NULL,
  `keterangan_injeksi_steroid` varchar(255) DEFAULT NULL,
  `obat_resep` varchar(255) DEFAULT NULL,
  `pendarahan_tidak_normal` enum('ya','tidak') DEFAULT NULL,
  `pembekuan_darah_tidak_normal` enum('ya','tidak') DEFAULT NULL,
  `permasalahan_dalam_pembiusan` enum('ya','tidak') DEFAULT NULL,
  `operasi_jantung_koroner` enum('ya','tidak') DEFAULT NULL,
  `diabetes` enum('ya','tidak') DEFAULT NULL,
  `serangan_jantung` enum('ya','tidak') DEFAULT NULL,
  `hipertensi` enum('ya','tidak') DEFAULT NULL,
  `tuberkulose` enum('ya','tidak') DEFAULT NULL,
  `penyakit_berat_lainnya` enum('ya','tidak') DEFAULT NULL,
  `keterangan_penyakit_keluarga` varchar(255) DEFAULT NULL,
  `bahasa` enum('indonesia','lainnya') DEFAULT NULL,
  `gangguan_mata` enum('ya','tidak') DEFAULT NULL,
  `gangguan_telinga` enum('ya','tidak') DEFAULT NULL,
  `gangguan_bicara` enum('ya','tidak') DEFAULT NULL,
  `pasien_pendarahan_tidak_normal` enum('ya','tidak') DEFAULT NULL,
  `pasien_pembekuan_darah_tidak_normal` enum('ya','tidak') DEFAULT NULL,
  `pasien_maag` enum('ya','tidak') DEFAULT NULL,
  `pasien_anemia` enum('ya','tidak') DEFAULT NULL,
  `pasien_asma` enum('ya','tidak') DEFAULT NULL,
  `pasien_sesak_napas` enum('ya','tidak') DEFAULT NULL,
  `pasien_diabetes` enum('ya','tidak') DEFAULT NULL,
  `pasien_pingsan` enum('ya','tidak') DEFAULT NULL,
  `pasien_serangan_jantung` enum('ya','tidak') DEFAULT NULL,
  `pasien_hepatitis` enum('ya','tidak') DEFAULT NULL,
  `pasien_hipertensi` enum('ya','tidak') DEFAULT NULL,
  `pasien_sumbatan_jalan_napas` enum('ya','tidak') DEFAULT NULL,
  `pasien_keterangan_penyakit` varchar(255) DEFAULT NULL,
  `transfusi_darah` enum('ya','tidak') DEFAULT NULL,
  `diagnosa_hiv` enum('ya','tidak') DEFAULT NULL,
  `pemeriksaan_hiv` enum('positif','negatif') DEFAULT NULL,
  `tahun_transfusi_darah` varchar(255) DEFAULT NULL,
  `tahun_diagnosa_hiv` varchar(255) DEFAULT NULL,
  `lensa_kontak` enum('ya','tidak') DEFAULT NULL,
  `alat_bantu_dengar` enum('ya','tidak') DEFAULT NULL,
  `gigi_palsu` enum('ya','tidak') DEFAULT NULL,
  `riwayat_operasi` varchar(255) DEFAULT NULL,
  `jenis_anestesi` varchar(255) DEFAULT NULL,
  `anestesi_lokal` varchar(255) DEFAULT NULL,
  `anestesi_regional` varchar(255) DEFAULT NULL,
  `anestesi_umum` varchar(255) DEFAULT NULL,
  `tanggal_terakhir_periksa` varchar(255) DEFAULT NULL,
  `tempat` varchar(255) DEFAULT NULL,
  `penyakit_gangguan` varchar(255) DEFAULT NULL,
  `jumlah_kehamilan` int(11) DEFAULT NULL,
  `jumlah_anak` int(11) DEFAULT NULL,
  `menstruasi_terakhir` varchar(20) DEFAULT NULL,
  `menyusui` enum('ya','tidak') DEFAULT NULL,
  `pengkajian_hilangnya_gigi` enum('ya','tidak') DEFAULT NULL,
  `pengkajian_masalah_mobilisasi` enum('ya','tidak') DEFAULT NULL,
  `pengkajian_leher_pendek` enum('ya','tidak') DEFAULT NULL,
  `pengkajian_batuk` enum('ya','tidak') DEFAULT NULL,
  `pengkajian_sesak_napas` enum('ya','tidak') DEFAULT NULL,
  `pengkajian_baru_saja_menderita_infeksi` enum('ya','tidak') DEFAULT NULL,
  `pengkajian_saluran_napas_atas` enum('ya','tidak') DEFAULT NULL,
  `pengkajian_periode_menstruasi_tidak_normal` enum('ya','tidak') DEFAULT NULL,
  `pengkajian_stroke` enum('ya','tidak') DEFAULT NULL,
  `pengkajian_sakit_dada` enum('ya','tidak') DEFAULT NULL,
  `pengkajian_denyut_jantung_tidak_normal` enum('ya','tidak') DEFAULT NULL,
  `pengkajian_muntah` enum('ya','tidak') DEFAULT NULL,
  `pengkajian_sulit_kencing` enum('ya','tidak') DEFAULT NULL,
  `pengkajian_kejang` enum('ya','tidak') DEFAULT NULL,
  `pengkajian_sedang_hamil` enum('ya','tidak') DEFAULT NULL,
  `pengkajian_pingsan` enum('ya','tidak') DEFAULT NULL,
  `pengkajian_obesitas` enum('ya','tidak') DEFAULT NULL,
  `pengkajian_keterangan` varchar(255) DEFAULT NULL,
  `keadaan_umum_kesadaran` varchar(255) DEFAULT NULL,
  `keadaan_umum_visus` varchar(255) DEFAULT NULL,
  `keadaan_umum_keterangan` varchar(255) DEFAULT NULL,
  `keadaan_umum_faring` varchar(255) DEFAULT NULL,
  `keadaan_umum_gigi_palsu` varchar(255) DEFAULT NULL,
  `tinggi_badan` float(12,0) DEFAULT NULL,
  `berat_badan` float(12,0) DEFAULT NULL,
  `td` float(12,0) DEFAULT NULL,
  `suhu` float(12,0) DEFAULT NULL,
  `nadi` float(12,0) DEFAULT NULL,
  `paru_paru` float(12,0) DEFAULT NULL,
  `jantung` float(12,0) DEFAULT NULL,
  `abdomen` float(12,0) DEFAULT NULL,
  `ekstremitas` float(12,0) DEFAULT NULL,
  `neurologi` float(12,0) DEFAULT NULL,
  `pemeriksaan_fisik_keterangan` varchar(255) DEFAULT NULL,
  `hb` float(12,0) DEFAULT NULL,
  `aptt` float(12,0) DEFAULT NULL,
  `test_kehamilan` float(12,0) DEFAULT NULL,
  `kalium` float(12,0) DEFAULT NULL,
  `ureum` float(12,0) DEFAULT NULL,
  `lab_lain_lain` varchar(255) DEFAULT NULL,
  `lab_keterangan` varchar(255) DEFAULT NULL,
  `rontgen` varchar(255) DEFAULT NULL,
  `ekg` float(12,0) DEFAULT NULL,
  `nacl` float(12,0) DEFAULT NULL,
  `co2` float(12,0) DEFAULT NULL,
  `kreatin` float(12,0) DEFAULT NULL,
  `asa` int(11) DEFAULT NULL,
  `rekomendasi_anestesi_umum` enum('intervena','sungkup muka','laringeal','endotracheal') DEFAULT NULL,
  `regional_anestesi` enum('spinal  anestesi','epidural','kombinasi','pheriperal','anestesi regional','sedasi sedang','sedasi dalam') DEFAULT NULL,
  `puasa_mulai` varchar(255) DEFAULT NULL,
  `rencana_tiba` varchar(255) DEFAULT NULL,
  `rencana_operasi` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `status` enum('0','1') CHARACTER SET utf8 DEFAULT '1',
  `id_user` int(11) DEFAULT NULL,
  `id_dokter` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `id_visit` (`id_visit`),
  KEY `id_dokter` (`id_dokter`)
) ENGINE=MyISAM AUTO_INCREMENT=61 DEFAULT CHARSET=dec8;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `ibs_durante_operasi`
--

DROP TABLE IF EXISTS `ibs_durante_operasi`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `ibs_durante_operasi` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_visit` int(11) DEFAULT NULL,
  `penempatan_pasien` int(11) DEFAULT NULL,
  `pengaturan_posisi` enum('supinasi','pronasi','litotomi','lateral','sim','telungkup','lain-lain') DEFAULT NULL,
  `cuci_tangan_bedah` varchar(5) DEFAULT NULL,
  `jas_operasi` varchar(5) DEFAULT NULL,
  `handscoen_steril` varchar(5) DEFAULT NULL,
  `linen_steril` varchar(5) DEFAULT NULL,
  `desinfektan` varchar(50) DEFAULT NULL,
  `penyetirilan` varchar(50) DEFAULT NULL,
  `penutupan_luka` varchar(50) DEFAULT NULL,
  `klasifikasi_luka` varchar(50) DEFAULT NULL,
  `instrument_dasar_pertama` varchar(50) DEFAULT NULL,
  `instrument_dasar_tambahan` varchar(50) DEFAULT NULL,
  `instrument_dasar_jumlah` varchar(50) DEFAULT NULL,
  `instrument_dasar_kedua` varchar(50) DEFAULT NULL,
  `instrument_dasar_terakhir` varchar(50) DEFAULT NULL,
  `alat_et` enum('portex','non kingking','bicak','lma','tidak') DEFAULT NULL,
  `alat_diatemi` varchar(255) DEFAULT NULL,
  `alat_suction_pump` enum('ya','tidak') DEFAULT NULL,
  `alat_infus` varchar(255) DEFAULT NULL,
  `alat_tranfusi_darah` varchar(255) DEFAULT NULL,
  `pasang_foley_cateter` varchar(255) DEFAULT NULL,
  `no_foley_cateter` int(11) DEFAULT NULL,
  `jenis_cateter` varchar(255) DEFAULT NULL,
  `jumlah_urine` varchar(50) DEFAULT NULL,
  `warna_urine` varchar(100) DEFAULT NULL,
  `balon` varchar(50) DEFAULT NULL,
  `kesulitan_pemasangan` varchar(255) DEFAULT NULL,
  `urine_bag` varchar(255) DEFAULT NULL,
  `alat_drain` enum('vaccum','thoracic','ngt','lain-lain','tidak') DEFAULT NULL,
  `alat_irigasi_luka` enum('sodium','hydrogen','spray','antibiotik','lain-lain','tidak') DEFAULT NULL,
  `alat_cairan_irigasi` enum('water','bbs','sodium','lain-lain','tidak') DEFAULT NULL,
  `alat_balutan` enum('biasa','tekanan','jenis','tidak') DEFAULT NULL,
  `alat_specimen` varchar(255) DEFAULT NULL,
  `alat_specimen_bawa` varchar(255) DEFAULT NULL,
  `alat_specimen_buang` varchar(255) DEFAULT NULL,
  `td` float(12,0) DEFAULT NULL,
  `suhu` float(12,0) DEFAULT NULL,
  `nadi` float(12,0) DEFAULT NULL,
  `rr` float(12,0) DEFAULT NULL,
  `sa02` float(12,0) DEFAULT NULL,
  `skala_nyeri` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `status` enum('0','1') CHARACTER SET utf8 DEFAULT '1',
  `id_user` int(11) DEFAULT NULL,
  `id_dokter` int(11) DEFAULT NULL,
  `jam` time DEFAULT NULL,
  `tanggal` date DEFAULT NULL,
  `waktu_selesai` time DEFAULT NULL,
  `id_dokter_operator` int(11) DEFAULT NULL,
  `id_perawat_asisten` int(11) DEFAULT NULL,
  `id_perawat_instrument` int(11) DEFAULT NULL,
  `id_perawat_sirkuler` int(11) DEFAULT NULL,
  `tanggal_infus` date DEFAULT NULL,
  `koloid_infus` varchar(255) DEFAULT NULL,
  `kristaloid_infus` varchar(255) DEFAULT NULL,
  `jumlah_total_infus` varchar(50) DEFAULT NULL,
  `lokasi_pemasangan` varchar(255) DEFAULT NULL,
  `jam_mulai` time DEFAULT NULL,
  `jam_selesai` time DEFAULT NULL,
  `tekanan` varchar(100) DEFAULT NULL,
  `jumlah_specimen_pemeriksaan` varchar(50) DEFAULT NULL,
  `jenis_specimen_pemeriksaan` varchar(100) DEFAULT NULL,
  `jumlah_specimen_pasien` varchar(50) DEFAULT NULL,
  `jenis_specimen_pasien` varchar(100) DEFAULT NULL,
  `keterangan_specimen_pasien` varchar(255) DEFAULT NULL,
  `jumlah_specimen_dibuang` varchar(50) DEFAULT NULL,
  `jenis_specimen_dibuang` varchar(100) DEFAULT NULL,
  `keterangan_specimen_dibuang` varchar(255) DEFAULT NULL,
  `torniquet_tidak` varchar(10) DEFAULT NULL,
  `specimen_pasien_tidak` varchar(10) DEFAULT NULL,
  `specimen_dibuang_tidak` varchar(10) DEFAULT NULL,
  `whole_blood` varchar(50) DEFAULT NULL,
  `packed_cell` varchar(50) DEFAULT NULL,
  `ffp` varchar(50) DEFAULT NULL,
  `tc` varchar(50) DEFAULT NULL,
  `jam_masuk_whole_blood` time DEFAULT NULL,
  `jam_masuk_packed_cell` time DEFAULT NULL,
  `jam_masuk_ffp` time DEFAULT NULL,
  `jam_masuk_tc` time DEFAULT NULL,
  `cairan_infus_lain` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `id_visit` (`id_visit`),
  KEY `id_dokter` (`id_dokter`),
  KEY `id_dokter_operator` (`id_dokter_operator`),
  KEY `id_perawat_asisten` (`id_perawat_asisten`),
  KEY `id_perawat_instrument` (`id_perawat_instrument`),
  KEY `id_perawat_sirkuler` (`id_perawat_sirkuler`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=dec8 ROW_FORMAT=COMPACT;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `ibs_laporan_anestesi`
--

DROP TABLE IF EXISTS `ibs_laporan_anestesi`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `ibs_laporan_anestesi` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_visit` int(11) DEFAULT NULL,
  `jenis_operasi` enum('cito','elektif') DEFAULT NULL,
  `riwayat_alergi` varchar(255) DEFAULT NULL,
  `diagnosa_awal` varchar(255) DEFAULT NULL,
  `rencana_tindakan` varchar(255) DEFAULT NULL,
  `dokter_operator` varchar(255) DEFAULT NULL,
  `asisten` varchar(255) DEFAULT NULL,
  `dokter_anestesi` varchar(255) DEFAULT NULL,
  `anestesi_anestesi` varchar(255) DEFAULT NULL,
  `jam_mulai_tindakan_anestesi` varchar(10) DEFAULT NULL,
  `jam_selesai_tindakan_anestesi` varchar(10) DEFAULT NULL,
  `tindakan` varchar(255) DEFAULT NULL,
  `diagnosa_setelah_tindakan` varchar(255) DEFAULT NULL,
  `perawat_anestesi` varchar(255) DEFAULT NULL,
  `perawat_bedah` varchar(255) DEFAULT NULL,
  `td` float(12,0) DEFAULT NULL,
  `hb` float(12,0) DEFAULT NULL,
  `bb` float(12,0) DEFAULT NULL,
  `hr` float(12,0) DEFAULT NULL,
  `ht` float(12,0) DEFAULT NULL,
  `rr` float(12,0) DEFAULT NULL,
  `goldar` varchar(5) DEFAULT NULL,
  `lain_lain` varchar(255) DEFAULT NULL,
  `kesan_ekg` varchar(255) DEFAULT NULL,
  `suhu` float(12,0) DEFAULT NULL,
  `asa` float(12,0) DEFAULT NULL,
  `dilakukandi` varchar(255) DEFAULT NULL,
  `obat1` varchar(255) DEFAULT NULL,
  `obat2` varchar(255) DEFAULT NULL,
  `obat3` varchar(255) DEFAULT NULL,
  `induksi1` varchar(255) DEFAULT NULL,
  `induksi2` varchar(255) DEFAULT NULL,
  `maintenance` varchar(255) DEFAULT NULL,
  `tangan` enum('kanan','kiri') DEFAULT NULL,
  `kaki` enum('kanan','kiri') DEFAULT NULL,
  `lokasi` varchar(255) DEFAULT NULL,
  `jarum_infus_no` int(11) DEFAULT NULL,
  `cvc` enum('ya','tidak') DEFAULT NULL,
  `terpasangdi` varchar(255) DEFAULT NULL,
  `keterangan_lain` varchar(255) DEFAULT NULL,
  `komplikasi_akut` varchar(255) DEFAULT NULL,
  `penanganan` varchar(255) DEFAULT NULL,
  `iv` enum('drip','intermitten') DEFAULT NULL,
  `umum_inhalasi` enum('semi closed','semi open','closed') DEFAULT NULL,
  `keterangan_umum_inhalasi` varchar(255) DEFAULT NULL,
  `regional` enum('spinal','epidural','blok perifer') DEFAULT NULL,
  `posisi_puncture` varchar(255) DEFAULT NULL,
  `level` varchar(255) DEFAULT NULL,
  `obat_teknik_anestesi` varchar(255) DEFAULT NULL,
  `volume` varchar(255) DEFAULT NULL,
  `obat_yang_diberikan1` varchar(255) DEFAULT NULL,
  `obat_yang_diberikan2` varchar(255) DEFAULT NULL,
  `obat_yang_diberikan3` varchar(255) DEFAULT NULL,
  `obat_yang_diberikan4` varchar(255) DEFAULT NULL,
  `obat_yang_diberikan5` varchar(255) DEFAULT NULL,
  `posisi` varchar(255) DEFAULT NULL,
  `lahir_bayi_jam` varchar(255) DEFAULT NULL,
  `jk_bayi` enum('L','P') DEFAULT NULL,
  `rl` float(12,0) DEFAULT NULL,
  `nacl` float(12,0) DEFAULT NULL,
  `koloid` float(12,0) DEFAULT NULL,
  `darah` float(12,0) DEFAULT NULL,
  `cairan_masuk_lainnya` float(12,0) DEFAULT NULL,
  `urine` float(12,0) DEFAULT NULL,
  `pendarahan` float(12,0) DEFAULT NULL,
  `berat_badan` float(12,0) DEFAULT NULL,
  `apgar_score` float(12,0) DEFAULT NULL,
  `pengawasan_suhu` varchar(255) DEFAULT NULL,
  `gawat_darurat` varchar(255) DEFAULT NULL,
  `program_cairan` varchar(255) DEFAULT NULL,
  `program_analgetik` varchar(255) DEFAULT NULL,
  `jika_mual` varchar(255) DEFAULT NULL,
  `jika_menggigil` varchar(255) DEFAULT NULL,
  `jika_tensi_kurang_dari` varchar(255) DEFAULT NULL,
  `jika_tensi_kurang_dari_tindakan` varchar(255) DEFAULT NULL,
  `catatan_lain` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `status` enum('0','1') CHARACTER SET utf8 DEFAULT '1',
  `id_user` int(11) DEFAULT NULL,
  `id_dokter` int(11) DEFAULT NULL,
  `jam_mulai_tindakan_operasi` varchar(15) DEFAULT NULL,
  `jam_selesai_tindakan_operasi` varchar(15) DEFAULT NULL,
  `ekg` varchar(255) DEFAULT NULL,
  `skala_nyeri` int(11) DEFAULT NULL,
  `foto` text,
  `lama_tindakan_anestesi` varchar(50) DEFAULT NULL,
  `lama_tindakan_operasi` varchar(50) DEFAULT NULL,
  `no_anestesi` float DEFAULT NULL,
  `penggunaan` varchar(100) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `id_visit` (`id_visit`),
  KEY `id_dokter` (`id_dokter`)
) ENGINE=MyISAM AUTO_INCREMENT=53 DEFAULT CHARSET=dec8;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `ibs_laporan_operasi`
--

DROP TABLE IF EXISTS `ibs_laporan_operasi`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `ibs_laporan_operasi` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_visit` int(11) DEFAULT NULL,
  `id_ahli_bedah` int(11) DEFAULT NULL,
  `id_asisten` int(11) DEFAULT NULL,
  `id_ahli_anestesi` int(11) DEFAULT NULL,
  `id_perawat_anestesi` int(11) DEFAULT NULL,
  `id_perawat` int(11) DEFAULT NULL,
  `jenis_anestesi` varchar(100) DEFAULT NULL,
  `diagnosa_preoperasi` text,
  `diagnosa_pascaoperasi` text,
  `komplikasi_operasi` text,
  `jumlah_pendarahan` varchar(50) DEFAULT NULL,
  `macam_pembedahan` enum('khusus','besar','sedang','kecil','elective','emergency') DEFAULT NULL,
  `macam_operasi` varchar(255) DEFAULT NULL,
  `jaringan_yang_dieksisi_diinsisi` varchar(255) DEFAULT NULL,
  `dikirim_untuk_pemeriksaan_ppa` enum('ya','tidak') DEFAULT NULL,
  `tanggal_operasi` date DEFAULT NULL,
  `lama_operasi` float DEFAULT NULL,
  `jam_mulai_operasi` time DEFAULT NULL,
  `jam_selesai_operasi` time DEFAULT NULL,
  `laporan_operasi` text,
  `id_dpjp` int(11) DEFAULT NULL,
  `status` int(11) DEFAULT '1',
  `id_user` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `id_visit` (`id_visit`),
  KEY `id_ahli_bedah` (`id_ahli_bedah`),
  KEY `id_asisten` (`id_asisten`),
  KEY `id_ahli_anestesi` (`id_ahli_anestesi`),
  KEY `id_perawat_anestesi` (`id_perawat_anestesi`),
  KEY `id_perawat` (`id_perawat`),
  KEY `id_dpjp` (`id_dpjp`)
) ENGINE=InnoDB AUTO_INCREMENT=133 DEFAULT CHARSET=latin1 ROW_FORMAT=COMPACT;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `ibs_laporan_post_operasi`
--

DROP TABLE IF EXISTS `ibs_laporan_post_operasi`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `ibs_laporan_post_operasi` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_visit` int(11) DEFAULT NULL,
  `diagnosa_postoperasi` text,
  `tindakan` text,
  `tempat_incisi` varchar(255) DEFAULT NULL,
  `keterangan` enum('sadar','meninggal') DEFAULT NULL,
  `foto_rontgen` enum('ya','tidak') DEFAULT NULL,
  `material_pa` enum('ya','tidak') DEFAULT NULL,
  `gigi_palsu` enum('ya','tidak') DEFAULT NULL,
  `perhiasan` enum('ya','tidak') DEFAULT NULL,
  `ket_lain` text,
  `waktu_penyerahan` time DEFAULT NULL,
  `id_perawat` int(11) DEFAULT NULL,
  `penerima` varchar(255) DEFAULT NULL,
  `status` int(11) DEFAULT '1',
  `id_user` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `id_visit` (`id_visit`),
  KEY `id_perawat` (`id_perawat`)
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=latin1 ROW_FORMAT=COMPACT;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `ibs_pra_induksi`
--

DROP TABLE IF EXISTS `ibs_pra_induksi`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `ibs_pra_induksi` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_visit` int(11) DEFAULT NULL,
  `tanggal` date DEFAULT NULL,
  `id_dokter_operator` int(11) DEFAULT NULL,
  `id_dokter_anestesi` int(11) DEFAULT NULL,
  `sifat_operasi` enum('cito','urgent','elektif') DEFAULT NULL,
  `diagnosa_awal` text,
  `rencana_tindakan` text,
  `status_mental` enum('sadar_penuh','bingung','agitasi','mengantuk','koma') DEFAULT NULL,
  `asa` enum('1','2','3','4','5','6') DEFAULT NULL,
  `riwayat_penyakit_keluarga_anestesi_alergi` text,
  `riwayat_penyakit_keluarga_anestesi_asma` text,
  `riwayat_penyakit_keluarga_anestesi_jantung` text,
  `riwayat_penyakit_keluarga_anestesi_paru` text,
  `riwayat_penyakit_keluarga_anestesi_perokok` text,
  `riwayat_penyakit_keluarga_anestesi_lain` text,
  `pemeriksaan_fisik_jantung` text,
  `pemeriksaan_fisik_paru` text,
  `pemeriksaan_fisik_mulut_gigi` text,
  `pemeriksaan_fisik_ekstremitas` text,
  `pemeriksaan_fisik_lain` text,
  `laborat` varchar(255) DEFAULT NULL,
  `penunjang_lain` varchar(255) DEFAULT NULL,
  `problem_konsultasi_spesialis` text,
  `waktu_premedikasi` varchar(100) DEFAULT NULL,
  `jenis_obat` text,
  `persiapan_khusus` text,
  `status` int(11) DEFAULT '1',
  `id_user` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `id_visit` (`id_visit`),
  KEY `id_dokter_operator` (`id_dokter_operator`),
  KEY `id_dokter_anestesi` (`id_dokter_anestesi`)
) ENGINE=InnoDB AUTO_INCREMENT=49 DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `ibs_rekaman_asuhan_keperawatan_perioperatif`
--

DROP TABLE IF EXISTS `ibs_rekaman_asuhan_keperawatan_perioperatif`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `ibs_rekaman_asuhan_keperawatan_perioperatif` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_visit` int(11) DEFAULT NULL,
  `diagnosa_pretoperasi` text,
  `diagnosa_posttoperasi` text,
  `tindakan_operasi` text,
  `jenis_anestesi` text,
  `id_dpjp` int(11) DEFAULT NULL,
  `pengkajian_data_subyektif` text,
  `ket_pengkajian_data_subyektif_lain` text,
  `data_obyektif` text,
  `premedikasi` varchar(255) DEFAULT NULL,
  `waktu_premedikasi` time DEFAULT NULL,
  `antibiotik_profilaksis` varchar(255) DEFAULT NULL,
  `waktu_antibiotik_profilaksis` time DEFAULT NULL,
  `tingkat_kesadaran` enum('Kompos mentis','Apatis','Somnolens','Delirium','Sopor','Koma') DEFAULT NULL,
  `kondisi_pasien` text,
  `kondisi_pasien_lainnya` text,
  `rekaman_lain_pasien` text,
  `posisi` text,
  `ket_posisi_lain` text,
  `diagnosa_keperawatan` text,
  `rencana_tindakan_keperawatan` text,
  `target_waktu` text,
  `kriteria_hasil` text,
  `hasil_aldret_score_kriteria_hasil` float DEFAULT NULL,
  `hasil_steward_score_kriteria_hasil` float DEFAULT NULL,
  `hasil_bromage_score_kriteria_hasil` float DEFAULT NULL,
  `nilai_tensi_kriteria_hasil` float DEFAULT NULL,
  `nilai_nadi_kriteria_hasil` float DEFAULT NULL,
  `nilai_spo2_kriteria_hasil` float DEFAULT NULL,
  `nilai_nafas_kriteria_hasil` float DEFAULT NULL,
  `rencana_tindakan` text,
  `implementasi` text,
  `respon_tindakan` text,
  `hasil_aldret_score_respon_tindakan` float DEFAULT NULL,
  `hasil_steward_score_respon_tindakan` float DEFAULT NULL,
  `hasil_bromage_score_respon_tindakan` float DEFAULT NULL,
  `nilai_tensi_respon_tindakan` float DEFAULT NULL,
  `nilai_nadi_respon_tindakan` float DEFAULT NULL,
  `nilai_spo2_respon_tindakan` float DEFAULT NULL,
  `nilai_nafas_respon_tindakan` float DEFAULT NULL,
  `evaluasi_sumatif_subyektif` text,
  `evaluasi_sumatif_obyektif` text,
  `evaluasi_sumatif_assesment` text,
  `evaluasi_sumatif_plan` text,
  `hasil_aldret_score_evaluasi_sumatif_obyektif` float DEFAULT NULL,
  `hasil_steward_score_evaluasi_sumatif_obyektif` float DEFAULT NULL,
  `hasil_bromage_score_evaluasi_sumatif_obyektif` float DEFAULT NULL,
  `nilai_tensi_evaluasi_sumatif_obyektif` float DEFAULT NULL,
  `nilai_nadi_evaluasi_sumatif_obyektif` float DEFAULT NULL,
  `nilai_spo2_evaluasi_sumatif_obyektif` float DEFAULT NULL,
  `nilai_nafas_evaluasi_sumatif_obyektif` float DEFAULT NULL,
  `nilai_suhu_evaluasi_sumatif_obyektif` float DEFAULT NULL,
  `catatan_keperawatan` text,
  `nilai_tensi_ttv_pre_operasi` float DEFAULT NULL,
  `nilai_nadi_ttv_pre_operasi` float DEFAULT NULL,
  `nilai_nafas_ttv_pre_operasi` float DEFAULT NULL,
  `nilai_suhu_ttv_pre_operasi` float DEFAULT NULL,
  `waktu_selesai` time DEFAULT NULL,
  `id_dokter` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `status` int(11) DEFAULT '1',
  `id_user` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `id_visit` (`id_visit`),
  KEY `id_dpjp` (`id_dpjp`),
  KEY `id_dokter` (`id_dokter`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `ibs_surgical_safety_checklist`
--

DROP TABLE IF EXISTS `ibs_surgical_safety_checklist`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `ibs_surgical_safety_checklist` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_visit` int(11) DEFAULT NULL,
  `informasi_kebenaran_identitas_dan_telah_memberikan_persetujuan` enum('ya','tidak') DEFAULT NULL,
  `lokasi_operasi_sudah_diberi_tanda` enum('ya','tidak') DEFAULT NULL,
  `mesin_dan_obat_telah_dicek` enum('ya','tidak') DEFAULT NULL,
  `pulse_oximeter_terpasang_berfungsi` enum('ya','tidak') DEFAULT NULL,
  `riwayat_alergi_yang_diketahui` enum('ya','tidak') DEFAULT NULL,
  `ket_riwayat_alergi_yang_diketahui` text,
  `resiko_kesulitan_pada_jalan_nafas_dan_resiko_aspirasi` enum('ya','tidak') DEFAULT NULL,
  `resiko_kehilangan_darah_pada_anak` enum('ya','tidak') DEFAULT NULL,
  `nama_pasien_nama_prosedur_dan_dimana_insisi` varchar(10) DEFAULT NULL,
  `anggota_tim_telah_menyebutkan_nama_dan_peran` varchar(10) DEFAULT NULL,
  `antibiotik_profilaksis` enum('ya','tidak') DEFAULT NULL,
  `perlu_diperhatikan_selama_operasi_dalam_bidang_bedah` varchar(10) DEFAULT NULL,
  `langkah_antisipasi` text,
  `estimasi_lama_operasi` varchar(10) DEFAULT NULL,
  `ket_estimasi_lama_operasi` text,
  `perkiraan_kehilangan_darah` varchar(10) DEFAULT NULL,
  `ket_perkiraan_kehilangan_darah` text,
  `hal_penting_perlu_diperhatikan` varchar(10) DEFAULT NULL,
  `sterilisasi_alat_dipastikan` varchar(10) DEFAULT NULL,
  `perhatian_khusus_mengenai_peralatan` varchar(10) DEFAULT NULL,
  `hasil_rontgen_MRI_CT_Scan` enum('ya','tidak') DEFAULT NULL,
  `nama_prosedur` varchar(10) DEFAULT NULL,
  `ket_nama_prosedur` text,
  `hitungan_instrumen_spons_dan_jarum` varchar(10) DEFAULT NULL,
  `jml_instrumen_sebelum` float DEFAULT NULL,
  `jml_instrumen_intraoperasi` float DEFAULT NULL,
  `jml_instrumen_tambahan` float DEFAULT NULL,
  `jml_instrumen_pascaoperasi` float DEFAULT NULL,
  `jml_jarum_sebelum` int(11) DEFAULT NULL,
  `jml_jarum_intraoperasi` int(11) DEFAULT NULL,
  `jml_jarum_tambahan` int(11) DEFAULT NULL,
  `jml_jarum_pascaoperasi` int(11) DEFAULT NULL,
  `jml_kassa_sebelum` float DEFAULT NULL,
  `jml_kassa_intraoperasi` float DEFAULT NULL,
  `jml_kassa_tambahan` float DEFAULT NULL,
  `jml_kassa_pascaoperasi` float DEFAULT NULL,
  `label_spesimen_nama_pasien_tanggal_lahir` varchar(10) DEFAULT NULL,
  `permasalahan_peralatan_yang_perlu_disikapi` varchar(10) DEFAULT NULL,
  `pesan_khusus_untuk_pemulihan_pasien` varchar(10) DEFAULT NULL,
  `jam_sign_in` time DEFAULT NULL,
  `id_dokter_anestesi` int(11) DEFAULT NULL,
  `id_perawat_anestesi` int(11) DEFAULT NULL,
  `jam_time_out` time DEFAULT NULL,
  `id_perawat_sirkuler` int(11) DEFAULT NULL,
  `jam_sign_out` time DEFAULT NULL,
  `id_dokter_operator` int(11) DEFAULT NULL,
  `id_perawat_intrumen` int(11) DEFAULT NULL,
  `status` int(11) DEFAULT '1',
  `id_user` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `dilakukan_pemasangan_implan` enum('ya') DEFAULT NULL,
  `bagian_pemasangan_implan` varchar(255) DEFAULT NULL,
  `jenis_implan` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `id_visit` (`id_visit`),
  KEY `id_dokter_anestesi` (`id_dokter_anestesi`),
  KEY `id_perawat_anestesi` (`id_perawat_anestesi`),
  KEY `id_perawat_sirkuler` (`id_perawat_sirkuler`),
  KEY `id_dokter_operator` (`id_dokter_operator`),
  KEY `id_perawat_intrumen` (`id_perawat_intrumen`)
) ENGINE=InnoDB AUTO_INCREMENT=1476 DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `keys`
--

DROP TABLE IF EXISTS `keys`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `keys` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `key` varchar(40) NOT NULL,
  `level` int(11) NOT NULL,
  `ignore_limits` tinyint(1) NOT NULL DEFAULT '0',
  `date_created` int(11) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `lgs_faktur`
--

DROP TABLE IF EXISTS `lgs_faktur`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `lgs_faktur` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nomor` varchar(50) NOT NULL,
  `id_supplier` int(11) NOT NULL,
  `tanggal` date NOT NULL,
  `jumlah` double NOT NULL DEFAULT '0',
  `diskon` double NOT NULL DEFAULT '0',
  `ppn` double DEFAULT '0',
  `total` double NOT NULL DEFAULT '0',
  `lunas` smallint(6) DEFAULT NULL,
  `jatuh_tempo` date DEFAULT NULL,
  `keterangan` text,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `id_user` int(11) NOT NULL,
  `status` tinyint(4) NOT NULL DEFAULT '1',
  `tanggal_lunas` date DEFAULT NULL,
  `jumlah_bayar` double DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_no_faktur` (`nomor`),
  KEY `id_supplier` (`id_supplier`)
) ENGINE=InnoDB AUTO_INCREMENT=455 DEFAULT CHARSET=utf8;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `lgs_faktur_detail`
--

DROP TABLE IF EXISTS `lgs_faktur_detail`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `lgs_faktur_detail` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_lgs_faktur` int(11) NOT NULL,
  `id_obat` int(11) NOT NULL,
  `qty` int(11) NOT NULL,
  `harga_beli` double NOT NULL,
  `diskon` text,
  `ed` date NOT NULL,
  `batch` varchar(50) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `id_user` int(11) NOT NULL,
  `status` tinyint(4) NOT NULL DEFAULT '1',
  `qty_send` int(11) DEFAULT NULL,
  `repackaged_status` smallint(6) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `id_lgs_faktur` (`id_lgs_faktur`),
  KEY `id_obat` (`id_obat`)
) ENGINE=InnoDB AUTO_INCREMENT=2723 DEFAULT CHARSET=utf8;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `lgs_log_stok`
--

DROP TABLE IF EXISTS `lgs_log_stok`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `lgs_log_stok` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_lgs_faktur_detail` int(11) NOT NULL,
  `id_gudang` int(11) NOT NULL,
  `qty` int(11) NOT NULL,
  `tanggal_transaksi` datetime NOT NULL COMMENT 'diisi sesuai dengan tanggal transaksi. jika itu transaksi penerimaan, maka diisi tanggal penerimaan. jika itu mutasi maka diisi tanggal mutasi, jika peresepan keluar diisi tanggal kpn diresepkan',
  `harga_jual` double NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` date DEFAULT NULL,
  `deleted_at` date DEFAULT NULL,
  `id_user` int(11) NOT NULL,
  `status` tinyint(4) NOT NULL DEFAULT '1',
  PRIMARY KEY (`id`),
  KEY `id_lgs_faktur_detail` (`id_lgs_faktur_detail`),
  KEY `id_gudang` (`id_gudang`)
) ENGINE=InnoDB AUTO_INCREMENT=2634 DEFAULT CHARSET=utf8;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `lgs_mutasi`
--

DROP TABLE IF EXISTS `lgs_mutasi`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `lgs_mutasi` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_gudang_asal` int(11) NOT NULL,
  `id_gudang_tujuan` int(11) NOT NULL,
  `note` varchar(255) NOT NULL,
  `tanggal` date NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` date DEFAULT NULL,
  `deleted_at` date DEFAULT NULL,
  `id_user` int(11) NOT NULL,
  `status` tinyint(4) NOT NULL DEFAULT '1',
  PRIMARY KEY (`id`),
  KEY `id_gudang_asal` (`id_gudang_asal`),
  KEY `id_gudang_tujuan` (`id_gudang_tujuan`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `lgs_mutasi_detail`
--

DROP TABLE IF EXISTS `lgs_mutasi_detail`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `lgs_mutasi_detail` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_mutasi` int(11) NOT NULL,
  `id_lgs_faktur_detail` int(11) NOT NULL,
  `qty` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `id_user` int(11) NOT NULL,
  `status` tinyint(4) NOT NULL DEFAULT '1',
  PRIMARY KEY (`id`),
  KEY `id_mutasi` (`id_mutasi`),
  KEY `id_lgs_faktur_detail` (`id_lgs_faktur_detail`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `lgs_pengeluaran`
--

DROP TABLE IF EXISTS `lgs_pengeluaran`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `lgs_pengeluaran` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `tanggal` date NOT NULL,
  `id_pegawai` int(11) NOT NULL,
  `keperluan` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `status` int(11) NOT NULL DEFAULT '1',
  `id_user` int(11) NOT NULL,
  `pembeli` text,
  `flag` enum('apotek_bebas','pengeluaran') DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `id_pegawai` (`id_pegawai`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `lgs_pengeluaran_detail`
--

DROP TABLE IF EXISTS `lgs_pengeluaran_detail`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `lgs_pengeluaran_detail` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_lgs_pengeluaran` int(11) NOT NULL,
  `id_lgs_log_stok` int(11) NOT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `id_user` int(11) NOT NULL,
  `status` int(11) NOT NULL DEFAULT '1',
  `jumlah` float DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `id_lgs_pengeluaran` (`id_lgs_pengeluaran`),
  KEY `id_lgs_log_stok` (`id_lgs_log_stok`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `lgs_stock`
--

DROP TABLE IF EXISTS `lgs_stock`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `lgs_stock` (
  `id` text
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `lgs_stock_repackaged`
--

DROP TABLE IF EXISTS `lgs_stock_repackaged`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `lgs_stock_repackaged` (
  `id` bigint(20) NOT NULL AUTO_INCREMENT,
  `lgs_faktur_detail_id` int(11) NOT NULL,
  `stock_before` int(11) NOT NULL,
  `unit_id_before` int(11) NOT NULL,
  `stock_after` int(11) NOT NULL,
  `unit_id_after` int(11) NOT NULL,
  `status` smallint(6) NOT NULL DEFAULT '1',
  `description` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `lgs_faktur_detail_id` (`lgs_faktur_detail_id`) USING BTREE,
  KEY `unit_id_before` (`unit_id_before`),
  KEY `unit_id_after` (`unit_id_after`),
  CONSTRAINT `lgs_stock_repackaged_ibfk_1` FOREIGN KEY (`lgs_faktur_detail_id`) REFERENCES `lgs_faktur_detail` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=529 DEFAULT CHARSET=utf8;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `log_bpjs`
--

DROP TABLE IF EXISTS `log_bpjs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `log_bpjs` (
  `id` bigint(20) NOT NULL AUTO_INCREMENT,
  `url` varchar(255) DEFAULT NULL,
  `payload_request` text,
  `timestamp_request` varchar(255) DEFAULT NULL,
  `status_http_response` smallint(6) DEFAULT NULL,
  `payload_response_encripted` text,
  `message_response` varchar(255) DEFAULT NULL,
  `user` varchar(255) DEFAULT NULL,
  `status` enum('0','1') NOT NULL DEFAULT '1',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  `deleted_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=1124034 DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `log_ihs`
--

DROP TABLE IF EXISTS `log_ihs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `log_ihs` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `url` varchar(255) DEFAULT NULL,
  `method` varchar(100) DEFAULT NULL,
  `payload` text,
  `response` text,
  `user` varchar(255) DEFAULT NULL,
  `status` enum('0','1') NOT NULL DEFAULT '1',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  `deleted_at` datetime DEFAULT NULL,
  `data` text,
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_uuid` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=1399460 DEFAULT CHARSET=utf8;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `log_kso`
--

DROP TABLE IF EXISTS `log_kso`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `log_kso` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `url` varchar(255) DEFAULT NULL,
  `method` varchar(100) DEFAULT NULL,
  `payload` text,
  `response` text,
  `user` varchar(255) DEFAULT NULL,
  `status` enum('0','1') NOT NULL DEFAULT '1',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  `deleted_at` datetime DEFAULT NULL,
  `data` text,
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_uuid` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=40567 DEFAULT CHARSET=utf8;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `log_simbara`
--

DROP TABLE IF EXISTS `log_simbara`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `log_simbara` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `date` date DEFAULT NULL,
  `response_status` text,
  `response_message` text,
  `return_id` int(11) DEFAULT NULL,
  `type` enum('penerimaan','pengeluaran') DEFAULT NULL,
  `status` enum('0','1') NOT NULL DEFAULT '1',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `log_simbara_detail`
--

DROP TABLE IF EXISTS `log_simbara_detail`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `log_simbara_detail` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_log_simbara` int(11) DEFAULT NULL,
  `kode` varchar(100) DEFAULT NULL,
  `merk` varchar(100) DEFAULT NULL,
  `qty` varchar(100) DEFAULT NULL,
  `harga` varchar(100) DEFAULT NULL,
  `batch` varchar(100) DEFAULT NULL,
  `status` enum('0','1') NOT NULL DEFAULT '1',
  `ed` date DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `id_log_simbara` (`id_log_simbara`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `map_diagnosis_rencana_tujuan`
--

DROP TABLE IF EXISTS `map_diagnosis_rencana_tujuan`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `map_diagnosis_rencana_tujuan` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_diagnosis_keperawatan` int(11) NOT NULL,
  `id_rencana_tujuan` int(11) NOT NULL,
  `id_user` int(11) NOT NULL,
  `status` int(11) NOT NULL DEFAULT '1',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL,
  `deleted_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `id_diagnosis_keperawatan` (`id_diagnosis_keperawatan`),
  KEY `id_rencana_tujuan` (`id_rencana_tujuan`)
) ENGINE=InnoDB AUTO_INCREMENT=16 DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `map_form_interpretasi`
--

DROP TABLE IF EXISTS `map_form_interpretasi`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `map_form_interpretasi` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_form` int(11) NOT NULL,
  `id_interpretasi` int(11) NOT NULL,
  `deskripsi` varchar(255) DEFAULT NULL,
  `status` int(11) DEFAULT '1',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `id_user` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `id_form` (`id_form`),
  KEY `id_interpretasi` (`id_interpretasi`)
) ENGINE=InnoDB AUTO_INCREMENT=244 DEFAULT CHARSET=utf8mb4;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `map_form_item`
--

DROP TABLE IF EXISTS `map_form_item`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `map_form_item` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_form` int(11) NOT NULL,
  `id_item` int(11) NOT NULL,
  `deskripsi` varchar(255) DEFAULT NULL,
  `status` int(11) DEFAULT '1',
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `id_user` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `id_form` (`id_form`),
  KEY `id_item` (`id_item`)
) ENGINE=InnoDB AUTO_INCREMENT=115 DEFAULT CHARSET=utf8mb4;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `map_grup_item_lab`
--

DROP TABLE IF EXISTS `map_grup_item_lab`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `map_grup_item_lab` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_grup` int(11) DEFAULT NULL,
  `id_item` int(11) DEFAULT NULL,
  `status` enum('0','1') NOT NULL DEFAULT '1',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_at` timestamp NOT NULL DEFAULT '0000-00-00 00:00:00',
  PRIMARY KEY (`id`),
  KEY `id_grup` (`id_grup`),
  KEY `id_item` (`id_item`)
) ENGINE=InnoDB AUTO_INCREMENT=517 DEFAULT CHARSET=utf8mb4;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `map_grup_kelompok_rad`
--

DROP TABLE IF EXISTS `map_grup_kelompok_rad`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `map_grup_kelompok_rad` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_grup_rad` int(11) DEFAULT NULL,
  `id_kelompok_rad` int(11) DEFAULT NULL,
  `status` int(11) NOT NULL DEFAULT '1',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT '0000-00-00 00:00:00' ON UPDATE CURRENT_TIMESTAMP,
  `deleted_at` datetime NOT NULL,
  `id_user` int(11) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `id_grup_rad` (`id_grup_rad`),
  KEY `id_kelompok_rad` (`id_kelompok_rad`)
) ENGINE=InnoDB AUTO_INCREMENT=114 DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `map_jenis_tarif_komponen`
--

DROP TABLE IF EXISTS `map_jenis_tarif_komponen`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `map_jenis_tarif_komponen` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_jenis_tarif` int(11) DEFAULT NULL,
  `persen` double DEFAULT NULL,
  `id_komponen` int(11) DEFAULT NULL,
  `status` enum('0','1') NOT NULL DEFAULT '1',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `id_user` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `id_jenis_tarif` (`id_jenis_tarif`),
  KEY `id_komponen` (`id_komponen`)
) ENGINE=InnoDB AUTO_INCREMENT=56 DEFAULT CHARSET=utf8mb4;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `map_koas_dpjp`
--

DROP TABLE IF EXISTS `map_koas_dpjp`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `map_koas_dpjp` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_visit` int(11) NOT NULL,
  `id_dokter` int(11) NOT NULL,
  `id_koas` int(11) NOT NULL,
  `status` int(11) NOT NULL DEFAULT '1',
  `id_user` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL,
  `deleted_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `id_visit` (`id_visit`),
  KEY `id_dokter` (`id_dokter`),
  KEY `id_koas` (`id_koas`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `map_paket_obat`
--

DROP TABLE IF EXISTS `map_paket_obat`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `map_paket_obat` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_ref_paket_obat` int(11) DEFAULT NULL,
  `id_ref_obat` int(11) DEFAULT NULL,
  `jumlah` int(11) DEFAULT NULL,
  `sub_total` int(11) DEFAULT NULL,
  `status` enum('0','1') DEFAULT '1',
  `created_at` text,
  `updated_at` text,
  `deleted_at` text,
  `id_user` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `id_ref_paket_obat` (`id_ref_paket_obat`),
  KEY `id_ref_obat` (`id_ref_obat`)
) ENGINE=InnoDB AUTO_INCREMENT=59157 DEFAULT CHARSET=utf8;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `map_paket_tindakan`
--

DROP TABLE IF EXISTS `map_paket_tindakan`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `map_paket_tindakan` (
  `id` smallint(6) NOT NULL AUTO_INCREMENT,
  `id_ref_paket_tindakan` smallint(6) DEFAULT NULL,
  `id_ref_tarif_tindakan` smallint(6) DEFAULT NULL,
  `status` enum('0','1') NOT NULL DEFAULT '1',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `id_user` smallint(6) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `id_ref_paket_tindakan` (`id_ref_paket_tindakan`),
  KEY `id_ref_tarif_tindakan` (`id_ref_tarif_tindakan`)
) ENGINE=InnoDB AUTO_INCREMENT=18 DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `map_ref_tindakan_user`
--

DROP TABLE IF EXISTS `map_ref_tindakan_user`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `map_ref_tindakan_user` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_ref_tindakan` int(11) NOT NULL,
  `id_aktor` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL,
  `deleted_at` datetime NOT NULL,
  `id_user` int(11) NOT NULL,
  `status` int(11) NOT NULL DEFAULT '1',
  PRIMARY KEY (`id`),
  KEY `id_ref_tindakan` (`id_ref_tindakan`),
  KEY `id_aktor` (`id_aktor`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `map_rencana_tujuan_intervensi`
--

DROP TABLE IF EXISTS `map_rencana_tujuan_intervensi`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `map_rencana_tujuan_intervensi` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_rencana_tujuan` int(11) NOT NULL,
  `id_rencana_intervensi` int(11) NOT NULL,
  `id_user` int(11) NOT NULL,
  `status` int(11) NOT NULL DEFAULT '1',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL,
  `deleted_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `id_rencana_tujuan` (`id_rencana_tujuan`),
  KEY `id_rencana_intervensi` (`id_rencana_intervensi`)
) ENGINE=InnoDB AUTO_INCREMENT=39 DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `map_tarif_tindakan_komponen`
--

DROP TABLE IF EXISTS `map_tarif_tindakan_komponen`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `map_tarif_tindakan_komponen` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_tarif_tindakan` int(11) DEFAULT NULL,
  `id_map_jenis_tarif_komponen` int(11) DEFAULT NULL,
  `harga` int(11) DEFAULT NULL,
  `status` enum('0','1') NOT NULL DEFAULT '1',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `id_user` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `id_tarif_tindakan` (`id_tarif_tindakan`),
  KEY `id_map_jenis_tarif_komponen` (`id_map_jenis_tarif_komponen`)
) ENGINE=InnoDB AUTO_INCREMENT=544 DEFAULT CHARSET=utf8mb4;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `map_tarif_tindakan_poliklinik`
--

DROP TABLE IF EXISTS `map_tarif_tindakan_poliklinik`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `map_tarif_tindakan_poliklinik` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_poliklinik` smallint(6) DEFAULT NULL,
  `id_ref_tarif_tindakan` smallint(6) DEFAULT NULL,
  `status` enum('0','1') NOT NULL DEFAULT '1',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `id_user` smallint(6) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `id_poliklinik` (`id_poliklinik`),
  KEY `id_ref_tarif_tindakan` (`id_ref_tarif_tindakan`)
) ENGINE=InnoDB AUTO_INCREMENT=757 DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `map_tindakan_kelompok_laporan`
--

DROP TABLE IF EXISTS `map_tindakan_kelompok_laporan`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `map_tindakan_kelompok_laporan` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_kelompok_laporan` smallint(6) DEFAULT NULL,
  `id_ref_tarif_tindakan` smallint(6) DEFAULT NULL,
  `status` enum('0','1') NOT NULL DEFAULT '1',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `id_user` smallint(6) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `id_kelompok_laporan` (`id_kelompok_laporan`),
  KEY `id_ref_tarif_tindakan` (`id_ref_tarif_tindakan`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `master_person_index`
--

DROP TABLE IF EXISTS `master_person_index`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `master_person_index` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `no_ktp` bigint(20) DEFAULT NULL,
  `nama` varchar(50) DEFAULT NULL,
  `nama_ibu` varchar(50) DEFAULT NULL,
  `nama_pasangan` varchar(50) DEFAULT NULL,
  `gender` enum('L','P') DEFAULT NULL,
  `tgl_lahir` date DEFAULT NULL,
  `tempat_lahir` varchar(50) DEFAULT NULL,
  `alamat` varchar(255) DEFAULT NULL,
  `id_provinsi` char(2) DEFAULT NULL,
  `id_kabupaten` char(4) DEFAULT NULL,
  `id_kecamatan` char(7) DEFAULT NULL,
  `id_kelurahan` char(10) DEFAULT NULL,
  `no_hp` varchar(50) NOT NULL,
  `email` varchar(50) DEFAULT NULL,
  `agama` enum('Islam','Kristen','Katolik','Hindu','Budha','Khong Hucu') DEFAULT NULL,
  `kebangsaan` enum('WNI','WNA') DEFAULT NULL,
  `gol_darah` enum('A','B','O','AB','-') DEFAULT NULL,
  `status_perkawinan` enum('Belum Kawin','Kawin','Cerai Hidup','Cerai Mati','Duda','Janda') DEFAULT NULL,
  `id_pendidikan` int(11) DEFAULT NULL,
  `id_pekerjaan` int(11) DEFAULT NULL,
  `jenis_person` enum('pasien','dokter','karyawan') DEFAULT NULL,
  `status` enum('0','1') DEFAULT '1',
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `id_user` int(11) DEFAULT NULL,
  `kode_pos` varchar(50) DEFAULT NULL,
  `foto` varchar(255) DEFAULT NULL,
  `photo_path` varchar(255) DEFAULT NULL,
  `alergi_obat` varchar(255) DEFAULT NULL,
  `alergi_obat_reaksi` varchar(255) DEFAULT NULL,
  `alergi_makanan` varchar(255) DEFAULT NULL,
  `alergi_makanan_reaksi` varchar(255) DEFAULT NULL,
  `alergi_minuman` varchar(255) DEFAULT NULL,
  `alergi_minuman_reaksi` varchar(255) DEFAULT NULL,
  `alergi_lainnya` varchar(255) DEFAULT NULL,
  `alergi_lainnya_reaksi` varchar(255) DEFAULT NULL,
  `ihs_id` varchar(255) DEFAULT NULL,
  `parent_id` int(11) DEFAULT NULL,
  `nama_keluarga_dekat` varchar(255) DEFAULT NULL,
  `hubungan_keluarga_dekat` varchar(255) DEFAULT NULL,
  `nohp_keluarga_dekat` varchar(15) DEFAULT NULL,
  `alamat_keluarga_dekat` text,
  `hak_kelas` varchar(50) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `id_kabupaten` (`id_kabupaten`) USING BTREE,
  KEY `id_kecamatan` (`id_kecamatan`) USING BTREE,
  KEY `id_kelurahan` (`id_kelurahan`) USING BTREE,
  KEY `id_pekerjaan` (`id_pekerjaan`) USING BTREE,
  KEY `id_pendidikan` (`id_pendidikan`) USING BTREE,
  KEY `id_provinsi` (`id_provinsi`) USING BTREE,
  KEY `id_user` (`id_user`) USING BTREE
) ENGINE=InnoDB AUTO_INCREMENT=30661 DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `option_value`
--

DROP TABLE IF EXISTS `option_value`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `option_value` (
  `uuid` varchar(50) NOT NULL,
  `id_visit` int(11) NOT NULL,
  `date_d` datetime DEFAULT NULL,
  `variable` varchar(255) NOT NULL,
  `value` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `status` smallint(6) NOT NULL DEFAULT '1',
  `created_by` int(11) NOT NULL,
  `updated_by` int(11) DEFAULT NULL,
  `deleted_by` int(11) DEFAULT NULL,
  `pemeriksaan_type` varchar(255) DEFAULT NULL,
  `description` varchar(255) DEFAULT NULL,
  UNIQUE KEY `unique_uid` (`uuid`) USING BTREE,
  UNIQUE KEY `uuid` (`uuid`) USING BTREE,
  KEY `index_variable` (`variable`) USING BTREE,
  KEY `id_visit` (`id_visit`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 ROW_FORMAT=DYNAMIC;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `ref_asal_rujukan`
--

DROP TABLE IF EXISTS `ref_asal_rujukan`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `ref_asal_rujukan` (
  `id` bigint(20) NOT NULL AUTO_INCREMENT,
  `kode` varchar(10) DEFAULT NULL,
  `nama` varchar(100) DEFAULT NULL,
  `alamat` varchar(100) DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `deleted_at` datetime DEFAULT NULL,
  `status` smallint(6) NOT NULL DEFAULT '1',
  `id_user` smallint(6) NOT NULL,
  `is_inacbg` int(11) DEFAULT NULL,
  `kode_inacbg` varchar(10) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=19 DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `ref_bangsal`
--

DROP TABLE IF EXISTS `ref_bangsal`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `ref_bangsal` (
  `id` bigint(20) NOT NULL AUTO_INCREMENT,
  `id_lantai` bigint(20) DEFAULT NULL,
  `kode` varchar(10) DEFAULT NULL,
  `nama` varchar(100) DEFAULT NULL,
  `deskripsi` text,
  `status` enum('0','1') NOT NULL DEFAULT '1',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT '0000-00-00 00:00:00' ON UPDATE CURRENT_TIMESTAMP,
  `deleted_at` datetime NOT NULL,
  `id_user` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `id_lantai` (`id_lantai`) USING BTREE,
  KEY `id_user` (`id_user`) USING BTREE
) ENGINE=InnoDB AUTO_INCREMENT=32 DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `ref_bed`
--

DROP TABLE IF EXISTS `ref_bed`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `ref_bed` (
  `id` bigint(20) NOT NULL AUTO_INCREMENT,
  `id_kamar` int(11) DEFAULT NULL,
  `nama` varchar(100) DEFAULT NULL,
  `deskripsi` text,
  `tersedia` enum('kosong','terpakai') DEFAULT 'kosong',
  `status` enum('0','1') NOT NULL DEFAULT '1',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT '0000-00-00 00:00:00' ON UPDATE CURRENT_TIMESTAMP,
  `deleted_at` datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
  `id_user` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `id_kamar` (`id_kamar`) USING BTREE,
  KEY `id_user` (`id_user`) USING BTREE
) ENGINE=InnoDB AUTO_INCREMENT=282 DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `ref_cob`
--

DROP TABLE IF EXISTS `ref_cob`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `ref_cob` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nama` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL,
  `deleted_at` datetime NOT NULL,
  `id_user` int(11) NOT NULL,
  `status` int(11) NOT NULL DEFAULT '1',
  `kode` varchar(5) NOT NULL,
  KEY `index_id1` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `ref_diagnosa`
--

DROP TABLE IF EXISTS `ref_diagnosa`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `ref_diagnosa` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `code` varchar(11) DEFAULT NULL,
  `code_root` varchar(11) DEFAULT NULL,
  `nama` varchar(50) DEFAULT NULL,
  `nama_en` varchar(50) DEFAULT NULL,
  `deskripsi` varchar(100) DEFAULT NULL,
  `riwayat_penyakit` enum('0','1') DEFAULT '0',
  `status` enum('0','1') NOT NULL DEFAULT '1',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `id_user` int(11) DEFAULT NULL,
  `ihs_id` varchar(255) DEFAULT NULL,
  `kode_inacbg` varchar(100) DEFAULT NULL,
  `deskripsi_inacbg` text,
  `tarif_kelas1` float DEFAULT NULL,
  `tarif_kelas2` float DEFAULT NULL,
  `tarif_kelas3` float DEFAULT NULL,
  `tarif_rawat_jalan` float DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `id_test` (`code`) USING BTREE,
  KEY `id_user` (`id_user`) USING BTREE
) ENGINE=InnoDB AUTO_INCREMENT=16536 DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `ref_diagnosis_keperawatan`
--

DROP TABLE IF EXISTS `ref_diagnosis_keperawatan`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `ref_diagnosis_keperawatan` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nama` text NOT NULL,
  `keterangan` text,
  `status` enum('0','1') NOT NULL DEFAULT '1',
  `id_user` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL,
  `deleted_at` datetime NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `ref_dokter`
--

DROP TABLE IF EXISTS `ref_dokter`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `ref_dokter` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_mpi` int(11) DEFAULT NULL,
  `id_spesialisasi` int(11) DEFAULT NULL,
  `no_str` varchar(25) DEFAULT NULL,
  `sip` varchar(255) DEFAULT NULL,
  `masa_berlaku` date DEFAULT NULL,
  `status` enum('0','1') NOT NULL DEFAULT '1',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT '0000-00-00 00:00:00' ON UPDATE CURRENT_TIMESTAMP,
  `deleted_at` datetime NOT NULL,
  `id_user` int(11) DEFAULT NULL,
  `kode_dpjp` varchar(255) DEFAULT NULL,
  `ttd` text,
  `ihs_id` varchar(255) DEFAULT NULL,
  `kode_antrian` varchar(10) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `id_mpi` (`id_mpi`) USING BTREE,
  KEY `id_spesialisasi` (`id_spesialisasi`) USING BTREE,
  KEY `id_user` (`id_user`) USING BTREE,
  CONSTRAINT `ref_dokter_ibfk_2` FOREIGN KEY (`id_mpi`) REFERENCES `master_person_index` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `ref_dokter_ibfk_3` FOREIGN KEY (`id_spesialisasi`) REFERENCES `ref_spesialisasi` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=126 DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `ref_faskes`
--

DROP TABLE IF EXISTS `ref_faskes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `ref_faskes` (
  `code` varchar(255) CHARACTER SET utf8 NOT NULL,
  `nama` varchar(255) CHARACTER SET utf8 DEFAULT NULL,
  `alamat` varchar(150) DEFAULT NULL,
  `rayonisasi` enum('0','1') NOT NULL DEFAULT '1',
  `status` smallint(6) NOT NULL DEFAULT '1',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  PRIMARY KEY (`code`),
  UNIQUE KEY `code` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `ref_form`
--

DROP TABLE IF EXISTS `ref_form`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `ref_form` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `kode` varchar(10) NOT NULL DEFAULT 'default',
  `nama` varchar(255) DEFAULT NULL,
  `deskripsi` varchar(255) DEFAULT NULL,
  `status` smallint(6) DEFAULT '1',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `id_user` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `ref_form_interpretasi`
--

DROP TABLE IF EXISTS `ref_form_interpretasi`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `ref_form_interpretasi` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nama` text,
  `deskripsi` text,
  `status` int(11) DEFAULT '1',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `id_user` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `ref_form_item`
--

DROP TABLE IF EXISTS `ref_form_item`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `ref_form_item` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nama` text,
  `deskripsi` text,
  `status` int(11) DEFAULT '1',
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `id_user` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=28 DEFAULT CHARSET=utf8mb4;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `ref_form_review`
--

DROP TABLE IF EXISTS `ref_form_review`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `ref_form_review` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nama` varchar(100) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL,
  `deleted_at` datetime NOT NULL,
  `status` int(11) NOT NULL DEFAULT '1',
  `id_user` int(11) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `ref_gedung`
--

DROP TABLE IF EXISTS `ref_gedung`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `ref_gedung` (
  `id` bigint(20) NOT NULL AUTO_INCREMENT,
  `nama` varchar(100) DEFAULT NULL,
  `deskripsi` text,
  `status` enum('1','0') NOT NULL DEFAULT '1',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT '0000-00-00 00:00:00' ON UPDATE CURRENT_TIMESTAMP,
  `deleted_at` datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
  `id_user` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `id_user` (`id_user`) USING BTREE
) ENGINE=InnoDB AUTO_INCREMENT=162 DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `ref_generik`
--

DROP TABLE IF EXISTS `ref_generik`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `ref_generik` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_hlp` int(11) DEFAULT NULL,
  `nama_objek` text,
  `sediaan` varchar(255) DEFAULT NULL,
  `status` int(11) DEFAULT '1',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `id_user` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `ref_grup_lab`
--

DROP TABLE IF EXISTS `ref_grup_lab`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `ref_grup_lab` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nama` varchar(50) DEFAULT NULL,
  `id_kategori_lab` int(11) DEFAULT NULL,
  `deskripsi` text,
  `harga` float DEFAULT NULL,
  `diskon` float DEFAULT NULL,
  `status` enum('0','1','2') DEFAULT '1',
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `id_user` int(11) DEFAULT NULL,
  `harga_jaspel` float DEFAULT NULL,
  `loinc_code` text,
  `loinc_url` text,
  `snomed_code` text,
  `snomed_url` text,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=302 DEFAULT CHARSET=utf8mb4;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `ref_grup_rad`
--

DROP TABLE IF EXISTS `ref_grup_rad`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `ref_grup_rad` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_kategori_rad` int(11) DEFAULT NULL,
  `id_tipe_rad` int(11) DEFAULT NULL,
  `nama` varchar(255) DEFAULT NULL,
  `harga` int(11) DEFAULT NULL,
  `harga_interpretasi` int(11) DEFAULT NULL,
  `deskripsi` varchar(255) DEFAULT NULL,
  `status` int(11) NOT NULL DEFAULT '1',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `id_user` int(11) NOT NULL DEFAULT '1',
  `id_ref_jenis_kegiatan` int(11) DEFAULT NULL,
  `loinc_code` text,
  `loinc_url` text,
  PRIMARY KEY (`id`),
  KEY `ref_grup_rad_ibfk_1` (`id_ref_jenis_kegiatan`),
  CONSTRAINT `ref_grup_rad_ibfk_1` FOREIGN KEY (`id_ref_jenis_kegiatan`) REFERENCES `ref_jenis_kegiatan` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=76 DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `ref_gudang`
--

DROP TABLE IF EXISTS `ref_gudang`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `ref_gudang` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `kode` text,
  `nama` varchar(50) DEFAULT NULL,
  `deskripsi` varchar(50) DEFAULT NULL,
  `type` int(11) DEFAULT NULL,
  `status` enum('0','1') NOT NULL DEFAULT '1',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `id_user` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `ref_hambatan_belajar`
--

DROP TABLE IF EXISTS `ref_hambatan_belajar`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `ref_hambatan_belajar` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nama` varchar(100) NOT NULL,
  `status` int(11) NOT NULL DEFAULT '1',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL,
  `deleted_at` datetime NOT NULL,
  `id_user` int(11) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `ref_icd9`
--

DROP TABLE IF EXISTS `ref_icd9`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `ref_icd9` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `kode` varchar(45) DEFAULT NULL,
  `nama` varchar(255) DEFAULT NULL,
  `name` varchar(255) DEFAULT NULL,
  `keterangan` text,
  `id_user` int(11) DEFAULT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated-at` datetime DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `status` int(11) DEFAULT '1',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `ref_icd_9`
--

DROP TABLE IF EXISTS `ref_icd_9`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `ref_icd_9` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `kode` varchar(255) NOT NULL,
  `nama` text NOT NULL,
  `status` int(11) NOT NULL DEFAULT '1',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL,
  `deleted_at` datetime NOT NULL,
  `id_user` int(11) NOT NULL,
  `kode_inacbg` varchar(100) DEFAULT NULL,
  `deskripsi_inacbg` text,
  `tarif_kelas1` float DEFAULT NULL,
  `tarif_kelas2` float DEFAULT NULL,
  `tarif_kelas3` float DEFAULT NULL,
  `tarif_rawat_jalan` float DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=99 DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `ref_instrumen_operasi`
--

DROP TABLE IF EXISTS `ref_instrumen_operasi`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `ref_instrumen_operasi` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nama` varchar(100) DEFAULT NULL,
  `keterangan` text,
  `stok` int(11) DEFAULT NULL,
  `log_stok` int(11) DEFAULT NULL,
  `status` int(11) DEFAULT '1',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `id_user` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `ref_interaksi_obat`
--

DROP TABLE IF EXISTS `ref_interaksi_obat`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `ref_interaksi_obat` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_generik1` int(11) DEFAULT NULL,
  `id_generik2` int(11) DEFAULT NULL,
  `deskripsi` text,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `status` int(11) DEFAULT '1',
  `id_user` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `ref_item_lab`
--

DROP TABLE IF EXISTS `ref_item_lab`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `ref_item_lab` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nama` varchar(255) DEFAULT NULL,
  `standar_normal` varchar(255) CHARACTER SET utf8 COLLATE utf8_unicode_ci DEFAULT NULL,
  `satuan` varchar(255) DEFAULT NULL,
  `status` enum('0','1','2') DEFAULT '1',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `id_user` varchar(25) DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  `lionic_code` varchar(10) DEFAULT NULL,
  `lionic_name` varchar(255) DEFAULT NULL,
  `lionic_link` text,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=316 DEFAULT CHARSET=utf8mb4;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `ref_item_rad`
--

DROP TABLE IF EXISTS `ref_item_rad`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `ref_item_rad` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_kelompok_item_rad` int(11) DEFAULT NULL,
  `nama` varchar(255) DEFAULT NULL,
  `status` int(11) NOT NULL DEFAULT '1',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT '0000-00-00 00:00:00' ON UPDATE CURRENT_TIMESTAMP,
  `deleted_at` datetime NOT NULL,
  `id_user` int(11) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=51 DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `ref_jabatan`
--

DROP TABLE IF EXISTS `ref_jabatan`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `ref_jabatan` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `jabatan` varchar(50) NOT NULL,
  `deskripsi` varchar(50) DEFAULT NULL,
  `status` enum('0','1') NOT NULL DEFAULT '1',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `id_user` int(11) NOT NULL,
  `kode` varchar(20) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=50 DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `ref_jenis_asuransi`
--

DROP TABLE IF EXISTS `ref_jenis_asuransi`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `ref_jenis_asuransi` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `jenis_asuransi` varchar(50) NOT NULL,
  `pemerintah` tinyint(1) NOT NULL,
  `status` int(11) NOT NULL DEFAULT '1',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL,
  `deleted_at` datetime NOT NULL,
  `id_user` int(11) NOT NULL,
  `type` enum('UMUM','BPJS','PRIVATE') DEFAULT NULL,
  `id_inacbg` varchar(10) NOT NULL,
  `kode` varchar(50) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=45 DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `ref_jenis_diet`
--

DROP TABLE IF EXISTS `ref_jenis_diet`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `ref_jenis_diet` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nama` varchar(50) NOT NULL,
  `deskripsi` varchar(255) DEFAULT NULL,
  `status` enum('0','1') NOT NULL DEFAULT '1',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `id_user` int(11) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=21 DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `ref_jenis_kegiatan`
--

DROP TABLE IF EXISTS `ref_jenis_kegiatan`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `ref_jenis_kegiatan` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_user` int(11) DEFAULT NULL,
  `parent_id` int(11) DEFAULT NULL,
  `nama` varchar(100) NOT NULL,
  `status` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  `deleted_at` timestamp NULL DEFAULT NULL,
  `tipe` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `parent_id` (`parent_id`) USING BTREE,
  CONSTRAINT `ref_jenis_kegiatan_ibfk_1` FOREIGN KEY (`parent_id`) REFERENCES `ref_jenis_kegiatan` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=92 DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `ref_jenis_layanan`
--

DROP TABLE IF EXISTS `ref_jenis_layanan`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `ref_jenis_layanan` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nama` varchar(45) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT '0000-00-00 00:00:00',
  `updated_at` datetime DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `id_user` int(11) DEFAULT NULL,
  `status` enum('0','1') DEFAULT '1',
  `tipe` varchar(10) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=41 DEFAULT CHARSET=utf8;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `ref_jenis_surat`
--

DROP TABLE IF EXISTS `ref_jenis_surat`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `ref_jenis_surat` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nama` varchar(50) NOT NULL,
  `deskripsi` varchar(255) DEFAULT NULL,
  `status` enum('0','1') NOT NULL DEFAULT '1',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `id_user` int(11) NOT NULL,
  `resource` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `ref_jenis_tarif`
--

DROP TABLE IF EXISTS `ref_jenis_tarif`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `ref_jenis_tarif` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nama` varchar(255) NOT NULL,
  `deskripsi` varchar(255) NOT NULL,
  `kode` varchar(10) DEFAULT NULL,
  `status` int(11) NOT NULL DEFAULT '1',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL,
  `deleted_at` datetime NOT NULL,
  `id_user` int(11) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=59 DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `ref_jenis_tarif_komponen`
--

DROP TABLE IF EXISTS `ref_jenis_tarif_komponen`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `ref_jenis_tarif_komponen` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nama` varchar(255) DEFAULT NULL,
  `deskripsi` varchar(255) DEFAULT NULL,
  `status` enum('0','1') NOT NULL DEFAULT '1',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `id_user` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `ref_kabupaten`
--

DROP TABLE IF EXISTS `ref_kabupaten`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `ref_kabupaten` (
  `id` char(4) COLLATE utf8_unicode_ci NOT NULL,
  `id_provinsi` char(2) COLLATE utf8_unicode_ci NOT NULL,
  `nama` varchar(255) COLLATE utf8_unicode_ci NOT NULL,
  `kode_kabupaten` varchar(50) COLLATE utf8_unicode_ci NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL,
  `deleted_at` datetime NOT NULL,
  `id_user` int(11) NOT NULL,
  `status` int(11) NOT NULL DEFAULT '1',
  PRIMARY KEY (`id`),
  KEY `regencies_province_id_index` (`id_provinsi`) USING BTREE
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `ref_kamar`
--

DROP TABLE IF EXISTS `ref_kamar`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `ref_kamar` (
  `id` bigint(20) NOT NULL AUTO_INCREMENT,
  `kode` varchar(10) DEFAULT NULL,
  `id_bangsal` bigint(20) DEFAULT NULL,
  `id_kelas` int(11) DEFAULT NULL,
  `nama` varchar(100) DEFAULT NULL,
  `deskripsi` text,
  `status` enum('0','1') NOT NULL DEFAULT '1',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  `deleted_at` datetime NOT NULL,
  `id_user` int(11) DEFAULT NULL,
  `status_update_aplicares` smallint(6) DEFAULT '0',
  `total_bed` int(11) DEFAULT NULL,
  `total_bed_terpakai` int(11) DEFAULT NULL,
  `total_bed_kosong` int(11) DEFAULT NULL,
  `status_update_sirs` smallint(6) DEFAULT '0',
  PRIMARY KEY (`id`),
  KEY `id_bangsal` (`id_bangsal`) USING BTREE,
  KEY `id_kelas` (`id_kelas`) USING BTREE,
  KEY `id_user` (`id_user`) USING BTREE
) ENGINE=InnoDB AUTO_INCREMENT=197 DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `ref_kategori_lab`
--

DROP TABLE IF EXISTS `ref_kategori_lab`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `ref_kategori_lab` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nama` varchar(255) DEFAULT NULL,
  `deskripsi` text,
  `tipe` enum('lab klinik','lab gigi') DEFAULT NULL,
  `status` enum('0','1','2') DEFAULT '1',
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `id_user` int(11) DEFAULT NULL,
  `loinc_code` text,
  `loinc_url` text,
  `snomed_code` text,
  `snomed_url` text,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=30 DEFAULT CHARSET=utf8mb4;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `ref_kategori_obat`
--

DROP TABLE IF EXISTS `ref_kategori_obat`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `ref_kategori_obat` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nama` varchar(255) DEFAULT NULL,
  `deskripsi` text,
  `status` enum('0','1') DEFAULT '1',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `id_user` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `ref_kategori_pertanyaan`
--

DROP TABLE IF EXISTS `ref_kategori_pertanyaan`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `ref_kategori_pertanyaan` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nama` varchar(100) DEFAULT NULL,
  `keterangan` varchar(255) DEFAULT NULL,
  `status` enum('0','1') DEFAULT '1',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `ref_kategori_rad`
--

DROP TABLE IF EXISTS `ref_kategori_rad`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `ref_kategori_rad` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nama` varchar(255) DEFAULT NULL,
  `deskripsi` text,
  `status` enum('0','1','2') DEFAULT '1',
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  `deleted_at` datetime DEFAULT NULL,
  `id_user` int(11) DEFAULT NULL,
  `loinc_code` text,
  `loinc_url` text,
  `snomed_code` text,
  `snomed_url` text,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=31 DEFAULT CHARSET=utf8mb4;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `ref_kategori_radiologi`
--

DROP TABLE IF EXISTS `ref_kategori_radiologi`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `ref_kategori_radiologi` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nama` varchar(255) DEFAULT NULL,
  `deskripsi` text,
  `status` int(11) DEFAULT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `id_user` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `ref_kategori_tindakan`
--

DROP TABLE IF EXISTS `ref_kategori_tindakan`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `ref_kategori_tindakan` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nama` varchar(255) NOT NULL,
  `deskripsi` text NOT NULL,
  `kode` varchar(3) DEFAULT NULL,
  `status` int(11) NOT NULL DEFAULT '1',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL,
  `deleted_at` datetime NOT NULL,
  `id_user` int(11) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=57 DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `ref_kebutuhan_belajar`
--

DROP TABLE IF EXISTS `ref_kebutuhan_belajar`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `ref_kebutuhan_belajar` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nama` varchar(100) NOT NULL,
  `status` int(11) NOT NULL DEFAULT '1',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL,
  `deleted_at` datetime NOT NULL,
  `id_user` int(11) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `ref_kebutuhan_perencanaan_pulang`
--

DROP TABLE IF EXISTS `ref_kebutuhan_perencanaan_pulang`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `ref_kebutuhan_perencanaan_pulang` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nama` text NOT NULL,
  `status` enum('0','1') NOT NULL DEFAULT '1',
  `id_user` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL,
  `deleted_at` datetime NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `ref_kecamatan`
--

DROP TABLE IF EXISTS `ref_kecamatan`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `ref_kecamatan` (
  `id` char(7) COLLATE utf8_unicode_ci NOT NULL,
  `id_kabupaten` char(4) COLLATE utf8_unicode_ci NOT NULL,
  `nama` varchar(255) COLLATE utf8_unicode_ci NOT NULL,
  `kode_kecamatan` varchar(50) COLLATE utf8_unicode_ci NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL,
  `deleted_at` datetime NOT NULL,
  `id_user` int(11) NOT NULL,
  `status` int(11) DEFAULT '1',
  PRIMARY KEY (`id`),
  KEY `districts_id_index` (`id_kabupaten`) USING BTREE,
  CONSTRAINT `ref_kecamatan_ibfk_1` FOREIGN KEY (`id_kabupaten`) REFERENCES `ref_kabupaten` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `ref_kelas`
--

DROP TABLE IF EXISTS `ref_kelas`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `ref_kelas` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nama` varchar(50) DEFAULT NULL,
  `deskripsi` varchar(50) DEFAULT NULL,
  `harga` decimal(10,0) DEFAULT NULL,
  `status` enum('0','1') NOT NULL DEFAULT '1',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT '0000-00-00 00:00:00' ON UPDATE CURRENT_TIMESTAMP,
  `deleted_at` datetime NOT NULL,
  `id_user` int(11) DEFAULT NULL,
  `kode_aplicares` varchar(5) DEFAULT NULL,
  `kode` varchar(10) DEFAULT NULL,
  `kode_sirs` varchar(100) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `id_user` (`id_user`) USING BTREE
) ENGINE=InnoDB AUTO_INCREMENT=19 DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `ref_kelompok_item_rad`
--

DROP TABLE IF EXISTS `ref_kelompok_item_rad`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `ref_kelompok_item_rad` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nama` varchar(255) DEFAULT NULL,
  `deskripsi` varchar(255) DEFAULT NULL,
  `status` enum('0','1') NOT NULL DEFAULT '1',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT '0000-00-00 00:00:00' ON UPDATE CURRENT_TIMESTAMP,
  `deleted_at` datetime NOT NULL,
  `id_user` int(11) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `ref_kelurahan`
--

DROP TABLE IF EXISTS `ref_kelurahan`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `ref_kelurahan` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `kode_kelurahan` varchar(50) COLLATE utf8_unicode_ci DEFAULT NULL,
  `id_kecamatan` char(7) COLLATE utf8_unicode_ci DEFAULT NULL,
  `nama` varchar(255) COLLATE utf8_unicode_ci DEFAULT NULL,
  `status` int(11) NOT NULL DEFAULT '1',
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL,
  `deleted_at` datetime NOT NULL,
  `id_user` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `id_user` (`id_user`) USING BTREE,
  KEY `villages_district_id_index` (`id_kecamatan`) USING BTREE
) ENGINE=InnoDB AUTO_INCREMENT=74951 DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `ref_komponen`
--

DROP TABLE IF EXISTS `ref_komponen`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `ref_komponen` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `kode` varchar(50) DEFAULT NULL,
  `nama` varchar(255) DEFAULT NULL,
  `deskripsi` varchar(255) DEFAULT NULL,
  `status` enum('0','1') NOT NULL DEFAULT '1',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `id_user` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=21 DEFAULT CHARSET=utf8mb4;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `ref_kriteria_discharge_planing`
--

DROP TABLE IF EXISTS `ref_kriteria_discharge_planing`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `ref_kriteria_discharge_planing` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nama` text NOT NULL,
  `status` enum('0','1') NOT NULL DEFAULT '1',
  `id_user` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL,
  `deleted_at` datetime NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `ref_lab`
--

DROP TABLE IF EXISTS `ref_lab`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `ref_lab` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_kategori_lab` int(11) DEFAULT NULL,
  `kode` varchar(255) DEFAULT NULL,
  `nama` varchar(255) DEFAULT NULL,
  `deskripsi` text,
  `status` int(11) DEFAULT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `id_user` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `ref_lantai`
--

DROP TABLE IF EXISTS `ref_lantai`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `ref_lantai` (
  `id` bigint(20) NOT NULL AUTO_INCREMENT,
  `id_gedung` bigint(20) DEFAULT NULL,
  `nama` varchar(100) DEFAULT NULL,
  `deskripsi` text,
  `status` enum('1','0') NOT NULL DEFAULT '1',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT '0000-00-00 00:00:00' ON UPDATE CURRENT_TIMESTAMP,
  `deleted_at` datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
  `id_user` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `id_gedung` (`id_gedung`) USING BTREE,
  KEY `id_user` (`id_user`) USING BTREE
) ENGINE=InnoDB AUTO_INCREMENT=15 DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `ref_nutrisi`
--

DROP TABLE IF EXISTS `ref_nutrisi`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `ref_nutrisi` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(50) DEFAULT NULL,
  `age` int(11) DEFAULT NULL,
  `gender` varchar(2) DEFAULT NULL,
  `min_value` float DEFAULT NULL,
  `status` enum('0','1') NOT NULL DEFAULT '1',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL,
  `deleted_at` datetime NOT NULL,
  `id_user` int(11) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=37 DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `ref_obat`
--

DROP TABLE IF EXISTS `ref_obat`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `ref_obat` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_kategori_obat` int(11) DEFAULT NULL,
  `kode` varchar(255) DEFAULT NULL,
  `nama` varchar(255) DEFAULT NULL,
  `deskripsi` text,
  `expired_date` date DEFAULT NULL,
  `id_satuan_obat` int(11) DEFAULT NULL,
  `harga_beli` int(11) DEFAULT NULL,
  `harga_jual` int(11) DEFAULT NULL,
  `stok` int(11) DEFAULT NULL,
  `tipe` enum('obat','bmhp','vaksin') DEFAULT NULL,
  `tipe_gen` enum('GENERIK','NON GENERIK') DEFAULT NULL,
  `tipe_for` enum('FORNAS','NON FORNAS') DEFAULT NULL,
  `status` enum('0','1') NOT NULL DEFAULT '1',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `id_user` int(11) DEFAULT NULL,
  `id_obat_jalur_masuk` int(11) DEFAULT NULL,
  `fungsi` varchar(255) DEFAULT NULL,
  `id_generik` int(11) DEFAULT NULL,
  `id_golongan` int(11) DEFAULT NULL,
  `kode_bpjs` varchar(50) DEFAULT NULL,
  `is_bpjs` tinyint(4) NOT NULL DEFAULT '-1',
  `kode_kfa` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2162 DEFAULT CHARSET=utf8mb4;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `ref_obat_bpjs`
--

DROP TABLE IF EXISTS `ref_obat_bpjs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `ref_obat_bpjs` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `kode_obat` varchar(50) DEFAULT NULL,
  `nama_obat` varchar(256) DEFAULT NULL,
  `prb` int(11) DEFAULT NULL,
  `kronis` int(11) DEFAULT NULL,
  `kemo` int(11) DEFAULT NULL,
  `harga` int(11) DEFAULT NULL,
  `restriksi` text,
  `generik` varchar(256) DEFAULT NULL,
  PRIMARY KEY (`id`) USING BTREE
) ENGINE=InnoDB AUTO_INCREMENT=472 DEFAULT CHARSET=utf8 ROW_FORMAT=DYNAMIC;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `ref_obat_golongan`
--

DROP TABLE IF EXISTS `ref_obat_golongan`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `ref_obat_golongan` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(100) DEFAULT NULL,
  `description` varchar(255) DEFAULT NULL,
  `status` smallint(6) DEFAULT '1',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `user_id` smallint(6) DEFAULT NULL,
  `flag` varchar(50) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `ref_obat_jalur_masuk`
--

DROP TABLE IF EXISTS `ref_obat_jalur_masuk`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `ref_obat_jalur_masuk` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `rute_obat` varchar(50) DEFAULT NULL,
  `obj_id` varchar(15) DEFAULT NULL,
  `status` smallint(6) NOT NULL DEFAULT '1',
  `create_time` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `update_time` datetime DEFAULT NULL,
  `delete_time` datetime DEFAULT NULL,
  `user_id` smallint(6) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=165 DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `ref_obat_ori`
--

DROP TABLE IF EXISTS `ref_obat_ori`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `ref_obat_ori` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_kategori_obat` int(11) DEFAULT NULL,
  `kode` varchar(255) DEFAULT NULL,
  `nama` varchar(255) DEFAULT NULL,
  `deskripsi` text,
  `expired_date` date DEFAULT NULL,
  `id_satuan_obat` int(11) DEFAULT NULL,
  `harga_beli` int(11) DEFAULT NULL,
  `harga_jual` int(11) DEFAULT NULL,
  `stok` int(11) DEFAULT NULL,
  `tipe` enum('obat','bmhp') DEFAULT NULL,
  `tipe_gen` enum('GENERIK','NON GENERIK') DEFAULT NULL,
  `tipe_for` enum('FORNAS','NON FORNAS') DEFAULT NULL,
  `status` enum('0','1') NOT NULL DEFAULT '1',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `id_user` int(11) DEFAULT NULL,
  `id_obat_jalur_masuk` int(11) DEFAULT NULL,
  `fungsi` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `ref_paket_obat`
--

DROP TABLE IF EXISTS `ref_paket_obat`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `ref_paket_obat` (
  `id` bigint(20) NOT NULL AUTO_INCREMENT,
  `nama` text,
  `harga` int(11) DEFAULT NULL,
  `jumlah` int(11) DEFAULT NULL,
  `deskripsi` varchar(45) DEFAULT NULL,
  `status` enum('0','1') DEFAULT '1',
  `created_at` double DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  `deleted_at` text,
  `id_user` text,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=134 DEFAULT CHARSET=utf8;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `ref_paket_tindakan`
--

DROP TABLE IF EXISTS `ref_paket_tindakan`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `ref_paket_tindakan` (
  `id` smallint(6) NOT NULL AUTO_INCREMENT,
  `nama` varchar(255) DEFAULT NULL,
  `status` enum('1','0') NOT NULL DEFAULT '1',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `id_user` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=30 DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `ref_pasien`
--

DROP TABLE IF EXISTS `ref_pasien`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `ref_pasien` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_mpi` int(11) DEFAULT NULL,
  `id_penanggung_jawab` int(11) DEFAULT NULL,
  `id_jenis_asuransi` int(11) DEFAULT NULL,
  `no_bpjs` varchar(50) DEFAULT NULL,
  `no_rm` varchar(50) DEFAULT NULL,
  `alergi` enum('tidak','ada','unknow') DEFAULT 'tidak',
  `ket_alergi` text,
  `status` enum('1','0') NOT NULL DEFAULT '1',
  `log_id_mpi` int(11) DEFAULT NULL,
  `type` enum('pasien_rs','pasien_luar') DEFAULT 'pasien_rs',
  `flag_print` enum('0','1') DEFAULT '0',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `id_user` int(11) DEFAULT NULL,
  `fhir_resource_id` varchar(30) DEFAULT NULL,
  `fast_track` enum('tidak','ya') DEFAULT 'tidak',
  `ket_fast_track` text,
  PRIMARY KEY (`id`),
  KEY `id_mpi` (`id_mpi`) USING BTREE,
  KEY `id_user` (`id_user`) USING BTREE,
  KEY `log_id_mpi` (`log_id_mpi`),
  KEY `id_penanggung_jawab` (`id_penanggung_jawab`),
  CONSTRAINT `ref_pasien_ibfk_1` FOREIGN KEY (`id_mpi`) REFERENCES `master_person_index` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=30125 DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `ref_pasien_dokumen`
--

DROP TABLE IF EXISTS `ref_pasien_dokumen`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `ref_pasien_dokumen` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `judul` varchar(50) NOT NULL,
  `nama_file` varchar(50) NOT NULL,
  `deskripsi` varchar(255) NOT NULL,
  `url` varchar(255) NOT NULL,
  `id_pasien` int(11) NOT NULL,
  `status` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `id_user` int(11) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `ref_pegawai`
--

DROP TABLE IF EXISTS `ref_pegawai`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `ref_pegawai` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_mpi` int(11) DEFAULT NULL,
  `nip` varchar(30) CHARACTER SET koi8r DEFAULT NULL,
  `id_jabatan` int(11) DEFAULT NULL,
  `status` enum('0','1') NOT NULL DEFAULT '1',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `id_user` int(11) DEFAULT NULL,
  `ttd` text,
  PRIMARY KEY (`id`),
  KEY `id_jabatan` (`id_jabatan`) USING BTREE,
  KEY `id_mpi` (`id_mpi`) USING BTREE,
  KEY `id_user` (`id_user`) USING BTREE,
  CONSTRAINT `ref_pegawai_ibfk_1` FOREIGN KEY (`id_mpi`) REFERENCES `master_person_index` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `ref_pegawai_ibfk_2` FOREIGN KEY (`id_jabatan`) REFERENCES `ref_jabatan` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=265 DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `ref_pekerjaan`
--

DROP TABLE IF EXISTS `ref_pekerjaan`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `ref_pekerjaan` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `pekerjaan` varchar(50) NOT NULL,
  `status` enum('0','1') NOT NULL DEFAULT '1',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL,
  `deleted_at` datetime NOT NULL,
  `id_user` int(11) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=24 DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `ref_penanganan_lanjutan`
--

DROP TABLE IF EXISTS `ref_penanganan_lanjutan`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `ref_penanganan_lanjutan` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nama` varchar(250) NOT NULL,
  `status` int(11) NOT NULL DEFAULT '1',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL,
  `deleted_at` datetime NOT NULL,
  `id_user` int(11) NOT NULL,
  `kode_inacbg` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `ref_pendidikan`
--

DROP TABLE IF EXISTS `ref_pendidikan`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `ref_pendidikan` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `pendidikan` varchar(50) NOT NULL,
  `status` enum('0','1') NOT NULL DEFAULT '1',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL,
  `deleted_at` datetime NOT NULL,
  `id_user` int(11) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=14 DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `ref_poliklinik`
--

DROP TABLE IF EXISTS `ref_poliklinik`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `ref_poliklinik` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `kode` varchar(11) DEFAULT NULL,
  `parent_id` varchar(11) DEFAULT NULL,
  `id_gudang` int(11) DEFAULT NULL,
  `nama` varchar(50) NOT NULL,
  `jenis` enum('rawat-jalan','rawat-inap','igd','layanan-penunjang','farmasi','billing','operasi','icu','ponek') DEFAULT 'rawat-jalan',
  `deskripsi` varchar(100) DEFAULT NULL,
  `tampil` enum('0','1') NOT NULL DEFAULT '1',
  `status_gudang` enum('0','1') DEFAULT '0',
  `status` enum('0','1') NOT NULL DEFAULT '1',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `id_user` int(11) DEFAULT NULL,
  `kode_bpjs` varchar(255) DEFAULT NULL,
  `fhir_resource_id` varchar(255) DEFAULT NULL,
  `kuota` int(11) DEFAULT '0',
  `kuota_jkn` int(11) DEFAULT '0',
  `ihs_id_location` varchar(255) DEFAULT NULL,
  `ihs_id_organization` varchar(255) DEFAULT NULL,
  `tampil_online` int(11) DEFAULT '0',
  `tampil_antrian` int(11) DEFAULT '0',
  `kode_antrian` varchar(1) DEFAULT NULL,
  `suara_antrian` text,
  PRIMARY KEY (`id`),
  KEY `id_user` (`id_user`) USING BTREE
) ENGINE=InnoDB AUTO_INCREMENT=154 DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `ref_procedure`
--

DROP TABLE IF EXISTS `ref_procedure`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `ref_procedure` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `code` varchar(8) NOT NULL,
  `code_root` varchar(11) DEFAULT NULL,
  `name_idn` text,
  `long_desc` text,
  `short_desc` varchar(255) DEFAULT NULL,
  `status` enum('0','1') NOT NULL DEFAULT '1',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `id_user` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `code_icd9` (`code`) USING BTREE,
  KEY `id_user` (`id`) USING BTREE
) ENGINE=InnoDB AUTO_INCREMENT=3879 DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `ref_provinsi`
--

DROP TABLE IF EXISTS `ref_provinsi`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `ref_provinsi` (
  `id` char(2) COLLATE utf8_unicode_ci NOT NULL,
  `nama` varchar(255) COLLATE utf8_unicode_ci NOT NULL,
  `kode_provinsi` varchar(50) COLLATE utf8_unicode_ci NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL,
  `deleted_at` datetime NOT NULL,
  `status` int(11) NOT NULL DEFAULT '1',
  `id_user` int(11) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `ref_puskesmas`
--

DROP TABLE IF EXISTS `ref_puskesmas`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `ref_puskesmas` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `KD_PUSK` varchar(15) DEFAULT NULL,
  `NAMA_PUSKES` varchar(50) DEFAULT NULL,
  `KODE_DESA` varchar(10) DEFAULT NULL,
  `KODE_KEC` varchar(10) DEFAULT NULL,
  `KODE_KAB` varchar(4) DEFAULT NULL,
  `KODE_PROP` varchar(4) DEFAULT NULL,
  `ALAMAT_PUSKESMAS` varchar(100) DEFAULT NULL,
  `ex` varchar(25) DEFAULT NULL,
  `ye` varchar(25) DEFAULT NULL,
  `JENIS_PUSK` varchar(20) DEFAULT NULL,
  `telp` varchar(20) DEFAULT NULL,
  `nama_desa` varchar(20) DEFAULT NULL,
  `no_fax` varchar(20) DEFAULT NULL,
  `poned` varchar(5) DEFAULT NULL,
  `dtpk` varchar(5) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `create_time` datetime DEFAULT NULL,
  `create_by` int(11) DEFAULT NULL,
  `status_update` int(11) DEFAULT '0',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `ref_radiologi`
--

DROP TABLE IF EXISTS `ref_radiologi`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `ref_radiologi` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_kategori_radiologi` int(11) DEFAULT NULL,
  `kode` varchar(255) DEFAULT NULL,
  `nama` varchar(255) DEFAULT NULL,
  `deskripsi` text,
  `status` int(11) DEFAULT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `id_user` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `id_kategori_radiologi` (`id_kategori_radiologi`) USING BTREE,
  CONSTRAINT `ref_radiologi_ibfk_1` FOREIGN KEY (`id_kategori_radiologi`) REFERENCES `ref_kategori_radiologi` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=63 DEFAULT CHARSET=utf8mb4;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `ref_rencana_intervensi`
--

DROP TABLE IF EXISTS `ref_rencana_intervensi`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `ref_rencana_intervensi` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nama` text NOT NULL,
  `keterangan` text,
  `status` enum('0','1') NOT NULL DEFAULT '1',
  `id_user` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL,
  `deleted_at` datetime NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `ref_rencana_tujuan`
--

DROP TABLE IF EXISTS `ref_rencana_tujuan`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `ref_rencana_tujuan` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nama` text NOT NULL,
  `keterangan` text,
  `status` enum('0','1') NOT NULL DEFAULT '1',
  `id_user` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL,
  `deleted_at` datetime NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `ref_report_group`
--

DROP TABLE IF EXISTS `ref_report_group`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `ref_report_group` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nama` varchar(255) DEFAULT NULL,
  `deskripsi` varchar(255) DEFAULT NULL,
  `tipe` varchar(255) DEFAULT NULL,
  `status` enum('0','1') NOT NULL DEFAULT '1',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `id_user` int(11) DEFAULT NULL,
  `type` varchar(30) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=15 DEFAULT CHARSET=utf8mb4;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `ref_ruang`
--

DROP TABLE IF EXISTS `ref_ruang`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `ref_ruang` (
  `id_ruang` int(11) NOT NULL AUTO_INCREMENT,
  `id_bangsal` bigint(20) NOT NULL,
  `id_kamar` bigint(20) NOT NULL,
  `id_kelas` int(11) NOT NULL,
  `nama` varchar(255) NOT NULL,
  `updated_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `deleted_at` datetime DEFAULT NULL,
  `status` smallint(6) NOT NULL DEFAULT '1',
  `id_user` smallint(6) NOT NULL,
  PRIMARY KEY (`id_ruang`)
) ENGINE=InnoDB AUTO_INCREMENT=28 DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `ref_ruang_dental`
--

DROP TABLE IF EXISTS `ref_ruang_dental`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `ref_ruang_dental` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nama` varchar(20) NOT NULL,
  `status` enum('0','1') NOT NULL DEFAULT '1',
  `id_user` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL,
  `deleted_at` datetime NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `ref_rumah_sakit`
--

DROP TABLE IF EXISTS `ref_rumah_sakit`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `ref_rumah_sakit` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `kode_rs` varchar(50) DEFAULT NULL,
  `nama_rs` varchar(255) DEFAULT NULL,
  `alamat` varchar(255) DEFAULT NULL,
  `x` varchar(255) DEFAULT NULL,
  `y` varchar(255) DEFAULT NULL,
  `jenis_rs` varchar(255) DEFAULT NULL,
  `id_provinsi` int(11) DEFAULT NULL,
  `nama_kab` varchar(255) DEFAULT NULL,
  `kelas_rs` varchar(255) DEFAULT NULL,
  `kepemilikan` varchar(255) DEFAULT NULL,
  `tt` varchar(255) DEFAULT NULL,
  `telepon` varchar(20) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `id_user` int(11) DEFAULT NULL,
  `status` int(11) NOT NULL DEFAULT '1',
  `id_kabupaten` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2875 DEFAULT CHARSET=utf8;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `ref_satuan_obat`
--

DROP TABLE IF EXISTS `ref_satuan_obat`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `ref_satuan_obat` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nama` varchar(255) DEFAULT NULL,
  `deskripsi` text,
  `status` enum('0','1') DEFAULT '1',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `id_user` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=79 DEFAULT CHARSET=utf8mb4;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `ref_screening`
--

DROP TABLE IF EXISTS `ref_screening`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `ref_screening` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `question` text,
  `option` text,
  `description` varchar(50) DEFAULT NULL,
  `status` enum('0','1') NOT NULL DEFAULT '1',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `id_user` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=14 DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `ref_signa`
--

DROP TABLE IF EXISTS `ref_signa`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `ref_signa` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nama` text,
  `status` int(11) DEFAULT '1',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` text,
  `deleted_at` datetime DEFAULT NULL,
  `id_user` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=82 DEFAULT CHARSET=utf8;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `ref_spesialisasi`
--

DROP TABLE IF EXISTS `ref_spesialisasi`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `ref_spesialisasi` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `kode` varchar(20) DEFAULT NULL,
  `parent_id` varchar(20) DEFAULT NULL,
  `nama_spesialisasi` varchar(50) DEFAULT NULL,
  `title` varchar(20) DEFAULT NULL,
  `status` enum('0','1') NOT NULL DEFAULT '1',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT '0000-00-00 00:00:00' ON UPDATE CURRENT_TIMESTAMP,
  `deleted_at` datetime NOT NULL,
  `id_user` int(11) NOT NULL,
  `kode_bpjs` varchar(10) DEFAULT NULL,
  `kode_poli_bpjs` varchar(10) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `id_user` (`id_user`) USING BTREE
) ENGINE=InnoDB AUTO_INCREMENT=124 DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `ref_status_gigi`
--

DROP TABLE IF EXISTS `ref_status_gigi`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `ref_status_gigi` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nama` varchar(100) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=17 DEFAULT CHARSET=utf8mb4;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `ref_supplier`
--

DROP TABLE IF EXISTS `ref_supplier`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `ref_supplier` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nama` varchar(50) DEFAULT NULL,
  `telp` varchar(15) DEFAULT NULL,
  `alamat` varchar(255) DEFAULT NULL,
  `status` smallint(6) NOT NULL DEFAULT '1',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `id_user` smallint(6) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2955 DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `ref_tarif_lab`
--

DROP TABLE IF EXISTS `ref_tarif_lab`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `ref_tarif_lab` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_jenis_tarif` int(11) NOT NULL,
  `id_lab` int(11) NOT NULL,
  `harga` int(11) NOT NULL,
  `satuan` varchar(255) DEFAULT NULL,
  `status` int(11) NOT NULL DEFAULT '1',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL,
  `deleted_at` datetime NOT NULL,
  `id_user` int(11) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `ref_tarif_rad`
--

DROP TABLE IF EXISTS `ref_tarif_rad`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `ref_tarif_rad` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_jenis_tarif` int(11) NOT NULL,
  `id_radiologi` int(11) NOT NULL,
  `harga` int(11) NOT NULL,
  `satuan` varchar(255) DEFAULT NULL,
  `status` int(11) NOT NULL DEFAULT '1',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL,
  `deleted_at` datetime NOT NULL,
  `id_user` int(11) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `id` (`id_jenis_tarif`) USING BTREE,
  KEY `id_tindakan` (`id_radiologi`) USING BTREE,
  CONSTRAINT `ref_tarif_rad_ibfk_1` FOREIGN KEY (`id_jenis_tarif`) REFERENCES `ref_jenis_tarif` (`id`),
  CONSTRAINT `ref_tarif_rad_ibfk_2` FOREIGN KEY (`id_radiologi`) REFERENCES `ref_radiologi` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=376 DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `ref_tarif_tindakan`
--

DROP TABLE IF EXISTS `ref_tarif_tindakan`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `ref_tarif_tindakan` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_jenis_tarif` int(11) DEFAULT NULL,
  `id_kategori` int(11) DEFAULT NULL,
  `nama` varchar(255) DEFAULT NULL,
  `kode` varchar(255) DEFAULT NULL,
  `harga` int(11) DEFAULT NULL,
  `satuan` varchar(255) DEFAULT NULL,
  `status` enum('0','1','2') NOT NULL DEFAULT '1',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL,
  `deleted_at` datetime NOT NULL,
  `id_user` int(11) DEFAULT NULL,
  `icd9_code` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `id` (`id_jenis_tarif`) USING BTREE,
  KEY `id_tindakan` (`id_kategori`) USING BTREE
) ENGINE=InnoDB AUTO_INCREMENT=568 DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `ref_tatalaksana`
--

DROP TABLE IF EXISTS `ref_tatalaksana`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `ref_tatalaksana` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `tindakan` varchar(255) DEFAULT NULL,
  `kode` varchar(5) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `status` int(11) DEFAULT '1',
  `id_user` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `ref_tb_wilayah`
--

DROP TABLE IF EXISTS `ref_tb_wilayah`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `ref_tb_wilayah` (
  `kelurahan_kecamatan` varchar(511) CHARACTER SET utf8 COLLATE utf8_unicode_ci DEFAULT NULL,
  `kelurahan` varchar(255) CHARACTER SET utf8 COLLATE utf8_unicode_ci DEFAULT NULL,
  `kecamatan` varchar(255) CHARACTER SET utf8 COLLATE utf8_unicode_ci NOT NULL,
  `kabupaten` varchar(255) CHARACTER SET utf8 COLLATE utf8_unicode_ci NOT NULL,
  `provinsi` varchar(255) CHARACTER SET utf8 COLLATE utf8_unicode_ci NOT NULL,
  `id_kelurahan` int(11) NOT NULL DEFAULT '0',
  `id_kecamatan` char(7) CHARACTER SET utf8 COLLATE utf8_unicode_ci NOT NULL,
  `id_kabupaten` char(4) CHARACTER SET utf8 COLLATE utf8_unicode_ci NOT NULL,
  `id_provinsi` char(2) CHARACTER SET utf8 COLLATE utf8_unicode_ci NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `ref_tipe_rad`
--

DROP TABLE IF EXISTS `ref_tipe_rad`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `ref_tipe_rad` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nama` varchar(255) DEFAULT NULL,
  `deskripsi` varchar(255) DEFAULT NULL,
  `status` int(11) NOT NULL DEFAULT '1',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT '0000-00-00 00:00:00' ON UPDATE CURRENT_TIMESTAMP,
  `deleted_at` datetime NOT NULL,
  `id_user` int(11) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `ref_triase`
--

DROP TABLE IF EXISTS `ref_triase`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `ref_triase` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_kategori_pemeriksaan` int(11) DEFAULT NULL,
  `kode` varchar(255) DEFAULT NULL,
  `nama` varchar(255) DEFAULT NULL,
  `deskripsi` text,
  `status` int(11) DEFAULT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `id_user` int(11) DEFAULT NULL,
  `resume` enum('KATEGORI 1','KATEGORI 2','KATEGORI 3','KATEGORI 4','KATEGORI 5') NOT NULL,
  PRIMARY KEY (`id`) USING BTREE,
  KEY `id_kategori_pemeriksaan` (`id_kategori_pemeriksaan`)
) ENGINE=InnoDB AUTO_INCREMENT=99 DEFAULT CHARSET=utf8mb4;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `ref_triase_kategori_pemeriksaan`
--

DROP TABLE IF EXISTS `ref_triase_kategori_pemeriksaan`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `ref_triase_kategori_pemeriksaan` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nama` varchar(255) DEFAULT NULL,
  `deskripsi` text,
  `status` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `id_user` int(11) DEFAULT NULL,
  `kode` varchar(50) DEFAULT NULL,
  PRIMARY KEY (`id`) USING BTREE
) ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=utf8mb4;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `ref_vaksinasi`
--

DROP TABLE IF EXISTS `ref_vaksinasi`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `ref_vaksinasi` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nama` varchar(100) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Temporary table structure for view `ref_wilayah`
--

DROP TABLE IF EXISTS `ref_wilayah`;
/*!50001 DROP VIEW IF EXISTS `ref_wilayah`*/;
SET @saved_cs_client     = @@character_set_client;
SET character_set_client = utf8;
/*!50001 CREATE VIEW `ref_wilayah` AS SELECT 
 1 AS `kelurahan_kecamatan`,
 1 AS `kelurahan`,
 1 AS `kecamatan`,
 1 AS `kabupaten`,
 1 AS `provinsi`,
 1 AS `id_kelurahan`,
 1 AS `id_kecamatan`,
 1 AS `id_kabupaten`,
 1 AS `id_provinsi`*/;
SET character_set_client = @saved_cs_client;

--
-- Table structure for table `refppk`
--

DROP TABLE IF EXISTS `refppk`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `refppk` (
  `KDKC` varchar(4) DEFAULT '',
  `KDPPK` varchar(8) NOT NULL DEFAULT '',
  `KDPPKMENKES` varchar(8) DEFAULT NULL,
  `NMPPK` varchar(30) DEFAULT '',
  `JNSKAPPPK` varchar(1) DEFAULT '',
  `TYPEPPK` char(2) DEFAULT '',
  `KEPEMILIKANPPK` char(1) DEFAULT '',
  `JNSPPK` char(1) DEFAULT '',
  `NMJLNPPK` varchar(30) DEFAULT '',
  `RTPPK` varchar(3) DEFAULT '',
  `RWPPK` varchar(3) DEFAULT '',
  `KDPOSPPK` varchar(6) DEFAULT '',
  `KELPPK` varchar(30) DEFAULT '',
  `KECPPK` varchar(30) DEFAULT '',
  `NMDATI2PPK` varchar(30) DEFAULT '',
  `NMPROPPPK` varchar(30) DEFAULT '',
  `TELPPPK` varchar(11) DEFAULT '',
  `FAXPPK` varchar(11) DEFAULT '',
  `TGLPKSPPK` datetime DEFAULT NULL,
  `TGLHBSPKSPPK` datetime DEFAULT NULL,
  `BEDPPK` decimal(4,0) DEFAULT NULL,
  `KODPPK` varchar(8) DEFAULT '',
  `Dati2PPK` char(4) DEFAULT '',
  `KdKlsTarif` char(3) DEFAULT '',
  `Flag` bit(1) DEFAULT b'0',
  PRIMARY KEY (`KDPPK`),
  KEY `REFPPK_JNSKAP_FK` (`JNSKAPPPK`) USING BTREE,
  KEY `REFPPK_JNSPPK_FK` (`JNSPPK`) USING BTREE,
  KEY `REFPPK_KEPEMILIKANPPK_FK` (`KEPEMILIKANPPK`) USING BTREE,
  KEY `REFPPK_TYPEPPK_FK` (`TYPEPPK`) USING BTREE
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `screening_bunuh_diri`
--

DROP TABLE IF EXISTS `screening_bunuh_diri`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `screening_bunuh_diri` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_visit` int(11) NOT NULL,
  `jawaban_1` enum('Ya','Tidak') NOT NULL,
  `jawaban_2` enum('Ya','Tidak') NOT NULL,
  `jawaban_3` enum('Ya','Tidak') NOT NULL,
  `jawaban_4` enum('Ya','Tidak') NOT NULL,
  `jawaban_5` enum('Ya','Tidak') NOT NULL,
  `total_score` int(11) DEFAULT '0',
  `alamat` varchar(100) DEFAULT NULL,
  `tanggal_surat` date DEFAULT NULL,
  `id_pegawai` int(11) DEFAULT NULL,
  `id_user` int(11) DEFAULT NULL,
  `status` enum('1','0') DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;


--
-- Table structure for table `sys_autodb`
--

DROP TABLE IF EXISTS `sys_autodb`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `sys_autodb` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `filename` varchar(512) NOT NULL,
  `exec_date` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `sys_kso`
--

DROP TABLE IF EXISTS `sys_kso`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `sys_kso` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `last_send_date` date NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `deleted_at` timestamp NULL DEFAULT NULL,
  `id_user` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `tbl_bpjs_klaim`
--

DROP TABLE IF EXISTS `tbl_bpjs_klaim`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `tbl_bpjs_klaim` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_visit` int(11) DEFAULT NULL,
  `penjamin` varchar(255) DEFAULT NULL,
  `tgl_masuk` date DEFAULT NULL,
  `tgl_keluar` date DEFAULT NULL,
  `dpjp` varchar(100) DEFAULT NULL,
  `poliklinik` varchar(100) DEFAULT NULL,
  `ruang_rawat` varchar(100) DEFAULT NULL,
  `kelas_rawat` varchar(100) DEFAULT NULL,
  `spesialistik` varchar(255) DEFAULT NULL,
  `cara_keluar` varchar(100) DEFAULT NULL,
  `kondisi_pulang` varchar(100) DEFAULT NULL,
  `icd1` varchar(255) DEFAULT NULL,
  `level_icd1` varchar(100) DEFAULT NULL,
  `icd2` varchar(255) DEFAULT NULL,
  `level_icd2` varchar(100) DEFAULT NULL,
  `proc1` varchar(255) DEFAULT NULL,
  `proc2` varchar(255) DEFAULT NULL,
  `tindak_lanjut` varchar(255) DEFAULT NULL,
  `ppk_rujukan` varchar(255) DEFAULT NULL,
  `kontrol_kembali` date DEFAULT NULL,
  `poliklinik_rujukan` varchar(100) DEFAULT NULL,
  `user` varchar(255) DEFAULT NULL,
  `status` int(11) DEFAULT '1',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL,
  `deleted_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `id_visit` (`id_visit`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `tbl_bpjs_prb`
--

DROP TABLE IF EXISTS `tbl_bpjs_prb`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `tbl_bpjs_prb` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_visit` int(11) DEFAULT NULL,
  `tgl_srb` date DEFAULT NULL,
  `no_srb` varchar(255) DEFAULT NULL,
  `program_prb` varchar(255) DEFAULT NULL,
  `email` varchar(255) DEFAULT NULL,
  `keterangan` text,
  `saran` text,
  `id_user` int(11) DEFAULT NULL,
  `obat1` varchar(255) DEFAULT NULL,
  `obat2` varchar(255) DEFAULT NULL,
  `obat3` varchar(255) DEFAULT NULL,
  `obat4` varchar(255) DEFAULT NULL,
  `obat5` varchar(255) DEFAULT NULL,
  `signa1` float DEFAULT NULL,
  `signa2` float DEFAULT NULL,
  `signa3` float DEFAULT NULL,
  `signa4` float DEFAULT NULL,
  `signa5` float DEFAULT NULL,
  `jml_obat1` float DEFAULT NULL,
  `jml_obat2` float DEFAULT NULL,
  `jml_obat3` float DEFAULT NULL,
  `jml_obat4` float DEFAULT NULL,
  `jml_obat5` float DEFAULT NULL,
  `dpjp` varchar(255) DEFAULT NULL,
  `status` int(11) DEFAULT '1',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL,
  `deleted_ata` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `id_visit` (`id_visit`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `tbl_bpjs_resep`
--

DROP TABLE IF EXISTS `tbl_bpjs_resep`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `tbl_bpjs_resep` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_visit` int(11) DEFAULT NULL,
  `no_resep` varchar(50) DEFAULT NULL,
  `jenis_obat` varchar(100) DEFAULT NULL,
  `iterasi` varchar(100) DEFAULT NULL,
  `no_apotik` varchar(255) DEFAULT NULL,
  `by_tag_resep` int(11) DEFAULT NULL,
  `by_ver_resep` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `id_user` int(11) DEFAULT NULL,
  `status` int(11) DEFAULT '1',
  PRIMARY KEY (`id`) USING BTREE,
  KEY `id_visit` (`id_visit`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1 ROW_FORMAT=DYNAMIC;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `tbl_bpjs_rujukan`
--

DROP TABLE IF EXISTS `tbl_bpjs_rujukan`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `tbl_bpjs_rujukan` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_visit` int(11) DEFAULT NULL,
  `tgl_rujukan` date DEFAULT NULL,
  `ppk_rujukan` text,
  `jenis_pelayanan` smallint(6) NOT NULL,
  `catatan` varchar(255) NOT NULL,
  `no_rujukan` varchar(255) DEFAULT NULL,
  `tipe_rujukan` smallint(6) NOT NULL,
  `poliklinik_rujukan` varchar(255) NOT NULL,
  `user` varchar(255) NOT NULL,
  `status` smallint(6) NOT NULL DEFAULT '1',
  `create_time` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `update_time` datetime NOT NULL,
  `delete_time` datetime NOT NULL,
  `tgl_rencana_kunjungan` date DEFAULT NULL,
  `tipe_faskes` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `id_visit` (`id_visit`)
) ENGINE=InnoDB AUTO_INCREMENT=383 DEFAULT CHARSET=utf8mb4;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `tbl_bpjs_rujukan_khusus`
--

DROP TABLE IF EXISTS `tbl_bpjs_rujukan_khusus`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `tbl_bpjs_rujukan_khusus` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_tbl_bpjs_sep` int(11) DEFAULT NULL,
  `id_rujukan_bpjs` int(11) DEFAULT NULL,
  `icd` varchar(100) DEFAULT NULL,
  `kategori` enum('P','S') DEFAULT NULL,
  `procedure` varchar(100) DEFAULT NULL,
  `tgl_rujukan_awal` date DEFAULT NULL,
  `tgl_rujukan_berakhir` date DEFAULT NULL,
  `user` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `status` int(11) DEFAULT '1',
  PRIMARY KEY (`id`),
  KEY `id_tbl_bpjs_sep` (`id_tbl_bpjs_sep`),
  KEY `id_rujukan_bpjs` (`id_rujukan_bpjs`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `tbl_bpjs_sep`
--

DROP TABLE IF EXISTS `tbl_bpjs_sep`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `tbl_bpjs_sep` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_visit` int(11) NOT NULL,
  `layanan` int(11) NOT NULL,
  `kelas_rawat` int(11) NOT NULL,
  `level_ppk_asal_rujukan` int(11) DEFAULT NULL,
  `tgl_rujukan` date DEFAULT NULL,
  `no_rujukan` varchar(255) DEFAULT NULL,
  `kode_ppk_asal_rujukan` varchar(255) DEFAULT NULL,
  `note` varchar(255) DEFAULT NULL,
  `icd` varchar(255) DEFAULT NULL,
  `poliklinik_tujuan` varchar(255) NOT NULL,
  `poliklinik_tujuan_eksekutif` smallint(6) DEFAULT NULL,
  `cob` smallint(6) NOT NULL,
  `katarak` smallint(6) NOT NULL,
  `lakalantas` smallint(6) NOT NULL,
  `penjamin_lakalantas` smallint(6) DEFAULT NULL,
  `tgl_lakalantas` date DEFAULT NULL,
  `note_kll` varchar(255) DEFAULT NULL,
  `suplesi` smallint(6) NOT NULL,
  `no_suplesi` varchar(255) DEFAULT NULL,
  `prov_suplesi` varchar(10) DEFAULT NULL,
  `kab_suplesi` varchar(10) DEFAULT NULL,
  `kec_suplesi` varchar(10) DEFAULT NULL,
  `no_surat_kontrol` varchar(255) DEFAULT NULL,
  `dpjp` varchar(255) DEFAULT NULL,
  `user` varchar(255) DEFAULT NULL,
  `no_sep` varchar(255) DEFAULT NULL,
  `tgl_sep` date DEFAULT NULL,
  `status` smallint(6) NOT NULL DEFAULT '1',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `id_user` smallint(6) NOT NULL,
  `jenis_peserta` varchar(255) DEFAULT NULL,
  `jenis_layanan` varchar(255) DEFAULT NULL,
  `ppk_asal_rujukan` varchar(255) DEFAULT NULL,
  `no_telp` varchar(255) DEFAULT NULL,
  `penjamin` varchar(255) DEFAULT NULL,
  `nama_poliklinik_tujuan` varchar(255) DEFAULT NULL,
  `status_klaim` enum('belum','proses','final') NOT NULL DEFAULT 'belum',
  `status_delete_inacbg` int(11) DEFAULT '1',
  `tujuan_kunjungan` int(11) DEFAULT NULL,
  `flag_procedure` int(11) DEFAULT NULL,
  `kode_penunjang` int(11) DEFAULT NULL,
  `assesmen_pelayanan` int(11) DEFAULT NULL,
  `status_pulang` int(11) DEFAULT NULL,
  `no_surat_meninggal` varchar(255) DEFAULT NULL,
  `tanggal_meninggal` date DEFAULT NULL,
  `tanggal_pulang` date DEFAULT NULL,
  `no_pl_manual` varchar(255) DEFAULT NULL,
  `kelas_naik` varchar(255) DEFAULT NULL,
  `nolp` varchar(255) DEFAULT NULL,
  `pembiayaan` varchar(100) DEFAULT NULL,
  `penanggung_jawab` varchar(100) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `id_visit` (`id_visit`),
  KEY `dpjp` (`dpjp`),
  KEY `id_user` (`id_user`)
) ENGINE=InnoDB AUTO_INCREMENT=70977 DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `tbl_deposit`
--

DROP TABLE IF EXISTS `tbl_deposit`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `tbl_deposit` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_pasien` int(11) DEFAULT NULL,
  `nominal` int(11) DEFAULT NULL,
  `kredit` int(11) NOT NULL,
  `saldo` int(11) NOT NULL,
  `status_deposit` varchar(20) DEFAULT NULL,
  `keterangan` varchar(250) DEFAULT NULL,
  `status` enum('0','1') NOT NULL DEFAULT '1',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL,
  `deleted_at` datetime NOT NULL,
  `id_user` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `id_pasien` (`id_pasien`)
) ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=utf8;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `tbl_drug_margin`
--

DROP TABLE IF EXISTS `tbl_drug_margin`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `tbl_drug_margin` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(50) DEFAULT NULL,
  `description` varchar(255) DEFAULT NULL,
  `margin` decimal(10,2) DEFAULT NULL,
  `status` smallint(6) NOT NULL DEFAULT '1',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `id_user` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=19 DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `tbl_obat_prb`
--

DROP TABLE IF EXISTS `tbl_obat_prb`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `tbl_obat_prb` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_tbl_bpjs_prb` int(11) DEFAULT NULL,
  `obat` text,
  `signa1` float DEFAULT NULL,
  `signa2` float DEFAULT NULL,
  `jumlah` float DEFAULT NULL,
  `status` int(11) DEFAULT '1',
  `id_user` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`) USING BTREE,
  KEY `id_tbl_bpjs_prb` (`id_tbl_bpjs_prb`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `tbl_pertanyaan`
--

DROP TABLE IF EXISTS `tbl_pertanyaan`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `tbl_pertanyaan` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_form` int(11) DEFAULT NULL,
  `id_kategori_pertanyaan` int(11) DEFAULT NULL,
  `pertanyaan` text,
  `id_user` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `status` enum('0','1') DEFAULT '1',
  PRIMARY KEY (`id`),
  KEY `id_form` (`id_form`),
  KEY `id_kategori_pertanyaan` (`id_kategori_pertanyaan`),
  CONSTRAINT `ref_from` FOREIGN KEY (`id_form`) REFERENCES `ref_form` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `tbl_print_layout`
--

DROP TABLE IF EXISTS `tbl_print_layout`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `tbl_print_layout` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(50) DEFAULT NULL,
  `lebar` decimal(10,2) DEFAULT NULL,
  `status` enum('0','1') NOT NULL DEFAULT '1',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `id_user` int(11) DEFAULT NULL,
  `panjang` decimal(5,2) DEFAULT NULL,
  `top` decimal(5,2) DEFAULT NULL,
  `right` decimal(5,2) DEFAULT NULL,
  `bottom` decimal(5,2) DEFAULT NULL,
  `description` varchar(255) DEFAULT NULL,
  `left` decimal(5,2) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `tbl_profile`
--

DROP TABLE IF EXISTS `tbl_profile`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `tbl_profile` (
  `id` int(11) NOT NULL,
  `name` varchar(255) DEFAULT NULL,
  `web` varchar(255) DEFAULT NULL,
  `director` varchar(255) DEFAULT NULL,
  `lat` varchar(255) DEFAULT NULL,
  `lng` varchar(255) DEFAULT NULL,
  `type` varchar(255) DEFAULT NULL,
  `bpjs_secret_key` varchar(255) DEFAULT NULL,
  `bpjs_cons_id` varchar(255) DEFAULT NULL,
  `bpjs_base_url` varchar(255) DEFAULT NULL,
  `photo_path` varchar(255) DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  `address` varchar(255) NOT NULL,
  `phone` varchar(255) NOT NULL,
  `description` varchar(255) NOT NULL,
  `status` tinyint(4) NOT NULL,
  `id_user` smallint(6) NOT NULL,
  `bpjs_faskes_code` varchar(255) DEFAULT NULL,
  `warehouse_default_code` varchar(10) DEFAULT NULL,
  `warehouse_default_search_code` varchar(10) DEFAULT NULL,
  `doctor_schedule_status` smallint(6) DEFAULT NULL,
  `rekmed_separator` char(2) DEFAULT NULL,
  `rekmed_digit` tinyint(4) DEFAULT NULL,
  `video_antrian` varchar(255) DEFAULT NULL,
  `aplicares_base_url` varchar(255) DEFAULT NULL,
  `fleg` varchar(50) DEFAULT NULL,
  `kemenkes_faskes_code` varchar(10) DEFAULT NULL,
  `id_kelurahan` int(11) DEFAULT NULL,
  `email` varchar(255) DEFAULT NULL,
  `post_code` int(11) DEFAULT NULL,
  `photo_region` varchar(255) DEFAULT NULL,
  `key_inacbg` text,
  `url_inacbg` varchar(255) DEFAULT NULL,
  `id_provinsi` int(11) DEFAULT NULL,
  `id_kabupaten` int(11) DEFAULT NULL,
  `id_kecamatan` int(11) DEFAULT NULL,
  `bpjs_user_key` varchar(255) DEFAULT NULL,
  `bpjs_antrian_base_url` varchar(255) DEFAULT NULL,
  `bpjs_antrian_user_key` varchar(255) DEFAULT NULL,
  `ihs_client_id` varchar(255) DEFAULT NULL,
  `ihs_secret_id` varchar(255) DEFAULT NULL,
  `ihs_token` varchar(255) DEFAULT NULL,
  `ihs_base_url` varchar(255) DEFAULT NULL,
  `ihs_base_url_oauth` varchar(255) DEFAULT NULL,
  `ihs_id` varchar(255) DEFAULT NULL,
  `jenis_tarif_inacbg` varchar(255) DEFAULT NULL,
  `port_node_antrian` varchar(255) DEFAULT NULL,
  `kso_client_id` varchar(255) DEFAULT NULL,
  `kso_client_secret` varchar(255) DEFAULT NULL,
  `kso_base_url` varchar(255) DEFAULT NULL,
  `bpjs_finger_print` varchar(255) DEFAULT NULL,
  `cek_sip_dokter` varchar(10) DEFAULT NULL,
  `ihs_default_nama_dokter` varchar(255) DEFAULT NULL,
  `ihs_default_id_dokter` varchar(255) DEFAULT NULL,
  `bpjs_apotek_base_url` varchar(255) DEFAULT NULL,
  `bpjs_apotek_cons_id` varchar(255) DEFAULT NULL,
  `bpjs_apotek_user_key` varchar(255) DEFAULT NULL,
  `bpjs_apotek_secret_key` varchar(255) DEFAULT NULL,
  `bpjs_apotek_kode_ppk` varchar(255) DEFAULT NULL,
  `kso_status` varchar(30) DEFAULT 'Inactive',
  `bpjs_icare_base_url` varchar(255) DEFAULT NULL,
  `url_sirs` varchar(255) DEFAULT NULL,
  `id_sirs` varchar(50) DEFAULT NULL,
  `password_sirs` varchar(100) DEFAULT NULL,
  `url_sirs_ref_tt` varchar(255) DEFAULT NULL,
  `satset_base_url` varchar(255) DEFAULT NULL,
  `satset_token` text,
  `satset_status` varchar(30) DEFAULT 'Inactive',
  PRIMARY KEY (`id`),
  KEY `id_kelurahan` (`id_kelurahan`),
  KEY `id_provinsi` (`id_provinsi`),
  KEY `id_kabupaten` (`id_kabupaten`),
  KEY `id_kecamatan` (`id_kecamatan`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `tbl_profile_media`
--

DROP TABLE IF EXISTS `tbl_profile_media`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `tbl_profile_media` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(50) DEFAULT NULL,
  `description` varchar(255) DEFAULT NULL,
  `link` varchar(255) DEFAULT NULL,
  `type` smallint(6) NOT NULL,
  `status` smallint(6) NOT NULL DEFAULT '1',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `id_user` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `tbl_usia_kehamilan`
--

DROP TABLE IF EXISTS `tbl_usia_kehamilan`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `tbl_usia_kehamilan` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_visit` int(11) DEFAULT NULL,
  `tgl_input` datetime DEFAULT NULL,
  `hpht` datetime DEFAULT NULL,
  `usia_kehamilan` varchar(100) DEFAULT NULL,
  `usia_kehamilan_hari` varchar(100) DEFAULT NULL,
  `status` enum('0','1') DEFAULT '1',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `id_visit` (`id_visit`)
) ENGINE=InnoDB AUTO_INCREMENT=6787 DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `tindakan_group`
--

DROP TABLE IF EXISTS `tindakan_group`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `tindakan_group` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nama` varchar(255) NOT NULL,
  `deskripsi` varchar(255) NOT NULL,
  `status` enum('0','1') NOT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT '0000-00-00 00:00:00' ON UPDATE CURRENT_TIMESTAMP,
  `deleted_at` datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
  `user_id` int(11) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `tindakan_keperawatan`
--

DROP TABLE IF EXISTS `tindakan_keperawatan`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `tindakan_keperawatan` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_visit` int(11) NOT NULL,
  `date` date DEFAULT NULL,
  `time` time DEFAULT NULL,
  `id_pegawai` int(11) DEFAULT NULL,
  `td` varchar(50) DEFAULT NULL,
  `nadi` varchar(50) DEFAULT NULL,
  `suhu` varchar(50) DEFAULT NULL,
  `rr` varchar(50) DEFAULT NULL,
  `o2` varchar(50) DEFAULT NULL,
  `spo2` varchar(50) DEFAULT NULL,
  `skala_nyeri` varchar(50) DEFAULT NULL,
  `gcs` varchar(50) DEFAULT NULL,
  `avpu` varchar(50) DEFAULT NULL,
  `cairan_infus_tts` varchar(50) DEFAULT NULL,
  `injeksi` varchar(50) DEFAULT NULL,
  `ews_pews` varchar(50) DEFAULT NULL,
  `posisi_makan` varchar(50) DEFAULT NULL,
  `gula_darah` varchar(50) DEFAULT NULL,
  `produksi_urine` varchar(50) DEFAULT NULL,
  `refleks_cahaya` varchar(50) DEFAULT NULL,
  `pupil_kanan` varchar(50) DEFAULT NULL,
  `pupil_kiri` varchar(50) DEFAULT NULL,
  `keterangan` varchar(50) DEFAULT NULL,
  `intake_makanan` varchar(50) DEFAULT NULL,
  `intake_minuman` varchar(50) DEFAULT NULL,
  `intake_cairan_infus` varchar(50) DEFAULT NULL,
  `intake_transfusi` varchar(50) DEFAULT NULL,
  `intake_lainnya` varchar(50) DEFAULT NULL,
  `intake_jumlah` varchar(50) DEFAULT NULL,
  `output_produksi_urine` varchar(50) DEFAULT NULL,
  `output_bab` varchar(50) DEFAULT NULL,
  `output_iwl` varchar(50) DEFAULT NULL,
  `output_muntah` varchar(50) DEFAULT NULL,
  `output_lainnya` varchar(50) DEFAULT NULL,
  `output_jumlah` varchar(50) DEFAULT NULL,
  `balance_cairan` varchar(50) DEFAULT NULL,
  `id_user` int(11) DEFAULT NULL,
  `status` enum('1','0') DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `trx_admisi`
--

DROP TABLE IF EXISTS `trx_admisi`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `trx_admisi` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_pasien` int(11) NOT NULL,
  `id_rs_rujukan` int(11) DEFAULT NULL,
  `id_spesialisasi` int(11) DEFAULT NULL,
  `keterangan` text,
  `waktu_admisi` datetime DEFAULT NULL,
  `waktu_keluar` datetime DEFAULT NULL,
  `alasan_datang` varchar(50) DEFAULT NULL,
  `id_jenis_asuransi` int(11) DEFAULT NULL,
  `no_bpjs` varchar(30) DEFAULT NULL,
  `cara_masuk` enum('poliklinik','igd','rujukan','non_rujukan') DEFAULT NULL,
  `id_asal_rujukan` bigint(20) DEFAULT NULL,
  `asal_rujukan` varchar(255) DEFAULT NULL,
  `status` enum('0','1','2') NOT NULL DEFAULT '1',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  `deleted_at` datetime DEFAULT NULL,
  `id_user` int(11) DEFAULT NULL,
  `cara_datang` enum('sendiri','ambulans','diantar polisi','lainnya') DEFAULT NULL,
  `no_polisi` varchar(45) DEFAULT NULL,
  `waktu_kecelakaan` time DEFAULT NULL,
  `tempat_kecelakaan` varchar(45) DEFAULT NULL,
  `ket_cara_datang_lain` varchar(45) DEFAULT NULL,
  `tanggal_kecelakaan` date DEFAULT NULL,
  `kode_booking` varchar(50) DEFAULT NULL,
  `nama_keluarga_dekat` varchar(255) DEFAULT NULL,
  `hubungan_keluarga_dekat` varchar(255) DEFAULT NULL,
  `nohp_keluarga_dekat` varchar(255) DEFAULT NULL,
  `alamat_keluarga_dekat` varchar(255) DEFAULT NULL,
  `id_poliklinik_kontrol` int(11) DEFAULT NULL,
  `tanggal_kontrol` date DEFAULT NULL,
  `id_dokter_kontrol` int(11) DEFAULT NULL,
  `jam_masuk_igd` time DEFAULT NULL,
  `tanggal_masuk_igd` date DEFAULT NULL,
  `kelas_rawat` varchar(255) DEFAULT NULL,
  `alasan_aps` text,
  PRIMARY KEY (`id`),
  KEY `id_pasien` (`id_pasien`) USING BTREE,
  KEY `id_rs_rujukan` (`id_rs_rujukan`) USING BTREE,
  KEY `id_spesialisasi` (`id_spesialisasi`) USING BTREE,
  KEY `id_jenis_asuransi` (`id_jenis_asuransi`),
  KEY `id_asal_rujukan` (`id_asal_rujukan`),
  KEY `id_poliklinik_kontrol` (`id_poliklinik_kontrol`),
  KEY `id_dokter_kontrol` (`id_dokter_kontrol`)
) ENGINE=InnoDB AUTO_INCREMENT=146045 DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `trx_advice`
--

DROP TABLE IF EXISTS `trx_advice`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `trx_advice` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_visit` int(11) DEFAULT NULL,
  `deskripsi` varchar(255) DEFAULT NULL,
  `evaluasi` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `id_user` smallint(6) NOT NULL,
  `status` smallint(6) NOT NULL DEFAULT '1',
  PRIMARY KEY (`id`),
  KEY `id_visit` (`id_visit`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `trx_ambulance`
--

DROP TABLE IF EXISTS `trx_ambulance`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `trx_ambulance` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_visit` int(11) DEFAULT NULL,
  `jarak` float(12,0) DEFAULT NULL,
  `harga_satuan` float(12,0) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `id_user` int(11) NOT NULL,
  `status` int(11) NOT NULL DEFAULT '1',
  `jumlah` float(12,0) DEFAULT NULL,
  `pasien` varchar(255) DEFAULT NULL,
  `driver` varchar(255) DEFAULT NULL,
  `tujuan` varchar(255) DEFAULT NULL,
  `tanggal` date DEFAULT NULL,
  `type` enum('basedon','daily') DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `id_visit` (`id_visit`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `trx_analisa`
--

DROP TABLE IF EXISTS `trx_analisa`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `trx_analisa` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_visit` int(11) NOT NULL,
  `diagnosa_g` varchar(100) NOT NULL,
  `diagnosa_p` varchar(100) NOT NULL,
  `diagnosa_a` varchar(100) NOT NULL,
  `diagnosa_umur` varchar(100) NOT NULL,
  `hamil` varchar(100) NOT NULL,
  `impartu_kala_dengan` varchar(100) NOT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL,
  `deleted_at` datetime NOT NULL,
  `id_user` int(11) NOT NULL,
  `status` int(11) NOT NULL DEFAULT '1',
  `jenis_kala` enum('1','2','3','4') DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `id_visit` (`id_visit`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `trx_antrian`
--

DROP TABLE IF EXISTS `trx_antrian`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `trx_antrian` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_poliklinik` int(11) NOT NULL,
  `no_rm` varchar(20) DEFAULT NULL,
  `id_dokter` int(11) DEFAULT NULL,
  `no_antrian` varchar(10) NOT NULL,
  `tanggal` date NOT NULL,
  `id_admisi` int(11) NOT NULL,
  `id_visit` int(11) NOT NULL,
  `dilayani` enum('0','1') DEFAULT '0',
  `status_panggil` enum('0','1') DEFAULT '0',
  `status` enum('0','1','2') NOT NULL DEFAULT '0',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `id_user` int(11) NOT NULL,
  `is_jkn` int(11) DEFAULT '0',
  `kode_booking` varchar(20) DEFAULT NULL,
  `id_pasien` int(11) DEFAULT NULL,
  `jenis_asuransi` varchar(10) DEFAULT NULL,
  `jenis_antrian` varchar(20) DEFAULT NULL,
  `no_bpjs` varchar(15) DEFAULT NULL,
  `no_rujukan` varchar(50) DEFAULT NULL,
  `tipe_faskes` enum('faskes1','faskes2') DEFAULT NULL,
  `tipe_kunjungan` enum('Rujukan','Kontrol') DEFAULT NULL,
  `is_online` int(11) DEFAULT '0',
  `estimasi_tunggu` int(11) DEFAULT NULL,
  `no_antrian_pendaftaran` varchar(10) DEFAULT NULL,
  `status_pakai` int(11) DEFAULT '0',
  PRIMARY KEY (`id`),
  KEY `id_admisi` (`id_admisi`),
  KEY `id_visit` (`id_visit`),
  KEY `id_poliklinik` (`id_poliklinik`),
  KEY `id_dokter` (`id_dokter`) USING BTREE,
  KEY `id_pasien` (`id_pasien`) USING BTREE
) ENGINE=InnoDB AUTO_INCREMENT=90853 DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `trx_assesment_pra_operasi`
--

DROP TABLE IF EXISTS `trx_assesment_pra_operasi`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `trx_assesment_pra_operasi` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_visit` int(11) DEFAULT NULL,
  `id_user` int(11) DEFAULT NULL,
  `id_dokter` int(11) DEFAULT NULL,
  `id_bed` int(11) DEFAULT NULL,
  `status` int(11) DEFAULT '1',
  `assesment_pra_bedah` int(11) DEFAULT '0',
  `assesment_pra_anestesi` int(11) DEFAULT '0',
  `informed_consent_bedah` int(11) DEFAULT '0',
  `informed_consent_anestesi` int(11) DEFAULT '0',
  `ekg` int(11) DEFAULT '0',
  `foto_rontgen` int(11) DEFAULT '0',
  `hasil_lab` int(11) DEFAULT '0',
  `gelang_identitas` int(11) DEFAULT '0',
  `mandi_keramas` int(11) DEFAULT '0',
  `persiapan_kulit` int(11) DEFAULT '0',
  `oral_higiene` int(11) DEFAULT '0',
  `pewarna_kuku` int(11) DEFAULT '0',
  `pesona_kuku` int(11) DEFAULT '0',
  `aksessoris` int(11) DEFAULT '0',
  `lipstik` int(11) DEFAULT '0',
  `wsd` int(11) DEFAULT '0',
  `dc` int(11) DEFAULT '0',
  `drainage` int(11) DEFAULT '0',
  `latihan_batuk_efektif` int(11) DEFAULT '0',
  `latihan_nafas_dalam` int(11) DEFAULT '0',
  `puasa_jam_check` int(11) DEFAULT '0',
  `jam_puasa` time DEFAULT '00:00:00',
  `lavement` int(11) DEFAULT '0',
  `eye_shadow` int(11) DEFAULT '0',
  `fiksasi_leher` int(11) DEFAULT '0',
  `gigi_palsu` int(11) DEFAULT '0',
  `soft_lens` int(11) DEFAULT '0',
  `bidai` int(11) DEFAULT '0',
  `infus` int(11) DEFAULT '0',
  `ngt` int(11) DEFAULT '0',
  `latihan_aktifitas` int(11) DEFAULT '0',
  `diabetes_militus` int(11) DEFAULT '0',
  `tb_paru` int(11) DEFAULT '0',
  `hypertensi` int(11) DEFAULT '0',
  `hepatitis` int(11) DEFAULT '0',
  `hiv_aids` int(11) DEFAULT '0',
  `premedikasi` varchar(765) DEFAULT NULL,
  `jam_premadiksi` varchar(765) DEFAULT '0',
  `antibiotik_profilaksis` int(11) DEFAULT '0',
  `ket_antibiotik_profilaksis` text,
  `jam_antibiotik_profilaksis` time DEFAULT '00:00:00',
  `catatan_alergi` int(11) DEFAULT '0',
  `ket_catatan_alergi` text,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `jenis` char(21) DEFAULT NULL,
  `isSubmited` char(3) DEFAULT NULL,
  `id_perawat` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `id_visit` (`id_visit`),
  KEY `id_dokter` (`id_dokter`),
  KEY `id_bed` (`id_bed`),
  KEY `id_perawat` (`id_perawat`)
) ENGINE=InnoDB AUTO_INCREMENT=30 DEFAULT CHARSET=utf8;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `trx_asuhan_gizi`
--

DROP TABLE IF EXISTS `trx_asuhan_gizi`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `trx_asuhan_gizi` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `riwayat_penyakit` varchar(45) DEFAULT NULL,
  `pantangan` varchar(45) DEFAULT NULL,
  `nafsu_makan` varchar(45) DEFAULT NULL,
  `kemampuan_mengunyah` varchar(45) DEFAULT NULL,
  `kebiasaan_makan` varchar(45) DEFAULT NULL,
  `riwayat_gizi` varchar(45) DEFAULT NULL,
  `alergi` varchar(45) DEFAULT NULL,
  `menelan` varchar(45) DEFAULT NULL,
  `aktifitas_fisik` varchar(45) DEFAULT NULL,
  `asupan_makanan` varchar(45) DEFAULT NULL,
  `bb` float DEFAULT NULL,
  `tb` float DEFAULT NULL,
  `lla` float DEFAULT NULL,
  `tensi` varchar(50) DEFAULT NULL,
  `nadi` float DEFAULT NULL,
  `suhu` float DEFAULT NULL,
  `rr` float DEFAULT NULL,
  `bbi` float DEFAULT NULL,
  `imt` float DEFAULT NULL,
  `problem` text,
  `etiologi` text,
  `sign` text,
  `energi` text,
  `lemak` text,
  `protein` text,
  `kh` text,
  `bentuk_makanan` varchar(255) DEFAULT NULL,
  `jenis_diet` varchar(255) DEFAULT NULL,
  `id_ahli_gizi` int(11) DEFAULT NULL,
  `id_visit` int(11) DEFAULT NULL,
  `konseling_gizi` text,
  `waktu_input_data` datetime DEFAULT NULL,
  `id_user` int(11) DEFAULT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `status` int(11) DEFAULT '1',
  `evaluation` text,
  `pemeriksaan_biokimia` text,
  `catatan_jenis_diet` text,
  `status_cetak` enum('ya','tidak') CHARACTER SET latin1 DEFAULT 'tidak',
  PRIMARY KEY (`id`),
  KEY `id_visit` (`id_visit`),
  KEY `id_ahli_gizi` (`id_ahli_gizi`)
) ENGINE=InnoDB AUTO_INCREMENT=1008 DEFAULT CHARSET=utf8;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `trx_bed`
--

DROP TABLE IF EXISTS `trx_bed`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `trx_bed` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_visit` int(11) DEFAULT NULL,
  `id_bed` int(11) NOT NULL,
  `waktu_masuk_ranap` timestamp NULL DEFAULT '0000-00-00 00:00:00',
  `waktu_keluar_ranap` timestamp NULL DEFAULT '0000-00-00 00:00:00',
  `cek_ranap` enum('Proses','Ranap','Keluar','Administrasi') DEFAULT 'Proses',
  `status_pengkajian_pasien` tinyint(1) NOT NULL DEFAULT '0',
  `status_pengkajian_sosial_psikologis` tinyint(1) NOT NULL DEFAULT '0',
  `status_asesmen_tingkat_nyeri` tinyint(1) NOT NULL DEFAULT '0',
  `cara_tiba` varchar(100) NOT NULL,
  `macam_kasus_trauma` varchar(100) NOT NULL,
  `status` enum('0','1') NOT NULL DEFAULT '1',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT '0000-00-00 00:00:00',
  `deleted_at` timestamp NOT NULL DEFAULT '0000-00-00 00:00:00',
  `id_user` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `id_bed` (`id_bed`) USING BTREE,
  KEY `id_visit` (`id_visit`) USING BTREE
) ENGINE=InnoDB AUTO_INCREMENT=22266 DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `trx_billing`
--

DROP TABLE IF EXISTS `trx_billing`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `trx_billing` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_admisi` int(11) NOT NULL,
  `id_visit` int(11) DEFAULT NULL,
  `id_user` int(11) DEFAULT NULL,
  `no_invoice` varchar(255) DEFAULT NULL,
  `tgl_transaksi` date DEFAULT NULL,
  `cara_bayar` int(11) DEFAULT NULL,
  `catatan` text,
  `kembali` bigint(20) DEFAULT NULL,
  `bayar` bigint(20) DEFAULT NULL,
  `status_lunas` enum('belum bayar','kurang bayar','sudah bayar','menunggu bayar') NOT NULL DEFAULT 'belum bayar',
  `total_bayar` bigint(20) DEFAULT NULL,
  `status` enum('0','1') NOT NULL DEFAULT '1',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  `deleted_at` datetime DEFAULT NULL,
  `diskon` bigint(20) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `id_admisi` (`id_admisi`) USING BTREE,
  KEY `id_visit` (`id_visit`) USING BTREE
) ENGINE=InnoDB AUTO_INCREMENT=146740 DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `trx_billing_detail`
--

DROP TABLE IF EXISTS `trx_billing_detail`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `trx_billing_detail` (
  `id` bigint(20) NOT NULL AUTO_INCREMENT,
  `id_billing` int(11) DEFAULT NULL,
  `jenis` enum('TDK','LAB','RAD','OBT','ADM','INP','RCK','AMB') DEFAULT NULL,
  `ref_id` int(11) DEFAULT NULL COMMENT 'diisi dengan id ref_tindakan / ref_lab / ref_rad / ref_lab_gigi',
  `kode` varchar(255) DEFAULT NULL,
  `nama` varchar(255) DEFAULT NULL,
  `harga` float DEFAULT NULL,
  `jumlah_item` int(11) DEFAULT NULL,
  `total` float DEFAULT NULL,
  `status_lunas` enum('belum bayar','kurang bayar','sudah bayar') DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `deleted_at` datetime DEFAULT NULL,
  `status` smallint(6) NOT NULL DEFAULT '1',
  `id_user` smallint(6) DEFAULT NULL,
  `diskon` int(11) DEFAULT NULL,
  `sub_total` int(11) NOT NULL,
  `id_visit` int(11) DEFAULT NULL,
  `cara_bayar` varchar(45) DEFAULT NULL,
  `ref_id_trx_tindakan` int(11) DEFAULT NULL,
  `id_billing_detail_diskon` int(11) DEFAULT NULL,
  `harga_jaspel` bigint(20) DEFAULT NULL,
  `koas` varchar(255) DEFAULT NULL,
  `ref_id_trx_lab` int(11) DEFAULT NULL,
  `id_trx_resep` int(11) DEFAULT NULL,
  `kode_billing` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `id_billing` (`id_billing`) USING BTREE,
  KEY `id_visit` (`id_visit`) USING BTREE,
  KEY `ref_id` (`ref_id`),
  KEY `id_billing_detail_diskon` (`id_billing_detail_diskon`),
  KEY `ref_id_trx_lab` (`ref_id_trx_lab`),
  KEY `ref_id_trx_tindakan` (`ref_id_trx_tindakan`)
) ENGINE=InnoDB AUTO_INCREMENT=4533816 DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_general_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'STRICT_TRANS_TABLES,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50003 TRIGGER `INSERTJASPELTDK` BEFORE INSERT ON `trx_billing_detail` FOR EACH ROW BEGIN 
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

END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;

--
-- Table structure for table `trx_billing_detail_diskon`
--

DROP TABLE IF EXISTS `trx_billing_detail_diskon`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `trx_billing_detail_diskon` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_billing` int(11) DEFAULT NULL,
  `diskon_total` int(11) DEFAULT NULL,
  `harga_total` int(11) DEFAULT NULL,
  `total_bayar` int(11) DEFAULT NULL,
  `sisa_bayar` int(11) DEFAULT NULL,
  `catatan` text,
  `status` enum('0','1') DEFAULT '1',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `id_user` int(11) DEFAULT NULL,
  `checklist_ke` int(11) DEFAULT NULL,
  `cara_bayar` varchar(45) DEFAULT NULL,
  `tgl_transaksi` datetime DEFAULT NULL,
  `no_invoice` varchar(45) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `id_billing` (`id_billing`)
) ENGINE=InnoDB AUTO_INCREMENT=94595 DEFAULT CHARSET=utf8;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `trx_bpjs_rencana_kontrol`
--

DROP TABLE IF EXISTS `trx_bpjs_rencana_kontrol`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `trx_bpjs_rencana_kontrol` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_tbl_bpjs_sep` int(11) DEFAULT NULL,
  `noSEP` varchar(45) DEFAULT NULL,
  `noSuratKontrol` varchar(45) DEFAULT NULL,
  `noKartu` varchar(45) DEFAULT NULL,
  `tglRencanaKontrol` datetime DEFAULT NULL,
  `status` int(11) DEFAULT NULL,
  `id_user` int(11) DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `namaDokter` varchar(45) DEFAULT NULL,
  `jenis` enum('rencana_kontrol','spri') DEFAULT NULL,
  `kodeDokter` varchar(45) DEFAULT NULL,
  `namaPoliTujuan` varchar(45) DEFAULT NULL,
  `kodePoli` varchar(45) DEFAULT NULL,
  `namaPasien` varchar(255) DEFAULT NULL,
  `id_visit` int(11) DEFAULT NULL,
  `id_pasien` int(11) DEFAULT NULL,
  `namaDiagnosa` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `id_tbl_bpjs_sep` (`id_tbl_bpjs_sep`),
  KEY `id_visit` (`id_visit`),
  KEY `id_pasien` (`id_pasien`)
) ENGINE=InnoDB AUTO_INCREMENT=27985 DEFAULT CHARSET=utf8;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `trx_bukti_daftar`
--

DROP TABLE IF EXISTS `trx_bukti_daftar`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `trx_bukti_daftar` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_mpi` int(11) DEFAULT NULL,
  `nama` tinytext,
  `status` enum('0','1') DEFAULT '1',
  PRIMARY KEY (`id`),
  KEY `id_mpi` (`id_mpi`)
) ENGINE=InnoDB DEFAULT CHARSET=armscii8;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `trx_catatan_keperawatan`
--

DROP TABLE IF EXISTS `trx_catatan_keperawatan`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `trx_catatan_keperawatan` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_trx_bed` int(11) DEFAULT NULL,
  `waktu` datetime DEFAULT NULL,
  `tekanan_darah` varchar(25) DEFAULT NULL,
  `nadi` float DEFAULT NULL,
  `respirasi` float DEFAULT NULL,
  `spo2` float DEFAULT NULL,
  `cairan_infus_masuk` float DEFAULT NULL,
  `cairan_infus_keluar` float DEFAULT NULL,
  `ngt_masuk` float DEFAULT NULL,
  `ngt_keluar` float DEFAULT NULL,
  `urine` float DEFAULT NULL,
  `muntah` float DEFAULT NULL,
  `drain` float DEFAULT NULL,
  `catatan_keperawatan` text,
  `id_perawat` int(11) DEFAULT NULL,
  `id_user` int(11) DEFAULT NULL,
  `status` int(11) DEFAULT '1',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `id_trx_bed` (`id_trx_bed`),
  KEY `id_perawat` (`id_perawat`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `trx_checklist_keamanan_anestesi`
--

DROP TABLE IF EXISTS `trx_checklist_keamanan_anestesi`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `trx_checklist_keamanan_anestesi` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_visit` int(11) DEFAULT NULL,
  `id_pertanyaan` int(11) DEFAULT NULL,
  `jawaban` enum('0','1') DEFAULT NULL,
  `keterangan` text,
  `status` enum('0','1') DEFAULT '1',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `id_user` int(11) DEFAULT NULL,
  `isSubmited` enum('0','1') DEFAULT '0',
  `id_perawat_anestesi` int(11) DEFAULT NULL,
  `id_dokter` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `id_visit` (`id_visit`),
  KEY `id_pertanyaan` (`id_pertanyaan`),
  KEY `id_perawat_anestesi` (`id_perawat_anestesi`),
  KEY `id_dokter` (`id_dokter`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `trx_cppt`
--

DROP TABLE IF EXISTS `trx_cppt`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `trx_cppt` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_visit` int(11) DEFAULT NULL,
  `profesional_pemberi_asuhan` text,
  `pemeriksaan_subjektif` text,
  `pemeriksaan_objektif` text,
  `assesmen` text,
  `instruksi_ppa` text,
  `review_verifikasi_dpjp` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `status` int(11) DEFAULT '1',
  `id_user` int(11) DEFAULT NULL,
  `planing` text,
  `id_dokter` int(11) DEFAULT NULL,
  `create_time_stamp` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `pemeriksaan_subjektif_dokter` text,
  `pemeriksaan_objektif_dokter` text,
  `assesmen_dokter` text,
  `pemeriksaan_subjektif_perawat` text,
  `pemeriksaan_objektif_perawat` text,
  `assesmen_perawat` text,
  `perawatan_perawat` text,
  `planing_dokter` text,
  `id_trx_vital_sign` int(11) DEFAULT NULL,
  `id_pegawai` int(11) DEFAULT NULL,
  `id_trx_gizi` int(11) DEFAULT NULL,
  `id_trx_form_sbar` int(11) DEFAULT NULL,
  `id_trx_rekonsiliasi_obat` int(11) DEFAULT NULL,
  `id_trx_konsultasi_cppt` int(11) DEFAULT NULL,
  `status_cetak` enum('ya','tidak') DEFAULT 'tidak',
  `hand_over` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `id_visit` (`id_visit`) USING BTREE,
  KEY `review_verifikasi_dpjp` (`review_verifikasi_dpjp`) USING BTREE,
  KEY `id_dokter` (`id_dokter`) USING BTREE,
  KEY `id_perawat` (`id_pegawai`) USING BTREE,
  KEY `id_trx_vital_sign` (`id_trx_vital_sign`) USING BTREE,
  KEY `id_trx_gizi` (`id_trx_gizi`),
  KEY `id_trx_form_sbar` (`id_trx_form_sbar`),
  KEY `id_trx_rekonsiliasi_obat` (`id_trx_rekonsiliasi_obat`)
) ENGINE=InnoDB AUTO_INCREMENT=78324 DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `trx_detail_antrian_jkn`
--

DROP TABLE IF EXISTS `trx_detail_antrian_jkn`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `trx_detail_antrian_jkn` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_antrian` int(11) DEFAULT NULL,
  `nomor_kartu` varchar(100) DEFAULT NULL,
  `nik` varchar(100) DEFAULT NULL,
  `no_hp` varchar(100) DEFAULT NULL,
  `jenis_kunjungan` int(11) DEFAULT NULL,
  `nomor_referensi` varchar(100) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `id_antrian` (`id_antrian`)
) ENGINE=InnoDB AUTO_INCREMENT=28809 DEFAULT CHARSET=utf8;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `trx_diagnosa`
--

DROP TABLE IF EXISTS `trx_diagnosa`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `trx_diagnosa` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_visit` int(11) NOT NULL,
  `id_diagnosa` int(11) NOT NULL,
  `id_odontogram` int(11) DEFAULT NULL,
  `kasus` enum('Kasus Baru','Kasus Lama') NOT NULL,
  `group` enum('umum','gigi','ranap') NOT NULL,
  `kategori` enum('Primer','Sekunder') NOT NULL,
  `catatan` text NOT NULL,
  `status` int(11) NOT NULL DEFAULT '1',
  `keterangan` text,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL,
  `deleted_at` datetime NOT NULL,
  `id_user` int(11) DEFAULT NULL,
  `create_time_stamp` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `status_send_inacbg` int(11) DEFAULT NULL,
  `jenis_diagnosis` enum('awal','kerja','akhir') DEFAULT NULL,
  `kodefikasi` enum('icd_10','icd_9') DEFAULT 'icd_10',
  `ihs_id` varchar(255) DEFAULT NULL,
  `fhir_id` varchar(255) DEFAULT NULL,
  `status_cetak` enum('ya','tidak') NOT NULL DEFAULT 'tidak',
  PRIMARY KEY (`id`),
  KEY `id_visit` (`id_visit`) USING BTREE,
  KEY `id_diagnosa` (`id_diagnosa`) USING BTREE,
  KEY `id_odontogram` (`id_odontogram`)
) ENGINE=InnoDB AUTO_INCREMENT=100379 DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `trx_diagnosa_inacbg`
--

DROP TABLE IF EXISTS `trx_diagnosa_inacbg`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `trx_diagnosa_inacbg` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_tbl_bpjs_sep` int(11) DEFAULT NULL,
  `kode` varchar(10) DEFAULT NULL,
  `nama` varchar(255) DEFAULT NULL,
  `kategori` varchar(15) DEFAULT NULL,
  `tipe` enum('unu','ina') DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `status` int(11) DEFAULT '1',
  `id_user` int(11) DEFAULT NULL,
  `status_im` varchar(100) DEFAULT NULL,
  PRIMARY KEY (`id`) USING BTREE,
  KEY `id_tbl_bpjs_sep` (`id_tbl_bpjs_sep`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `trx_diagnosa_naratif`
--

DROP TABLE IF EXISTS `trx_diagnosa_naratif`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `trx_diagnosa_naratif` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_visit` int(11) NOT NULL,
  `id_odontogram` int(11) DEFAULT NULL,
  `diagnosa` text,
  `status` int(11) NOT NULL DEFAULT '1',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `id_user` int(11) DEFAULT NULL,
  `keterangan` text,
  `create_time_stamp` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `fhir_resource_id` varchar(30) DEFAULT NULL,
  `diagnosa_akhir` text,
  PRIMARY KEY (`id`),
  KEY `id_visit` (`id_visit`) USING BTREE,
  KEY `id_odontogram` (`id_odontogram`)
) ENGINE=InnoDB AUTO_INCREMENT=104200 DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `trx_diagnosa_surveilans`
--

DROP TABLE IF EXISTS `trx_diagnosa_surveilans`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `trx_diagnosa_surveilans` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_visit` int(11) NOT NULL,
  `id_diagnosa` int(11) NOT NULL,
  `kasus` enum('Kasus Baru','Kasus Lama') NOT NULL,
  `kategori` enum('Primer','Sekunder') NOT NULL,
  `catatan` text NOT NULL,
  `flag` enum('Masuk','Akhir') NOT NULL,
  `status` int(11) NOT NULL DEFAULT '1',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL,
  `deleted_at` datetime NOT NULL,
  `id_user` int(11) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `id_visit` (`id_visit`),
  KEY `id_diagnosa` (`id_diagnosa`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `trx_diet`
--

DROP TABLE IF EXISTS `trx_diet`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `trx_diet` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_visit` int(11) DEFAULT NULL,
  `id_jenis_diet` int(11) DEFAULT NULL,
  `deskripsi` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `id_user` smallint(6) NOT NULL,
  `status` smallint(6) NOT NULL DEFAULT '1',
  `id_ahli_gizi` int(11) DEFAULT NULL,
  `create_time_stamp` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `id_visit` (`id_visit`),
  KEY `id_jenis_diet` (`id_jenis_diet`),
  KEY `id_ahli_gizi` (`id_ahli_gizi`)
) ENGINE=InnoDB AUTO_INCREMENT=1349 DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `trx_edukasi`
--

DROP TABLE IF EXISTS `trx_edukasi`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `trx_edukasi` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_trx_bed` int(11) NOT NULL,
  `edukasi` text,
  `ket_edukasi_lain` text,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `status` int(11) NOT NULL DEFAULT '1',
  `id_user` int(11) NOT NULL,
  PRIMARY KEY (`id`) USING BTREE,
  KEY `id_trx_bed` (`id_trx_bed`) USING BTREE
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `trx_evaluasi`
--

DROP TABLE IF EXISTS `trx_evaluasi`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `trx_evaluasi` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_visit` int(11) DEFAULT NULL,
  `evaluasi` text,
  `id_user` int(11) DEFAULT NULL,
  `status` int(11) DEFAULT '1',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`) USING BTREE,
  KEY `id_visit` (`id_visit`)
) ENGINE=InnoDB AUTO_INCREMENT=34 DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `trx_faktor_pregnant`
--

DROP TABLE IF EXISTS `trx_faktor_pregnant`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `trx_faktor_pregnant` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `visit_id` int(11) DEFAULT NULL,
  `faktor_risiko_id` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `visit_id` (`visit_id`),
  KEY `faktor_risiko_id` (`faktor_risiko_id`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `trx_form_item_value`
--

DROP TABLE IF EXISTS `trx_form_item_value`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `trx_form_item_value` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_map_form` int(11) NOT NULL,
  `value` int(11) NOT NULL,
  `status` int(11) DEFAULT '1',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `id_user` int(11) DEFAULT NULL,
  `id_visit` int(11) NOT NULL,
  `name` text,
  PRIMARY KEY (`id`),
  KEY `id_map_form` (`id_map_form`),
  KEY `id_visit` (`id_visit`)
) ENGINE=InnoDB AUTO_INCREMENT=59 DEFAULT CHARSET=utf8mb4;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `trx_form_review`
--

DROP TABLE IF EXISTS `trx_form_review`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `trx_form_review` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_visit` int(11) NOT NULL,
  `id_form` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL,
  `deleted_at` datetime NOT NULL,
  `status` int(11) NOT NULL DEFAULT '1',
  `id_user` int(11) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `id_visit` (`id_visit`),
  KEY `id_form` (`id_form`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `trx_form_sbar`
--

DROP TABLE IF EXISTS `trx_form_sbar`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `trx_form_sbar` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_visit` int(11) DEFAULT NULL,
  `situation` text,
  `background` text,
  `asessment` text,
  `recommendation` text,
  `instruksi_ppa` text,
  `tanggal_penerima_pesan` date DEFAULT NULL,
  `jam_penerima_pesan` time DEFAULT NULL,
  `id_penerima_pesan` int(11) DEFAULT NULL,
  `tanggal_pemberi_pesan` date DEFAULT NULL,
  `jam_pemberi_pesan` time DEFAULT NULL,
  `id_pemberi_pesan` int(11) DEFAULT NULL,
  `id_user` int(11) DEFAULT NULL,
  `status` enum('1','0') DEFAULT '1',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`) USING BTREE,
  KEY `id_visit` (`id_visit`),
  KEY `id_penerima_pesan` (`id_penerima_pesan`),
  KEY `id_pemberi_pesan` (`id_pemberi_pesan`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1 ROW_FORMAT=DYNAMIC;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `trx_hambatan_belajar`
--

DROP TABLE IF EXISTS `trx_hambatan_belajar`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `trx_hambatan_belajar` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_ref` int(11) NOT NULL,
  `id_visit` int(11) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL,
  `deleted_at` datetime NOT NULL,
  `status` int(11) NOT NULL DEFAULT '1',
  `id_user` int(11) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `id_ref` (`id_ref`),
  KEY `id_visit` (`id_visit`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `trx_histori_perkawinan`
--

DROP TABLE IF EXISTS `trx_histori_perkawinan`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `trx_histori_perkawinan` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_visit` int(11) NOT NULL,
  `umur_perkawinan` datetime NOT NULL,
  `suami_i` varchar(50) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL,
  `deleted_at` datetime NOT NULL,
  `id_user` int(11) NOT NULL,
  `status` int(11) NOT NULL DEFAULT '1',
  PRIMARY KEY (`id`),
  KEY `id_visit` (`id_visit`)
) ENGINE=InnoDB AUTO_INCREMENT=5080 DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `trx_histori_persalinan`
--

DROP TABLE IF EXISTS `trx_histori_persalinan`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `trx_histori_persalinan` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_visit` int(11) NOT NULL,
  `id_pegawai` int(11) NOT NULL,
  `waktu_partus` datetime NOT NULL,
  `tempat_partus` varchar(100) NOT NULL,
  `umur_hamil` int(11) DEFAULT NULL,
  `satuan_umur_hamil` enum('hari','bulan') DEFAULT 'hari',
  `jns_persalinan` varchar(100) DEFAULT NULL,
  `penolong_persalinan` varchar(100) DEFAULT NULL,
  `penyulit` varchar(100) DEFAULT NULL,
  `anak_kel` varchar(100) DEFAULT NULL,
  `keadaan_anak` varchar(100) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL,
  `deleted_at` datetime NOT NULL,
  `id_user` int(11) NOT NULL,
  `status` int(11) NOT NULL DEFAULT '1',
  PRIMARY KEY (`id`),
  KEY `id_visit` (`id_visit`),
  KEY `id_pegawai` (`id_pegawai`)
) ENGINE=InnoDB AUTO_INCREMENT=6467 DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `trx_ibu_hamil_baru`
--

DROP TABLE IF EXISTS `trx_ibu_hamil_baru`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `trx_ibu_hamil_baru` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_visit` int(11) NOT NULL,
  `umur` int(11) NOT NULL,
  `riwayat_g` varchar(255) NOT NULL,
  `riwayat_p` varchar(255) NOT NULL,
  `riwayat_a` varchar(255) NOT NULL,
  `hptp` date NOT NULL,
  `htp` date NOT NULL,
  `jml_anak_hidup` int(11) NOT NULL,
  `jml_lahir_mati` int(11) NOT NULL,
  `jml_anak_lahir_kurang_bulan` int(11) NOT NULL,
  `tahun_pernikahan` datetime NOT NULL,
  `jarak_persalinan_sebelumnnya` int(11) NOT NULL,
  `lila` int(11) NOT NULL,
  `bb_sebelum_lahir` int(11) NOT NULL,
  `TB` int(11) NOT NULL,
  `Screnning_imunisai_TT` enum('TT1','TT2','TT3','TT4','TT5') NOT NULL,
  `faktor_resiko` varchar(255) NOT NULL,
  `komplikasi` varchar(255) NOT NULL,
  `ditemukan` enum('masyarakat','nankes') NOT NULL,
  `riwayat_hamil_abortus` int(11) NOT NULL,
  `riwayat_hamil_preterm` int(11) NOT NULL,
  `riwayat_hamil_aterm` int(11) NOT NULL,
  `riwayat_hamil_postterm` int(11) NOT NULL,
  `cara_bersalin` enum('1','2','3','4','5','6') NOT NULL,
  `kondisi_bayi` enum('1','2') NOT NULL,
  `jenis_kelamin` enum('1','2') NOT NULL,
  `bb` int(11) NOT NULL,
  `menyusui` int(11) NOT NULL,
  `kondisi_nifas` enum('1','2') NOT NULL,
  `keterangan` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL,
  `deleted_at` datetime NOT NULL,
  `id_user` tinyint(4) NOT NULL,
  `status` tinyint(4) NOT NULL DEFAULT '1',
  PRIMARY KEY (`id`),
  KEY `id_visit` (`id_visit`) USING BTREE
) ENGINE=InnoDB DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `trx_icd_9`
--

DROP TABLE IF EXISTS `trx_icd_9`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `trx_icd_9` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_visit` int(11) NOT NULL,
  `id_odontogram` int(11) NOT NULL,
  `id_icd_9` int(11) NOT NULL,
  `group` enum('umum','gigi') NOT NULL,
  `status` int(11) NOT NULL DEFAULT '1',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL,
  `deleted_at` datetime NOT NULL,
  `id_user` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `id_visit` (`id_visit`) USING BTREE,
  KEY `id_icd_9` (`id_icd_9`) USING BTREE,
  KEY `id_odontogram` (`id_odontogram`) USING BTREE
) ENGINE=InnoDB DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `trx_img_draw`
--

DROP TABLE IF EXISTS `trx_img_draw`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `trx_img_draw` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_visit` int(11) DEFAULT NULL,
  `image` longtext,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `status` int(11) DEFAULT '1',
  `id_user` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`) USING BTREE,
  KEY `id_visit` (`id_visit`)
) ENGINE=InnoDB AUTO_INCREMENT=52 DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `trx_inacbg`
--

DROP TABLE IF EXISTS `trx_inacbg`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `trx_inacbg` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_tbl_bpjs_sep` int(11) DEFAULT NULL,
  `tgl_masuk` datetime NOT NULL,
  `tgl_pulang` datetime NOT NULL,
  `jenis_rawat` int(11) NOT NULL,
  `kelas_rawat` int(11) NOT NULL,
  `adl_sub_acute` int(11) NOT NULL,
  `adl_chronic` int(11) NOT NULL,
  `icu_indikator` int(11) DEFAULT NULL,
  `icu_los` int(11) DEFAULT NULL,
  `ventilator_hour` int(11) DEFAULT NULL,
  `upgrade_class_ind` int(11) DEFAULT NULL,
  `upgrade_class_class` varchar(10) DEFAULT NULL,
  `upgrade_class_los` int(11) DEFAULT NULL,
  `add_payment_pct` int(11) DEFAULT NULL,
  `birth_weight` float DEFAULT NULL,
  `discharge_status` int(11) DEFAULT NULL,
  `prosedur_non_bedah` int(11) DEFAULT NULL,
  `prosedur_bedah` int(11) DEFAULT NULL,
  `konsultasi` int(11) DEFAULT NULL,
  `tenaga_ahli` int(11) DEFAULT NULL,
  `keperawatan` int(11) DEFAULT NULL,
  `penunjang` int(11) DEFAULT NULL,
  `radiologi` int(11) DEFAULT NULL,
  `laboratorium` int(11) DEFAULT NULL,
  `pelayanan_darah` int(11) DEFAULT NULL,
  `rehabilitasi` int(11) DEFAULT NULL,
  `kamar` int(11) DEFAULT NULL,
  `rawat_intensif` int(11) DEFAULT NULL,
  `obat` int(11) DEFAULT NULL,
  `obat_kronis` int(11) DEFAULT NULL,
  `obat_kemoterapi` int(11) DEFAULT NULL,
  `alkes` int(11) DEFAULT NULL,
  `bmhp` int(11) DEFAULT NULL,
  `sewa_alat` int(11) DEFAULT NULL,
  `tarif_poli_eks` int(11) DEFAULT NULL,
  `dokter` text,
  `kode_tarif` varchar(10) DEFAULT NULL,
  `payor_id` int(11) DEFAULT NULL,
  `cob_cd` varchar(10) DEFAULT NULL,
  `range_los` int(11) DEFAULT NULL,
  `cbg_code` varchar(20) DEFAULT NULL,
  `cbg_description` varchar(255) DEFAULT NULL,
  `cbg_tarif` int(11) DEFAULT NULL,
  `sub_acute_code` varchar(20) DEFAULT NULL,
  `sub_acute_description` varchar(255) DEFAULT NULL,
  `sub_acute_tarif` int(11) DEFAULT NULL,
  `chronic_code` varchar(20) DEFAULT NULL,
  `chronic_description` varchar(255) DEFAULT NULL,
  `chronic_tarif` int(11) DEFAULT NULL,
  `kelas_grouping` varchar(10) DEFAULT NULL,
  `add_payment_amt` int(11) DEFAULT NULL,
  `kemkes_dc_status` varchar(255) DEFAULT NULL,
  `cob_dc_status` varchar(255) DEFAULT NULL,
  `bpjs_dc_status` varchar(255) DEFAULT NULL,
  `pasien_tb` enum('0','1') DEFAULT NULL,
  `no_register_sitb` int(11) DEFAULT NULL,
  `co_insidense` enum('0','1') DEFAULT NULL,
  `no_klaim_covid` int(11) DEFAULT NULL,
  `status` int(11) NOT NULL DEFAULT '1',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL,
  `deleted_at` datetime NOT NULL,
  `id_user` int(11) NOT NULL,
  `status_grouping` int(11) DEFAULT NULL,
  `mdc_description` text,
  `mdc_number` varchar(10) DEFAULT NULL,
  `drg_description` text,
  `drg_code` varchar(10) DEFAULT NULL,
  `cost_weight` float DEFAULT NULL,
  `sub_acute_weight` float DEFAULT NULL,
  `chronic_weight` float DEFAULT NULL,
  `total_cost_weight` float DEFAULT NULL,
  `nbr` float DEFAULT NULL,
  `status_cd_idrg` varchar(50) DEFAULT NULL,
  `script_version` varchar(50) DEFAULT NULL,
  `logic_version` varchar(255) DEFAULT NULL,
  `status_grouping_idrg` int(11) DEFAULT NULL,
  `inacbg_version` varchar(255) DEFAULT NULL,
  `tarif` float DEFAULT NULL,
  `special_procedure` varchar(255) DEFAULT NULL,
  `special_prosthesis` varchar(255) DEFAULT NULL,
  `special_investigation` varchar(255) DEFAULT NULL,
  `special_drug` varchar(255) DEFAULT NULL,
  `jumlah_kantong_transfusi` float DEFAULT NULL,
  `status_cd_inacbg` varchar(50) DEFAULT NULL,
  `is_transfusi` int(11) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  KEY `id_tbl_bpjs_sep` (`id_tbl_bpjs_sep`) USING BTREE
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `trx_informed_consent`
--

DROP TABLE IF EXISTS `trx_informed_consent`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `trx_informed_consent` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_visit` int(11) NOT NULL,
  `foto` text NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL,
  `deleted_at` datetime NOT NULL,
  `id_user` int(11) NOT NULL,
  `status` int(11) NOT NULL DEFAULT '1',
  PRIMARY KEY (`id`),
  KEY `id_visit` (`id_visit`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `trx_instrumen_operasi`
--

DROP TABLE IF EXISTS `trx_instrumen_operasi`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `trx_instrumen_operasi` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_ref_instrumen_operasi` int(11) DEFAULT NULL,
  `id_visit` int(11) DEFAULT NULL,
  `qty_intra_operasi` int(11) DEFAULT NULL,
  `qty_tambahan` int(11) DEFAULT NULL,
  `qty` int(11) DEFAULT NULL,
  `keterangan` text,
  `status` enum('0','1') DEFAULT '1',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `id_user` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `id_ref_instrumen_operasi` (`id_ref_instrumen_operasi`),
  KEY `id_visit` (`id_visit`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `trx_interprestasi_rad`
--

DROP TABLE IF EXISTS `trx_interprestasi_rad`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `trx_interprestasi_rad` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_trx_rad` int(11) NOT NULL,
  `type` enum('periapikal','opg') DEFAULT NULL,
  `elemen` text,
  `mahkota` text,
  `akar` text,
  `ligamen_periodontal` text,
  `laminadura` text,
  `puncak_tlg_alv` text,
  `furkasi` text,
  `periapikal` text,
  `missing_teeth` text,
  `persistensi` text,
  `impaksi` text,
  `alveoral` text,
  `area_2` text,
  `area_3` text,
  `bentuk_kondilus` text,
  `posisi_kondilus` text,
  `area_5` text,
  `kesan` text,
  `suspek_radiologis` text,
  `saran` text,
  `status` enum('0','1') DEFAULT '1',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `update_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  `deleted_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `id_trx_rad` (`id_trx_rad`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `trx_jadwal_dokter`
--

DROP TABLE IF EXISTS `trx_jadwal_dokter`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `trx_jadwal_dokter` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_dokter` int(11) DEFAULT NULL,
  `hari_praktik` enum('Senin','Selasa','Rabu','Kamis','Jumat','Sabtu','Minggu') NOT NULL,
  `jam_mulai` time DEFAULT NULL,
  `jam_selesai` time DEFAULT NULL,
  `id_poliklinik` int(11) DEFAULT NULL,
  `status` enum('0','1') NOT NULL DEFAULT '1',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `id_user` int(11) DEFAULT NULL,
  `index_hari` smallint(6) DEFAULT NULL,
  `kuota_online` int(11) DEFAULT '0',
  `libur` int(11) DEFAULT '0',
  PRIMARY KEY (`id`),
  KEY `id_dokter` (`id_dokter`) USING BTREE,
  KEY `id_poliklinik` (`id_poliklinik`) USING BTREE,
  KEY `id_user` (`id_user`) USING BTREE,
  CONSTRAINT `trx_jadwal_dokter_ibfk_1` FOREIGN KEY (`id_poliklinik`) REFERENCES `ref_poliklinik` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `trx_jadwal_dokter_ibfk_2` FOREIGN KEY (`id_dokter`) REFERENCES `ref_dokter` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=397 DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `trx_jadwal_dokter_igd`
--

DROP TABLE IF EXISTS `trx_jadwal_dokter_igd`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `trx_jadwal_dokter_igd` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nama` varchar(45) DEFAULT NULL,
  `id_dokter` int(11) DEFAULT NULL,
  `tgl` int(11) DEFAULT NULL,
  `status` tinyint(4) DEFAULT '1',
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `id_dokter` (`id_dokter`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `trx_jadwal_operasi`
--

DROP TABLE IF EXISTS `trx_jadwal_operasi`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `trx_jadwal_operasi` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_visit` int(11) DEFAULT NULL,
  `id_bed` int(11) DEFAULT NULL,
  `id_spesialisasi` int(11) DEFAULT NULL,
  `waktu` datetime DEFAULT NULL,
  `terlaksana` int(11) DEFAULT '0',
  `kode_booking` varchar(50) DEFAULT NULL,
  `jenis_tindakan` text,
  `status` int(11) DEFAULT '1',
  `id_user` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `id_poliklinik` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `id_visit` (`id_visit`),
  KEY `id_bed` (`id_bed`),
  KEY `id_spesialisasi` (`id_spesialisasi`),
  KEY `id_poliklinik` (`id_poliklinik`)
) ENGINE=InnoDB AUTO_INCREMENT=3818 DEFAULT CHARSET=latin1 ROW_FORMAT=DYNAMIC;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `trx_jenis_kegiatan_neonatal`
--

DROP TABLE IF EXISTS `trx_jenis_kegiatan_neonatal`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `trx_jenis_kegiatan_neonatal` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_trx_pemeriksaan_neonatal` int(11) NOT NULL,
  `id_ref_jenis_kegiatan` int(11) NOT NULL,
  `id_user` int(11) NOT NULL,
  `status` int(11) NOT NULL DEFAULT '1',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `id_trx_pemeriksaan_neonatal` (`id_trx_pemeriksaan_neonatal`),
  KEY `id_ref_jenis_kegiatan` (`id_ref_jenis_kegiatan`)
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `trx_kebutuhan_belajar`
--

DROP TABLE IF EXISTS `trx_kebutuhan_belajar`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `trx_kebutuhan_belajar` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_ref` int(11) NOT NULL,
  `id_visit` int(11) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL,
  `deleted_at` datetime NOT NULL,
  `status` int(11) NOT NULL DEFAULT '1',
  `id_user` int(11) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `id_ref` (`id_ref`),
  KEY `id_visit` (`id_visit`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `trx_kebutuhan_perencanaan_pulang`
--

DROP TABLE IF EXISTS `trx_kebutuhan_perencanaan_pulang`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `trx_kebutuhan_perencanaan_pulang` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_visit` int(11) NOT NULL,
  `id_kebutuhan_perencanaan_pulang` int(11) NOT NULL,
  `id_user` int(11) NOT NULL,
  `status` int(11) NOT NULL DEFAULT '1',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL,
  `deleted_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `id_visit` (`id_visit`),
  KEY `id_kebutuhan_perencanaan_pulang` (`id_kebutuhan_perencanaan_pulang`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `trx_kia_bayi_baru_lahir`
--

DROP TABLE IF EXISTS `trx_kia_bayi_baru_lahir`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `trx_kia_bayi_baru_lahir` (
  `id` bigint(20) NOT NULL AUTO_INCREMENT,
  `id_visit` bigint(20) DEFAULT NULL,
  `nama_ibu` text,
  `nama_ayah` text,
  `umur_ibu` text,
  `umur_ayah` text,
  `pendidikan_ibu` text,
  `pendidikan_ayah` text,
  `pekerjaan_ibu` text,
  `pekerjaan_ayah` text,
  `agama` text,
  `alamat` text,
  `dikirim_oleh` text,
  `nama_bayi` text,
  `tanggal_lahir` text,
  `gender` text,
  `kelahiran` text,
  `lk` text,
  `lla` text,
  `uub` text,
  `segital` text,
  `frekuensi_satu_menit` text,
  `frekuensi_lima_menit` text,
  `frekuensi_dua_jam` text,
  `usaha_bernafas_satu_menit` text,
  `usaha_bernafas_lima_menit` text,
  `usaha_bernafas_dua_jam` text,
  `tonus_otot_satu_menit` text,
  `tonus_otot_lima_menit` text,
  `tonus_otot_dua_jam` text,
  `iribilitas_refleks_satu_menit` text,
  `iribilitas_refleks_lima_menit` text,
  `iribilitas_refleks_dua_jam` text,
  `warna_kulit_satu_menit` text,
  `warna_kulit_lima_menit` text,
  `warna_kulit_dua_jam` text,
  `jumlah_satu_menit` text,
  `jumlah_lima_menit` text,
  `jumlah_dua_jam` text,
  `keterangan_lain` text,
  `G` text,
  `P` text,
  `A` text,
  `bb` text,
  `umur_kehamilan` text,
  `tb` text,
  `hpm` text,
  `hpl` text,
  `natal` text,
  `jumlah_natal` text,
  `taratur` text,
  `jumlah_teratur_minggu` text,
  `komplikasi_kehamilan` text,
  `kehabisan_makanan_kualitas` text,
  `kualitas` text,
  `merokok` text,
  `jamu` text,
  `lk_ibu` text,
  `lk_ibu_panjang` text,
  `lk_ayah` text,
  `lk_ayah_panjang` text,
  `lla_ibu` text,
  `lla_ibu_panjang` text,
  `hb` text,
  `golongan_darah` text,
  `wr` text,
  `gula_darah` text,
  `lain_lain` text,
  `status` bigint(20) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `id_user` bigint(20) DEFAULT NULL,
  `pb` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `id_visit` (`id_visit`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `trx_kia_document_identitas_bayi`
--

DROP TABLE IF EXISTS `trx_kia_document_identitas_bayi`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `trx_kia_document_identitas_bayi` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `judul` varchar(45) DEFAULT NULL,
  `nama_file` varchar(255) DEFAULT NULL,
  `deskripsi` varchar(255) DEFAULT NULL,
  `url` varchar(255) DEFAULT NULL,
  `status` varchar(45) DEFAULT '1',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `id_user` int(11) DEFAULT NULL,
  `id_visit` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `id_visit` (`id_visit`)
) ENGINE=InnoDB AUTO_INCREMENT=16 DEFAULT CHARSET=utf8;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `trx_kia_ibu_hamil_detail`
--

DROP TABLE IF EXISTS `trx_kia_ibu_hamil_detail`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `trx_kia_ibu_hamil_detail` (
  `id` int(11) NOT NULL,
  `id_visit` int(11) NOT NULL,
  `id_kia_ibuhamil` int(11) NOT NULL,
  `kunjungan_ke` int(11) NOT NULL,
  `usiakehamilan` int(11) NOT NULL,
  `trimaster` int(11) NOT NULL,
  `jenis_kunjungan` enum('k1','k4','lain') NOT NULL,
  `hambatan` enum('budaya','bahasa','fisik','religi') NOT NULL,
  `keluhan` varchar(255) NOT NULL,
  `berat_badan` int(11) NOT NULL,
  `tinggi_badan` int(11) NOT NULL,
  `pluse` int(11) NOT NULL,
  `respiration` int(11) NOT NULL,
  `tekanan_darah` int(11) NOT NULL,
  `keadaan_umum` enum('compos mentis','somnolence','sopor','coma') NOT NULL,
  `tinggi_fundus` int(11) NOT NULL,
  `tinggi_fundus_pil` enum('1','2','3','4') NOT NULL,
  `letak_janin` enum('1','2','3','4','5','6') NOT NULL,
  `denyut_jantung_janin` enum('1','2') NOT NULL,
  `jumlah_denyut_jantung_janin` int(11) NOT NULL,
  `edema` enum('1','2') NOT NULL,
  `diberikan_imunisasi_TT` enum('1','2') NOT NULL,
  `imunisasi_TT_ke` int(11) NOT NULL,
  `diberikan_fe` enum('1','2') NOT NULL,
  `fe_ke` enum('1','2','3') NOT NULL,
  `pemberian_minyak_beryodium` enum('1','2') NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL,
  `deleted_at` datetime NOT NULL,
  `id_user` int(11) NOT NULL,
  `status` tinyint(4) NOT NULL DEFAULT '1',
  PRIMARY KEY (`id`),
  KEY `id_kia_ibuhamil` (`id_kia_ibuhamil`) USING BTREE,
  KEY `id_visit` (`id_visit`) USING BTREE
) ENGINE=InnoDB DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `trx_kia_identitas_bayi_baru_lahir`
--

DROP TABLE IF EXISTS `trx_kia_identitas_bayi_baru_lahir`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `trx_kia_identitas_bayi_baru_lahir` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_visit` int(11) DEFAULT NULL,
  `bayi_lahir_ditolong` varchar(100) DEFAULT NULL,
  `id_dokter` int(11) DEFAULT NULL,
  `id_bidan` int(11) DEFAULT NULL,
  `id_perawat` int(11) DEFAULT NULL,
  `tanggal_lahir` datetime DEFAULT NULL,
  `jam` time DEFAULT NULL,
  `jenis_kelamin` enum('L','P') DEFAULT NULL,
  `kelainan_bawaan` enum('ya','tidak') DEFAULT NULL,
  `rambut` varchar(45) DEFAULT NULL,
  `ibu` varchar(45) DEFAULT NULL,
  `nama_ibu` varchar(45) DEFAULT NULL,
  `nama_ayah` varchar(45) DEFAULT NULL,
  `warna_rambut` varchar(45) DEFAULT NULL,
  `ket_kelainan_bawaan` text,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `id_user` int(11) DEFAULT NULL,
  `status` enum('1','0') DEFAULT '1',
  `status_identitas_bayi_baru_lahir` smallint(6) DEFAULT '0',
  `status_dokumen_bayi_baru_lahir` smallint(6) DEFAULT '0',
  `status_bayi_baru_lahir` smallint(6) DEFAULT '0',
  PRIMARY KEY (`id`),
  KEY `id_visit` (`id_visit`),
  KEY `id_dokter` (`id_dokter`),
  KEY `id_bidan` (`id_bidan`),
  KEY `id_perawat` (`id_perawat`)
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `trx_konsultasi_dpjp`
--

DROP TABLE IF EXISTS `trx_konsultasi_dpjp`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `trx_konsultasi_dpjp` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_visit` int(11) NOT NULL,
  `tanggal_konsultasi` date DEFAULT NULL,
  `jam_konsultasi` time DEFAULT NULL,
  `jenis_bantuan` varchar(255) DEFAULT NULL,
  `keterangan_klinik_penting` text,
  `keterangan_rawat` text,
  `tanggal_jawaban` date DEFAULT NULL,
  `jam_jawaban` time DEFAULT NULL,
  `pemeriksaan_saat_ini` text,
  `saran_tindakan_pengobatan` text,
  `id_user` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `status` int(11) NOT NULL DEFAULT '1',
  `user_pengirim` int(11) DEFAULT NULL,
  `dokter_penerima` int(11) DEFAULT NULL,
  `status_open_pengirim` int(11) DEFAULT NULL,
  `situation` text,
  `background` text,
  `asesmen` text,
  `recommendation` text,
  `status_jawaban` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `id_visit` (`id_visit`),
  CONSTRAINT `trx_konsultasi_dpjp_ibfk_1` FOREIGN KEY (`id_visit`) REFERENCES `trx_visit` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `trx_kredit`
--

DROP TABLE IF EXISTS `trx_kredit`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `trx_kredit` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_billing` int(11) DEFAULT NULL,
  `id_billing_detail` int(11) DEFAULT NULL,
  `nominal` int(11) DEFAULT NULL,
  `status` enum('lunas','belum') DEFAULT 'belum',
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `id_user` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `id_billing` (`id_billing`),
  KEY `id_billing_detail` (`id_billing_detail`)
) ENGINE=InnoDB DEFAULT CHARSET=armscii8;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `trx_kriteria_discharge_planing`
--

DROP TABLE IF EXISTS `trx_kriteria_discharge_planing`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `trx_kriteria_discharge_planing` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_visit` int(11) NOT NULL,
  `id_kriteria_discharge_planing` int(11) NOT NULL,
  `id_user` int(11) NOT NULL,
  `status` int(11) NOT NULL DEFAULT '1',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL,
  `deleted_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `id_visit` (`id_visit`),
  KEY `id_kriteria_discharge_planing` (`id_kriteria_discharge_planing`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `trx_kronologi_kejadian`
--

DROP TABLE IF EXISTS `trx_kronologi_kejadian`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `trx_kronologi_kejadian` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_visit` int(11) DEFAULT NULL,
  `nama` varchar(255) DEFAULT NULL,
  `alamat` text,
  `no_hp` varchar(15) DEFAULT NULL,
  `mengalami` varchar(255) DEFAULT NULL,
  `tempat` varchar(255) DEFAULT NULL,
  `hari` varchar(10) DEFAULT NULL,
  `tanggal` date DEFAULT NULL,
  `jam` time DEFAULT NULL,
  `kronologi` text,
  `status` int(11) DEFAULT '1',
  `id_user` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`) USING BTREE,
  KEY `id_visit` (`id_visit`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `trx_lab`
--

DROP TABLE IF EXISTS `trx_lab`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `trx_lab` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_visit` int(11) DEFAULT NULL,
  `dokter_pengirim` int(11) DEFAULT NULL,
  `dokter_lab` int(11) DEFAULT NULL,
  `laboran` int(11) DEFAULT NULL,
  `keterangan` text,
  `detail_rujukan` text,
  `status_pemeriksaan` enum('proses','selesai') NOT NULL DEFAULT 'proses',
  `resume` text,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  `deleted_at` datetime DEFAULT NULL,
  `status` int(11) DEFAULT '1',
  `id_user` int(11) DEFAULT NULL,
  `waktu_ambil_sample` datetime DEFAULT NULL,
  `create_time_stamp` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `waktu_pelaporan` datetime DEFAULT NULL,
  `no_register` varchar(255) DEFAULT NULL,
  `jenis` varchar(50) DEFAULT NULL,
  `ihs_id` text,
  PRIMARY KEY (`id`),
  KEY `id_visit` (`id_visit`) USING BTREE,
  KEY `dokter_pengirim` (`dokter_pengirim`) USING BTREE,
  KEY `dokter_lab` (`dokter_lab`) USING BTREE,
  KEY `laboran` (`laboran`) USING BTREE
) ENGINE=InnoDB AUTO_INCREMENT=57515 DEFAULT CHARSET=utf8mb4;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `trx_lab_detail_pemeriksaan`
--

DROP TABLE IF EXISTS `trx_lab_detail_pemeriksaan`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `trx_lab_detail_pemeriksaan` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_trx_lab` int(11) DEFAULT NULL,
  `id_grup_lab` int(11) DEFAULT NULL,
  `id_item_lab` int(11) DEFAULT NULL,
  `hasil` text,
  `catatan` text,
  `keterangan` text,
  `status_normal` enum('0','1','2','3') DEFAULT '1',
  `status_pemeriksaan` enum('proses','selesai','update') DEFAULT 'proses',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  `deleted_at` datetime DEFAULT NULL,
  `status` int(11) DEFAULT '1',
  `id_user` int(11) DEFAULT NULL,
  `fhir_content` text,
  `status_kritis` enum('tidak','kritis') DEFAULT 'tidak',
  `nama_grup_lab` text,
  `ihs_id` varbinary(255) DEFAULT NULL,
  `fhir_id` varchar(255) DEFAULT NULL,
  `keterangan_nilai_rujukan` varchar(100) DEFAULT NULL,
  `observation_id` varchar(255) DEFAULT NULL,
  `diagnostic_report_id` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `id_trx_lab` (`id_trx_lab`) USING BTREE,
  KEY `id_grup_lab` (`id_grup_lab`) USING BTREE,
  KEY `id_item_lab` (`id_item_lab`) USING BTREE
) ENGINE=InnoDB AUTO_INCREMENT=531583 DEFAULT CHARSET=utf8mb4;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `trx_log_format_kerja`
--

DROP TABLE IF EXISTS `trx_log_format_kerja`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `trx_log_format_kerja` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `token` text,
  `kode_booking` varchar(50) DEFAULT NULL,
  `role` varchar(50) DEFAULT NULL,
  `response_status` varchar(5) DEFAULT NULL,
  `response_message` text,
  `response_data` text,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `trx_log_lab`
--

DROP TABLE IF EXISTS `trx_log_lab`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `trx_log_lab` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_trx_lab` int(11) DEFAULT NULL,
  `deskripsi` text,
  `method` varchar(50) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`) USING BTREE,
  KEY `id_trx_lab` (`id_trx_lab`)
) ENGINE=InnoDB AUTO_INCREMENT=65211 DEFAULT CHARSET=latin1 ROW_FORMAT=COMPACT;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `trx_maping_lab`
--

DROP TABLE IF EXISTS `trx_maping_lab`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `trx_maping_lab` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_grup` int(11) DEFAULT NULL,
  `id_item` int(11) DEFAULT NULL,
  `status` enum('0','1') NOT NULL DEFAULT '1',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_at` timestamp NOT NULL DEFAULT '0000-00-00 00:00:00',
  PRIMARY KEY (`id`),
  KEY `id_grup` (`id_grup`),
  KEY `id_item` (`id_item`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `trx_obat_masuk`
--

DROP TABLE IF EXISTS `trx_obat_masuk`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `trx_obat_masuk` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `tgl_masuk` datetime DEFAULT NULL,
  `keterangan` text,
  `status_simpan` enum('proses','selesai') DEFAULT 'proses',
  `status` enum('0','1') DEFAULT '1',
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT '0000-00-00 00:00:00',
  `deleted_at` datetime DEFAULT '0000-00-00 00:00:00',
  `user_id` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `trx_obat_masuk_detail`
--

DROP TABLE IF EXISTS `trx_obat_masuk_detail`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `trx_obat_masuk_detail` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_trx_obat_masuk` int(11) DEFAULT NULL,
  `id_obat` int(11) DEFAULT NULL,
  `jml_item` int(11) DEFAULT NULL,
  `catatan` text,
  `status` enum('0','1') DEFAULT '1',
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT '0000-00-00 00:00:00',
  `deleted_at` datetime DEFAULT '0000-00-00 00:00:00',
  `user_id` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `id_obat` (`id_obat`) USING BTREE,
  KEY `id_trx_obat_masuk` (`id_trx_obat_masuk`,`id_obat`) USING BTREE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `trx_odontogram`
--

DROP TABLE IF EXISTS `trx_odontogram`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `trx_odontogram` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_visit` int(11) NOT NULL,
  `no_gigi` varchar(2) DEFAULT NULL,
  `id_status_gigi` int(11) DEFAULT NULL,
  `akar_gigi` enum('Ya','Tidak') NOT NULL,
  `keterangan` text NOT NULL,
  `sondasi` enum('Negatif','Positif') NOT NULL,
  `ket_sondasi` text NOT NULL,
  `perkusi` enum('Negatif','Positif') NOT NULL,
  `ket_perkusi` text NOT NULL,
  `palpasi` enum('Negatif','Positif') NOT NULL,
  `ket_palpasi` text NOT NULL,
  `vitalitas` enum('Negatif','Positif') NOT NULL,
  `ket_vitalitas` text NOT NULL,
  `kategori_gigi` varchar(20) NOT NULL,
  `pemeriksaan_subjektif` text NOT NULL,
  `pemeriksaan_objektif` text NOT NULL,
  `asesmen` text NOT NULL,
  `rencana_perawatan` text NOT NULL,
  `updated_at` datetime NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `deleted_at` datetime NOT NULL,
  `status` int(11) NOT NULL DEFAULT '1',
  `id_user` int(11) DEFAULT NULL,
  `masalah_medis` text NOT NULL,
  PRIMARY KEY (`id`),
  KEY `id_visit` (`id_visit`) USING BTREE,
  KEY `id_status_gigi` (`id_status_gigi`) USING BTREE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `trx_pemeriksaan`
--

DROP TABLE IF EXISTS `trx_pemeriksaan`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `trx_pemeriksaan` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_visit` int(11) NOT NULL,
  `id_trx_bed` int(11) DEFAULT NULL,
  `keluhan_utama` enum('autoanamnesa','alloanamnesa','heteroanamnesa') NOT NULL,
  `subjek_keluhan` varchar(255) NOT NULL,
  `keadaan_sakit_saat_ini` text NOT NULL,
  `ket_sikat_gigi` text NOT NULL,
  `topikal_flour` enum('Tidak','Ya') NOT NULL,
  `sikat_gigi` enum('1x','2x','3x') NOT NULL,
  `ket_topikal_flour` text NOT NULL,
  `tablet_flour` enum('Tidak','Ya') NOT NULL,
  `ket_tablet_flour` text NOT NULL,
  `kumur_kumur` enum('Tidak','Ya') NOT NULL,
  `ket_kumur_kumur` text NOT NULL,
  `endokrine` text NOT NULL,
  `gastrointestinal` text NOT NULL,
  `hematopoetik` text NOT NULL,
  `kardiovaskuler` text NOT NULL,
  `muskuloskeletal` text NOT NULL,
  `neurologik` text NOT NULL,
  `respirasi` text NOT NULL,
  `urogenital` text NOT NULL,
  `kelenjar_tiroid` text NOT NULL,
  `fasial` text NOT NULL,
  `neuro_muskular` text NOT NULL,
  `kelenjar_ludah` text NOT NULL,
  `kelenjar_limfonodi` text NOT NULL,
  `tulang_maxilla_mandibula` text NOT NULL,
  `tmj` text NOT NULL,
  `ekstra_oral_kardiovaskuler` text NOT NULL,
  `ekstra_oral_urogenital` text,
  `ekstra_oral_neurologik` text,
  `bibir` text NOT NULL,
  `mukosa` text NOT NULL,
  `lidah` text NOT NULL,
  `gusi` text NOT NULL,
  `palatum` text NOT NULL,
  `dasar_mulut` text NOT NULL,
  `oklusi` text NOT NULL,
  `oral_hygiene` text NOT NULL,
  `intra_oral_lainnya` text NOT NULL,
  `status_fungsional_mandiri` varchar(10) NOT NULL,
  `status_fungsional_bantuan` varchar(10) NOT NULL,
  `ket_status_fungsional_mandiri` text NOT NULL,
  `status_fungsional_ketergantungan` varchar(10) NOT NULL,
  `waktu_status_fungsional_ketergantungan` text NOT NULL,
  `pemeriksaan_fisik` text NOT NULL,
  `kesadaran` enum('Compos mentis','Somnolen','Stupor','Koma') NOT NULL,
  `advice` text NOT NULL,
  `status_merokok` enum('Tidak','Ya') NOT NULL,
  `riwayat_kesehatan_gigi_lain` text NOT NULL,
  `riwayat_penyakit_sekarang_lain` text NOT NULL,
  `riwayat_kesehatan_dental` text NOT NULL,
  `riwayat_rawat_inap` enum('Tidak','Ada') NOT NULL,
  `riwayat_alergi_obat_makanan` enum('Tidak','Ada') NOT NULL,
  `riwayat_kesehatan_umum_keluarga` enum('Tidak','Ada') NOT NULL,
  `riwayat_kesehatan_gigi_keluarga` enum('Tidak','Ada') NOT NULL,
  `riwayat_pernah_jatuh` enum('Tidak','Ada') NOT NULL,
  `riwayat_ketergantungan_alkohol` enum('TIdak','Ada','Masih','Berhenti') NOT NULL,
  `riwayat_ketergantungan_rokok` enum('Tidak','Ada','Masih','Berhenti') NOT NULL,
  `riwayat_kejang` enum('Tidak','Ada') NOT NULL,
  `riwayat_demam` enum('Tidak','Ada') NOT NULL,
  `ket_riwayat_kejang` text NOT NULL,
  `ket_riwayat_demam` text NOT NULL,
  `waktu_berhenti_alkohol` varchar(255) NOT NULL,
  `waktu_berhenti_rokok` varchar(255) NOT NULL,
  `konsumsi_obat_rutin` enum('Tidak','Ada') NOT NULL,
  `riwayat_operasi` enum('Tidak','Ada') NOT NULL,
  `ket_riwayat_operasi` text NOT NULL,
  `ket_riwayat_rawat_inap` text NOT NULL,
  `ket_riwayat_alergi_obat_makanan` text NOT NULL,
  `ket_riwayat_kesehatan_umum_keluarga` text NOT NULL,
  `ket_riwayat_kesehatan_gigi_keluarga` text NOT NULL,
  `ket_riwayat_pernah_jatuh` text NOT NULL,
  `skala_nyeri` varchar(255) NOT NULL,
  `ket_lain` text NOT NULL,
  `provocation` enum('cahaya','gelap','gerakan','berbaring','lainnya') NOT NULL,
  `provocation_lain` text NOT NULL,
  `quality` enum('seperti ditusuk','seperti dipukul','seperti berdenyut','seperti ditikam','seperti ditarik','seperti dibakar','seperti kram','lainnya') NOT NULL,
  `region` enum('lokal','menyebar','lainnya') NOT NULL,
  `ket_region` text NOT NULL,
  `severity` enum('tidak nyeri','ringan','sedang','berat','sangat berat') NOT NULL,
  `faktor_treatment` enum('kompres','nafas dalam','istirahat','lainnya') NOT NULL,
  `waktu_nyeri` varchar(255) NOT NULL,
  `terapi_sebelumnya` varchar(255) NOT NULL,
  `cara_berjalan_tak_seimbang` enum('Tidak','Ya') NOT NULL,
  `alat_bantu` enum('Tidak','Ya') NOT NULL,
  `penopang` enum('Tidak','Ya') NOT NULL,
  `umur` enum('<3th','3th-7th','7th-13th','>13th') NOT NULL,
  `riwayat_medis` enum('Neurologi','Perilaku') NOT NULL,
  `gangguan_kognitif` enum('Tidak Sadar Memiliki Keterbatasan','Sering Lupa Memiliki Keterbatasan','Sadar Akan Kemampuan Yang Dimiliki') NOT NULL,
  `faktor_lingkungan` enum('Memiliki Riwayat Jatuh','Menggunakan Alat Bantu','Ditempatkan di Stroller','Pasien Rawat Jalan') NOT NULL,
  `respon` enum('24 Jam','48 Jam','>48 Jam') NOT NULL,
  `penggunaan_obat` enum('Penggunaan Bersamaan','Salah Satu Obat Diatas','Tanpa Obat') NOT NULL,
  `hasil_faktor_risiko_dewasa` text NOT NULL,
  `total_faktor_risiko_anak` int(11) NOT NULL,
  `hasil_faktor_risiko_anak` text NOT NULL,
  `keadaan_rongga_mulut` text NOT NULL,
  `tumpat` varchar(10) NOT NULL,
  `pembersihan_karang_gigi` varchar(10) NOT NULL,
  `pembuatan_gigi_tiruan` varchar(10) NOT NULL,
  `pencabutan_gigi` varchar(10) NOT NULL,
  `perawatan_ortho` varchar(10) NOT NULL,
  `ket_konsumsi_obat_rutin` text NOT NULL,
  `kebutuhan_perencanaan_pulang_lain` text NOT NULL,
  `keadaan_umum` enum('Baik','Lemah','Sedang','Sakit','Ringan','Berat') NOT NULL,
  `kategori_fisik_dewasa` enum('Kurus','Normal','Kegemukan','Obesitas') NOT NULL,
  `kategori_fisik_anak` varchar(10) NOT NULL,
  `ekstremitas_atas` enum('Tidak','Ada') NOT NULL,
  `ekstremitas_bawah` enum('Tidak','Ada') NOT NULL,
  `ket_ekstremitas_atas` text NOT NULL,
  `ket_ekstremitas_bawah` text NOT NULL,
  `penurunan_berat_badan_dewasa` enum('tidak','tidak yakin','ya 1-5','ya 6-10','ya 11-15','ya >15','tidak tahu') NOT NULL,
  `penurunan_nafsu_makan_dewasa` enum('tidak','ya') NOT NULL,
  `total_faktor_risiko_malnutrisi_dewasa` int(11) NOT NULL,
  `hasil_faktor_risiko_malnutrisi_dewasa` text NOT NULL,
  `penurunan_berat_badan_anak` enum('tidak','ya') NOT NULL,
  `penurunan_nafsu_makan_anak` enum('tidak','ya') NOT NULL,
  `imt_anak` enum('tidak','ya') NOT NULL,
  `status_gizi_anak` enum('tidak','ya') NOT NULL,
  `total_faktor_risiko_malnutrisi_anak` int(11) NOT NULL,
  `hasil_faktor_risiko_malnutrisi_anak` text NOT NULL,
  `ket_diagnosis_mulut` text NOT NULL,
  `ket_tindakan_mulut` text NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `status` int(11) NOT NULL DEFAULT '1',
  `id_user` int(11) NOT NULL,
  `batuk` enum('tidak','ya') DEFAULT NULL,
  `berdahak` enum('tidak','ya') DEFAULT NULL,
  `demam` enum('tidak','ya') DEFAULT NULL,
  `keringat` enum('tidak','ya') DEFAULT NULL,
  `penurunan_bb` enum('tidak','ya') DEFAULT NULL,
  `pembesaran_kelenjar_getah_bening` enum('tidak','ya') DEFAULT NULL,
  `sesak_nafas` enum('tidak','ya') DEFAULT NULL,
  `pernah_minum_obat_paru` enum('tidak','ya') DEFAULT NULL,
  `faktor_orang_lain` enum('tidak','ya') DEFAULT NULL,
  `penyakit_lain` enum('tidak','ya') DEFAULT NULL,
  `psikologi` varchar(45) DEFAULT NULL,
  `status_perkawinan` varchar(45) DEFAULT NULL,
  `hubungan_keluarga_dekat` varchar(45) DEFAULT NULL,
  `tempat_tinggal` varchar(45) DEFAULT NULL,
  `pekerjaan` varchar(45) DEFAULT NULL,
  `penggunaan_alat_bantu` enum('tongkat','tidak','kursi_roda') DEFAULT NULL,
  `cacat_tubuh` enum('ya','tidak') DEFAULT NULL,
  `subjektif` text,
  `objektif` text,
  `nama` varchar(45) DEFAULT NULL,
  `hubungan` varchar(45) DEFAULT NULL,
  `cara_masuk` varchar(45) DEFAULT NULL,
  `asal_masuk` varchar(45) DEFAULT NULL,
  `keluhan` varchar(45) DEFAULT NULL,
  `status_gizi` varchar(45) DEFAULT NULL,
  `tiga_bulan_terakhir` varchar(45) DEFAULT NULL,
  `kesulitan_berjalan` varchar(45) DEFAULT NULL,
  `membutuhkan_bantuan` varchar(45) DEFAULT NULL,
  `inkontinenasia` enum('ya','tidak') DEFAULT NULL,
  `riwayat_dekubitas` enum('ya','tidak') DEFAULT NULL,
  `diatas_enam_lima` enum('ya','tidak') DEFAULT NULL,
  `ekstrimis_badan` enum('ya','tidak') DEFAULT NULL,
  `status_kehamilan` enum('ya','tidak') DEFAULT NULL,
  `para` varchar(45) DEFAULT NULL,
  `abortus` varchar(45) DEFAULT NULL,
  `hppt` varchar(45) DEFAULT NULL,
  `masalah_keperawatan` varchar(45) DEFAULT NULL,
  `id_masalah_keperawatan` int(11) DEFAULT NULL,
  `keterangan_masalah_keperawatan` varchar(45) DEFAULT NULL,
  `planning` text,
  `ket_skala_nyeri` text,
  `frekuensi_nyeri` enum('hilang-timbul','terus-menerus','jarang','lainnya') DEFAULT NULL,
  `menjalar` enum('ya','tidak') DEFAULT NULL,
  `faktor_pemicu_nyeri` text,
  `faktor_menghilangkan_nyeri` text,
  `ket_menjalar` text,
  `updated_at` datetime DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `riwayat_penyakit_dahulu` enum('Tidak','Ada') DEFAULT NULL,
  `ket_riwayat_penyakit_dahulu` text,
  `riwayat_pekerjaan` enum('Tidak','Ada') DEFAULT NULL,
  `ket_riwayat_pekerjaan` text,
  `kepala` text,
  `leher` text,
  `thorax` text,
  `cor` text,
  `pulmo` text,
  `abdomen` text,
  `punggung` text,
  `genitalia` text,
  `ekstremitas_all` text,
  `kulit` text,
  `gcs_e` double DEFAULT NULL,
  `gcs_v` double DEFAULT NULL,
  `gcs_m` double DEFAULT NULL,
  `gcs_skor` double DEFAULT NULL,
  `psikologi_lainnya` varchar(45) DEFAULT NULL,
  `penggunaan_alat_bantu_lainnya` varchar(45) DEFAULT NULL,
  `cacat_tubuh_lainnya` varchar(45) DEFAULT NULL,
  `tempat_tinggal_lainnya` varchar(45) DEFAULT NULL,
  `waktu_verifikasi_dpjp` datetime DEFAULT NULL,
  `instruksi_pulang` text,
  `lokasi_nyeri` varchar(100) DEFAULT NULL,
  `quality_rsbr` varchar(100) DEFAULT NULL,
  `riwayat_imunisasi` text,
  `ket_riwayat_imunisasi_lain` text,
  `alat_bantu_risiko_jatuh` enum('benda sekitar','kruk','tanpa alat') DEFAULT NULL,
  `riwayat_jatuh_risiko_jatuh` enum('ya','tidak') DEFAULT NULL,
  `diagnosis_sekunder_risiko_jatuh` enum('ya','tidak') DEFAULT NULL,
  `terpasang_infus_risiko_jatuh` enum('ya','tidak') DEFAULT NULL,
  `gaya_berjalan_risiko_jatuh` enum('tidak normal','lemah','normal') DEFAULT NULL,
  `status_mental_risiko_jatuh` enum('tidak realistik','kemampuan diri baik') DEFAULT NULL,
  `waktu_riwayat_dirawat` varchar(100) DEFAULT NULL,
  `waktu_riwayat_operasi` varchar(100) DEFAULT NULL,
  `riwayat_transfusi` enum('ya','tidak') DEFAULT NULL,
  `reaksi_alergi` text,
  `waktu_riwayat_transfusi` varchar(100) DEFAULT NULL,
  `reaksi_riwayat_alergi` text,
  `diberitahu_petugas` enum('Ya','Tidak') DEFAULT NULL,
  `tanggal_diberitahu` date DEFAULT NULL,
  `jam_diberitahu` time DEFAULT NULL,
  `perilaku_beresiko` varchar(255) DEFAULT NULL,
  `jumlah_merokok` varchar(50) DEFAULT NULL,
  `jumlah_alkohol` varchar(50) DEFAULT NULL,
  `keterangan_seks` text,
  `pemeriksaan_laboratorium` text,
  `pemeriksaan_radiologi` text,
  `elektrokardiografi` text,
  `rencana_tindakan_medis` text,
  `total_faktor_risiko_dewasa` int(11) DEFAULT NULL,
  `laporan_operasi` text,
  `keluhan_tekanan_intakranial` varchar(100) DEFAULT NULL,
  `jenis_tekanan_intakranial` varchar(100) DEFAULT NULL,
  `perdarahan` varchar(100) DEFAULT NULL,
  `jumlah_perdarahan` float DEFAULT NULL,
  `warna_perdarahan` varchar(100) DEFAULT NULL,
  `neuro_sensorik` varchar(100) DEFAULT NULL,
  `keterangan_parese` varchar(100) DEFAULT NULL,
  `integumen` varchar(100) DEFAULT NULL,
  `keterangan_kelumpuhan` varchar(100) DEFAULT NULL,
  `keterangan_luka_gangren` varchar(100) DEFAULT NULL,
  `edema` varchar(100) DEFAULT NULL,
  `letak_edema` varchar(100) DEFAULT NULL,
  `eliminasi_bab` varchar(100) DEFAULT NULL,
  `frekuensi_bab` float DEFAULT NULL,
  `konsistensi` varchar(100) DEFAULT NULL,
  `warna_bab` varchar(100) DEFAULT NULL,
  `eliminasi_bak` varchar(100) DEFAULT NULL,
  `frekuensi_bak` float DEFAULT NULL,
  `jumlah_urine` float DEFAULT NULL,
  `warna_bak` varchar(100) DEFAULT NULL,
  `psikososial_kecemasan` varchar(100) DEFAULT NULL,
  `kategori_kecemasan` varchar(100) DEFAULT NULL,
  `psikososial_koping_mekanisme` varchar(100) DEFAULT NULL,
  `kategori_koping_mekanisme` varchar(100) DEFAULT NULL,
  `wajah` varchar(100) DEFAULT NULL,
  `kaki` varchar(100) DEFAULT NULL,
  `aktifitas` varchar(100) DEFAULT NULL,
  `menangis` varchar(100) DEFAULT NULL,
  `bersuara` varchar(100) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `id_visit` (`id_visit`) USING BTREE
) ENGINE=InnoDB AUTO_INCREMENT=100578 DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `trx_pemeriksaan_asessment_neonatal_rawat_inap`
--

DROP TABLE IF EXISTS `trx_pemeriksaan_asessment_neonatal_rawat_inap`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `trx_pemeriksaan_asessment_neonatal_rawat_inap` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_visit` int(11) NOT NULL,
  `tgl_input` datetime NOT NULL,
  `jam_input` time NOT NULL,
  `jenis_kelamin` enum('L','P') DEFAULT NULL,
  `bb` int(11) DEFAULT NULL,
  `lahir_hidup` varchar(100) DEFAULT NULL,
  `pb` int(11) DEFAULT NULL,
  `lingkar_dada` int(11) DEFAULT NULL,
  `lingkar_kepala` int(11) DEFAULT NULL,
  `lingkar_perut` int(11) DEFAULT NULL,
  `lila` int(11) DEFAULT NULL,
  `lingkar_kongenital` varchar(150) DEFAULT NULL,
  `sebab_kelahiran_mati` varchar(150) DEFAULT NULL,
  `sebab_kematian` varchar(150) DEFAULT NULL,
  `denyut_jantung_satu_menit` int(11) DEFAULT NULL,
  `denyut_jantung_lima_menit` int(11) DEFAULT NULL,
  `denyut_jantung_sebuluh_menit` int(11) DEFAULT NULL,
  `pernafasan_satu_menit` int(11) DEFAULT NULL,
  `pernafasan_lima_menit` int(11) DEFAULT NULL,
  `pernafasan_sebuluh_menit` int(11) DEFAULT NULL,
  `tonus_otot_satu_menit` int(11) DEFAULT NULL,
  `tonus_otot_lima_menit` int(11) DEFAULT NULL,
  `tonus_otot_sepuluh_menit` int(11) DEFAULT NULL,
  `pekas_rangsang_satu_menit` int(11) DEFAULT NULL,
  `pekas_rangsang_lima_menit` int(11) DEFAULT NULL,
  `pekas_rangsang_sebuluh_menit` int(11) DEFAULT NULL,
  `warna_satu_menit` int(11) DEFAULT NULL,
  `warna_lima_menit` int(11) DEFAULT NULL,
  `warna_sebuluh_menit` int(11) DEFAULT NULL,
  `total_satu_menit` int(11) DEFAULT NULL,
  `total_lima_menit` int(11) DEFAULT NULL,
  `total_sepuluh_menit` int(11) DEFAULT NULL,
  `waktu_dimuka_mulai` time DEFAULT NULL,
  `waktu_dimuka_selesai` time DEFAULT NULL,
  `pompa_udara_mulai` time DEFAULT NULL,
  `pompa_udara_selesai` time DEFAULT NULL,
  `intubatie_mulai` time DEFAULT NULL,
  `intubatie_selesai` time DEFAULT NULL,
  `kepala` enum('normal','tidak_normal') DEFAULT NULL,
  `mata` enum('normal','tidak_normal') DEFAULT NULL,
  `tht` enum('normal','tidak_normal') DEFAULT NULL,
  `mulut` enum('normal','tidak_normal') DEFAULT NULL,
  `reflek_hisap` enum('normal','tidak_normal') DEFAULT NULL,
  `leher` enum('normal','tidak_normal') DEFAULT NULL,
  `dada` enum('normal','tidak_normal') DEFAULT NULL,
  `jantung` enum('normal','tidak_normal') DEFAULT NULL,
  `paru_paru` enum('normal','tidak_normal') DEFAULT NULL,
  `dada_dan_payudara` enum('normal','tidak_normal') DEFAULT NULL,
  `abdomen` enum('normal','tidak_normal') DEFAULT NULL,
  `genitalia` enum('normal','tidak_normal') DEFAULT NULL,
  `pengeluaran_air_kemih` enum('normal','tidak_normal') DEFAULT NULL,
  `pengeluaran_mekonium` enum('normal','tidak_normal') DEFAULT NULL,
  `anggota_gerak_atas` enum('normal','tidak_normal') DEFAULT NULL,
  `anggota_gerak_bawah` enum('normal','tidak_normal') DEFAULT NULL,
  `kulit` enum('normal','tidak_normal') DEFAULT NULL,
  `pemeriksaan_penunjang` varchar(150) DEFAULT NULL,
  `diagnosa_kerja` varchar(150) DEFAULT NULL,
  `diagnosa_banding` varchar(150) DEFAULT NULL,
  `penatalaksana` varchar(150) DEFAULT NULL,
  `id_dokter` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL,
  `deleted_at` datetime NOT NULL,
  `id_user` int(11) NOT NULL,
  `status` int(11) NOT NULL DEFAULT '1',
  PRIMARY KEY (`id`),
  KEY `id_visit` (`id_visit`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `trx_pemeriksaan_asessment_neonatal_rawat_inap_perawat`
--

DROP TABLE IF EXISTS `trx_pemeriksaan_asessment_neonatal_rawat_inap_perawat`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `trx_pemeriksaan_asessment_neonatal_rawat_inap_perawat` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_visit` int(11) NOT NULL,
  `tgl_input` datetime NOT NULL,
  `jam_input` time NOT NULL,
  `info_dari` varchar(100) NOT NULL,
  `info_nama` varchar(100) NOT NULL,
  `info_hubungan` varchar(100) NOT NULL,
  `keluhan_utama` varchar(100) NOT NULL,
  `ket_riwayat_kehamilan_kesatu` varchar(100) NOT NULL,
  `ket_riwayat_kehamilan_kedua` varchar(100) NOT NULL,
  `ket_riwayat_kehamilan_ketiga` varchar(100) NOT NULL,
  `tgl_pecah_kk` datetime NOT NULL,
  `jam_pecah_kk` time NOT NULL,
  `tgl_lahir` datetime NOT NULL,
  `jam_lahir` time NOT NULL,
  `jns_persalinan` varchar(100) NOT NULL,
  `indikasi` varchar(100) NOT NULL,
  `lama_persalinan` varchar(100) NOT NULL,
  `suhu` int(11) NOT NULL,
  `dj` int(11) NOT NULL,
  `rr` int(11) NOT NULL,
  `spo2` int(11) NOT NULL,
  `bb` int(11) NOT NULL,
  `pb` int(11) NOT NULL,
  `lk` varchar(100) NOT NULL,
  `lila` varchar(100) NOT NULL,
  `ekspresi_wajah` int(11) NOT NULL,
  `tangisan` int(11) NOT NULL,
  `pola_nafas` int(11) NOT NULL,
  `lengan_atas` int(11) NOT NULL,
  `lengan_bawah` int(11) NOT NULL,
  `kesadaran` int(11) NOT NULL,
  `total_score_nyeri` int(11) NOT NULL,
  `kebutuhan_edukasi` enum('ya','tidak') NOT NULL,
  `bahasa_sehari` varchar(100) NOT NULL,
  `hambatan_emosional` enum('ya','tidak') NOT NULL,
  `ket_hambatan_emosional` varchar(100) NOT NULL,
  `keterbatasan_fisik` enum('ya','tidak') NOT NULL,
  `ket_keterbatasan_fisik` varchar(100) NOT NULL,
  `kesediaan_menerima_informasi` enum('ya','tidak') NOT NULL,
  `cara_edukasi` enum('diskusi','konseling','demo','brosur/leaflet') NOT NULL,
  `potensial_kebutuuhan` enum('diagnosa','diet','pengobatan','pelayanan','terapi','pmk','lain_lain') NOT NULL,
  `ket_potensial_kebutuhan` varchar(100) NOT NULL,
  `tahap_terminal` enum('ya','tidak') NOT NULL,
  `rencana_dirawat` enum('ya','tidak') NOT NULL,
  `ket_rencana_dirawat` varchar(100) NOT NULL,
  `pengobatan_lanjutan` enum('ya','tidak') NOT NULL,
  `resiko_tinggi` enum('ya','tidak') NOT NULL,
  `pemantauan_perawatan` enum('ya','tidak') NOT NULL,
  `pemantauan_nutrisi` enum('ya','tidak') NOT NULL,
  `perawatan_luka` enum('ya','tidak') NOT NULL,
  `perawatan_metode_kangguru` enum('ya','tidak') NOT NULL,
  `masalah_keperawatan` varchar(100) NOT NULL,
  `id_perawat` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL,
  `deleted_at` datetime NOT NULL,
  `id_user` int(11) NOT NULL,
  `status` int(11) NOT NULL DEFAULT '1',
  PRIMARY KEY (`id`),
  KEY `id_visit` (`id_visit`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `trx_pemeriksaan_dokumen`
--

DROP TABLE IF EXISTS `trx_pemeriksaan_dokumen`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `trx_pemeriksaan_dokumen` (
  `id_pemeriksaan` int(11) NOT NULL,
  `id_dokumen` int(11) NOT NULL,
  `dokumen` blob,
  `keterangan` varchar(100) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT '0000-00-00 00:00:00' ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY `id_pemeriksaan` (`id_pemeriksaan`,`id_dokumen`),
  CONSTRAINT `trx_pemeriksaan_dokumen_ibfk_1` FOREIGN KEY (`id_pemeriksaan`) REFERENCES `trx_pemeriksaan` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `trx_pemeriksaan_keperawatan`
--

DROP TABLE IF EXISTS `trx_pemeriksaan_keperawatan`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `trx_pemeriksaan_keperawatan` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_visit` int(11) NOT NULL,
  `id_dpjp` int(11) DEFAULT NULL,
  `id_dpjp_umum` int(11) DEFAULT NULL,
  `id_diagnosis_keperawatan` int(11) NOT NULL,
  `id_rencana_tujuan` int(11) NOT NULL,
  `id_rencana_intervensi` int(11) NOT NULL,
  `ket_diagnosis_keperawatan` text NOT NULL,
  `ket_rencana_tujuan` text NOT NULL,
  `ket_rencana_intervensi` text NOT NULL,
  `updated_at` datetime NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `deleted_at` datetime NOT NULL,
  `status` int(11) NOT NULL DEFAULT '1',
  `id_user` int(11) NOT NULL,
  `id_masalah_keperawatan` int(11) NOT NULL,
  `waktu_selesai_general_asesmen` datetime DEFAULT NULL,
  `alat_iv_chateter` enum('ya','tidak') DEFAULT 'tidak',
  `alat_ngt` enum('ya','tidak') DEFAULT 'tidak',
  `alat_dc` enum('ya','tidak') DEFAULT 'tidak',
  `alat_lain` enum('ya','tidak') DEFAULT 'tidak',
  `ukuran_alat_iv_chateter` float DEFAULT NULL,
  `ukuran_alat_ngt` float DEFAULT NULL,
  `ukuran_alat_dc` float DEFAULT NULL,
  `lokasi_alat_iv_chateter` varchar(255) DEFAULT NULL,
  `lokasi_alat_ngt` varchar(255) DEFAULT NULL,
  `lokasi_alat_dc` varchar(255) DEFAULT NULL,
  `pemasangan_alat_iv_chateter` varchar(255) DEFAULT NULL,
  `pemasangan_alat_ngt` varchar(255) DEFAULT NULL,
  `pemasangan_alat_dc` varchar(255) DEFAULT NULL,
  `ket_alat_lain` text,
  `tanggal_alat_iv_chateter` date DEFAULT NULL,
  `tanggal_alat_ngt` date DEFAULT NULL,
  `tanggal_alat_dc` date DEFAULT NULL,
  `implementasi` text,
  PRIMARY KEY (`id`),
  KEY `id_visit` (`id_visit`) USING BTREE,
  KEY `id_dpjp` (`id_dpjp`) USING BTREE,
  KEY `id_dpjp_umum` (`id_dpjp_umum`) USING BTREE
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `trx_pemeriksaan_non_klinis`
--

DROP TABLE IF EXISTS `trx_pemeriksaan_non_klinis`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `trx_pemeriksaan_non_klinis` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_visit` int(11) NOT NULL,
  `status_psikologis` enum('tenang','cemas','marah','depresi') NOT NULL,
  `updated_at` datetime NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `deleted_at` datetime NOT NULL,
  `status` int(11) NOT NULL DEFAULT '1',
  `id_user` int(11) NOT NULL,
  `penglihatan` enum('normal','kabur','kacamata','lensa kontak') NOT NULL,
  `penciuman` enum('normal','tidak') NOT NULL,
  `pendengaran` enum('normal','tuli','alat bantu') NOT NULL,
  `kognitif` enum('orientasi penuh','bingung','pelupa','tidak dapat dimengerti') NOT NULL,
  `aktivitas_sehari` enum('mandiri','bantuan minimal','bantuan sebagian','ketergantungan total') NOT NULL,
  `berjalan` enum('tidak ada kesulitan','perlu bantuan','sering jatuh','kelumpuhan') NOT NULL,
  `pola_tidur` enum('normal','sering terbangun','insomnia') NOT NULL,
  `menstruasi` enum('normal','tidak teratur','menopause','lain-lain') NOT NULL,
  `ket_lain_menstruasi` text NOT NULL,
  `hamil` enum('ya','tidak') NOT NULL,
  `tanggal_terakhir_menstruasi` varchar(45) NOT NULL,
  `gangguan_reproduksi` enum('tidak','ya') NOT NULL,
  `ket_gangguan_reproduksi` text NOT NULL,
  `prostat` enum('tidak ada masalah','ada masalah') NOT NULL,
  `ket_prostat` text NOT NULL,
  `status_mental` enum('sadar penuh','gelisah','bingung','disorientasi') NOT NULL,
  `restrain` enum('tidak','ya') NOT NULL,
  `tinggal_dengan` enum('sendiri','orang tua','suami/istri','lainnya') NOT NULL,
  `kondisi_tempat_tinggal` enum('ya','tidak') NOT NULL,
  `ket_kondisi_tempat_tinggal` text NOT NULL,
  `curiga_penganiayaan` enum('ya','tidak') NOT NULL,
  `risiko_bunuh_diri` enum('ya','tidak') NOT NULL,
  `kebiasaan_teratur_beribadah` enum('ya','tidak') NOT NULL,
  `nilai_pribadi` enum('tidak','ada') NOT NULL,
  `perawatan_dilakukan` enum('L','P') NOT NULL,
  `menolak_perawatan` enum('tidak','ya') NOT NULL,
  `hari_menolak_perawatan` varchar(45) NOT NULL,
  `makanan_dipantang` enum('tidak','ya') NOT NULL,
  `ket_makanan_dipantang` text NOT NULL,
  `bahasa_harian` enum('indonesia','daerah','isyarat','lainnya') NOT NULL,
  `ket_bahasa_harian` text NOT NULL,
  `penerjemah` enum('ya','tidak') NOT NULL,
  `nilai_budaya` enum('modern','moderat','tradisional') NOT NULL,
  `gaya_pembelajaran` enum('visual','audio','kinestetik') NOT NULL,
  `literasi_kesehatan` enum('baik','cukup','kurang') NOT NULL,
  `kesediaan_menerima_informasi` enum('ya','tidak') NOT NULL,
  `ket_tinggal_dengan` text NOT NULL,
  `gender` enum('L','P') NOT NULL,
  `dukungan_keluarga` enum('ada','tidak') DEFAULT NULL,
  `masalah_pemulangan_pasien` enum('ya','tidak') DEFAULT NULL,
  `hasil_masalah_pemulangan` varchar(50) DEFAULT NULL,
  `kebutuhan_perencanaan_pulang` text,
  `ket_kebutuhan_perencanaan_pulang_lain` text,
  `aktivasi_case_manager` enum('ya','tidak') DEFAULT 'tidak',
  PRIMARY KEY (`id`),
  KEY `id_visit` (`id_visit`) USING BTREE
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `trx_pemeriksaan_obgins_dokter`
--

DROP TABLE IF EXISTS `trx_pemeriksaan_obgins_dokter`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `trx_pemeriksaan_obgins_dokter` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_visit` int(11) DEFAULT NULL,
  `id_dokter` int(11) DEFAULT NULL,
  `tanggal_input` datetime NOT NULL,
  `waktu_input` time NOT NULL,
  `keluhan_utama` text,
  `anamnesa_subjektif` text NOT NULL,
  `jns_anamnesa` enum('autoanamnesa','alloanamnesa') NOT NULL,
  `info_nama` varchar(100) DEFAULT NULL,
  `info_hubungan` varchar(100) DEFAULT NULL,
  `riwayat_penyakit` varchar(100) DEFAULT NULL,
  `obat_yg_dikonsumsi` varchar(100) DEFAULT NULL,
  `hasil_pemeriksaan_penunjang` text NOT NULL,
  `kondisi_umum` enum('baik','tampak_sakit','sesak','pucat','lemah','kejang','lainnya') DEFAULT NULL,
  `ket_kondisi_umum` text NOT NULL,
  `sistem_kardiorespirasi` text NOT NULL,
  `status_lokalis` text NOT NULL,
  `informasi_tambahan` text NOT NULL,
  `diagnosa_kerja` text NOT NULL,
  `diagnosa_banding` text NOT NULL,
  `intruksi_awal_dokter` text NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL,
  `deleted_at` datetime NOT NULL,
  `id_user` int(11) NOT NULL,
  `status` int(11) DEFAULT '1',
  `subjektif` text,
  `objektif` text,
  `asesmen` text,
  `planing` text,
  `instruksi_ppa` text,
  PRIMARY KEY (`id`),
  KEY `id_visit` (`id_visit`) USING BTREE,
  KEY `id_dokter` (`id_dokter`) USING BTREE
) ENGINE=InnoDB AUTO_INCREMENT=29643 DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `trx_pemeriksaan_obgins_dokter_igd`
--

DROP TABLE IF EXISTS `trx_pemeriksaan_obgins_dokter_igd`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `trx_pemeriksaan_obgins_dokter_igd` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_visit` int(11) NOT NULL,
  `tanggal_input` datetime NOT NULL,
  `waktu_input` time NOT NULL,
  `riwayat_kesehatan_sekarang` varchar(150) NOT NULL,
  `riwayat_dahulu` enum('ya','tidak') NOT NULL,
  `riwayat_kesehatan_dahulu` varchar(150) NOT NULL,
  `riwayat_alergi` varchar(150) NOT NULL,
  `reaksi` varchar(150) NOT NULL,
  `keadaan_umum` varchar(150) NOT NULL,
  `kesadaran` varchar(150) NOT NULL,
  `gcs` varchar(150) NOT NULL,
  `tekanan_darah` int(11) NOT NULL,
  `nadi` int(11) NOT NULL,
  `suhu` int(11) NOT NULL,
  `rr` int(11) NOT NULL,
  `berat_badan` int(11) NOT NULL,
  `tinggi_badan` int(11) NOT NULL,
  `status_gizi` varchar(150) NOT NULL,
  `pemeriksaan_fisik` varchar(150) NOT NULL,
  `periksa_luar` varchar(150) NOT NULL,
  `inspekulo` varchar(150) NOT NULL,
  `pemeriksaan_dalam` varchar(150) NOT NULL,
  `pemeriksaan_penunjang` varchar(150) NOT NULL,
  `diagnosa_medis` varchar(150) NOT NULL,
  `diagnosa_banding` varchar(150) NOT NULL,
  `diagnosa_kebidanan` varchar(150) NOT NULL,
  `target_terukur` varchar(150) NOT NULL,
  `penatalaksanaan` varchar(150) NOT NULL,
  `konsultasi` varchar(150) NOT NULL,
  `kondisi_saat_pulang` enum('membaik','tetap','memburuk','meninggal_dunia','doa') NOT NULL,
  `waktu_pulang` datetime NOT NULL,
  `dipulangkan` varchar(150) NOT NULL,
  `klinik_lanjut` varchar(150) NOT NULL,
  `diranap` varchar(150) NOT NULL,
  `unit_perawatan` varchar(150) NOT NULL,
  `menolak_rawat` varchar(150) NOT NULL,
  `ket_permintaan` varchar(150) NOT NULL,
  `ket_alasan_menolak` varchar(150) NOT NULL,
  `dirujuk` varchar(150) NOT NULL,
  `ket_dirujuk_ke` varchar(150) NOT NULL,
  `transportasi` varchar(150) NOT NULL,
  `petugas` varchar(150) NOT NULL,
  `waktu_keluar` datetime NOT NULL,
  `penerima_informasi_pasien` varchar(150) DEFAULT NULL,
  `id_dokter` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL,
  `deleted_at` datetime NOT NULL,
  `id_user` int(11) NOT NULL,
  `status` int(11) NOT NULL DEFAULT '1',
  PRIMARY KEY (`id`),
  KEY `id_visit` (`id_visit`) USING BTREE
) ENGINE=InnoDB AUTO_INCREMENT=1398 DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `trx_pemeriksaan_obgins_perawat`
--

DROP TABLE IF EXISTS `trx_pemeriksaan_obgins_perawat`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `trx_pemeriksaan_obgins_perawat` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_visit` int(11) DEFAULT NULL,
  `id_pegawai` int(11) DEFAULT NULL,
  `tanggal_input` datetime NOT NULL,
  `waktu_input` time NOT NULL,
  `keluhan_utama` text,
  `jns_anamnesa` enum('autoanamnesa','alloanamnesa') NOT NULL,
  `info_nama` varchar(100) DEFAULT NULL,
  `info_hubungan` varchar(100) DEFAULT NULL,
  `menarche` int(11) DEFAULT NULL,
  `siklus` int(11) DEFAULT NULL,
  `jns_siklus` enum('teratur','tdk_teratur') NOT NULL,
  `lama` int(11) DEFAULT NULL,
  `volume` int(11) DEFAULT NULL,
  `keluhan_saat_haid` enum('tidak','ya') NOT NULL,
  `ket_keluhan_saat_haid` text NOT NULL,
  `riwayat_kb` enum('tidak','ya') NOT NULL,
  `ket_riwayat_kb` text NOT NULL,
  `lama_pemakaian_kb` int(11) DEFAULT NULL,
  `satuan_pemakian_kb` enum('hari','bulan','tahun') NOT NULL,
  `riwayat_ginekologi` enum('tidak','ya') NOT NULL,
  `rwyt_hamil` enum('hamil','tdk_hamil') NOT NULL,
  `kehamilan_ke` int(11) DEFAULT NULL,
  `hpht` varchar(100) DEFAULT NULL,
  `taksiran_persalinan` varchar(100) DEFAULT NULL,
  `usia_kehamilan` int(11) DEFAULT NULL,
  `anc` enum('tidak','ya') NOT NULL,
  `ket_anc` enum('dokter_kandungan','bidan','dokter_umum') NOT NULL,
  `tfu` varchar(100) DEFAULT NULL,
  `tbj` varchar(100) DEFAULT NULL,
  `djj` varchar(100) DEFAULT NULL,
  `jns_djj` enum('teratur','tidak_teratur') NOT NULL,
  `his` varchar(100) DEFAULT NULL,
  `jns_letak` enum('memanjang','melintang','oblique') NOT NULL,
  `jns_peresentasi_janin` enum('kepala','bokong','lainnya') NOT NULL,
  `ket_peresentasi_janin` text NOT NULL,
  `jns_posisi_janin` enum('puki','puka') NOT NULL,
  `jns_luka_operasi` enum('tidak','ya') NOT NULL,
  `ket_lokasi_operasi` text NOT NULL,
  `diastesus_rektus_abdominal` text NOT NULL,
  `pemeriksaan_dalam` varchar(100) DEFAULT NULL,
  `pengeluaran_pervaginam` varchar(100) DEFAULT NULL,
  `jml_pendarahan` int(11) DEFAULT NULL,
  `jns_perineum` enum('utuh','ruptur','heacting') DEFAULT NULL,
  `hamil_muda` enum('mual','muntah','pendarahan','lain-lain') DEFAULT NULL,
  `ket_hamil_muda` text,
  `hamil_tua` enum('pusing','sakit_kepala','pendarahan','lain-lain') DEFAULT NULL,
  `ket_hamil_tua` text,
  `jml_g` int(11) DEFAULT NULL,
  `jml_p` int(11) DEFAULT NULL,
  `jml_a` int(11) DEFAULT NULL,
  `jml_rwyt_hdp` int(11) DEFAULT NULL,
  `waktu_partus` datetime DEFAULT NULL,
  `umur_hamil` int(11) DEFAULT NULL,
  `satuan_umur_hamil` enum('hari','bulan') DEFAULT NULL,
  `jns_persalinan` varchar(100) DEFAULT NULL,
  `anak_kel` varchar(100) DEFAULT NULL,
  `tempat_partus` varchar(100) DEFAULT NULL,
  `ket_riwayat_ginekologi` varchar(100) DEFAULT NULL,
  `penolong_persalinan` varchar(100) DEFAULT NULL,
  `penyulit` varchar(100) DEFAULT NULL,
  `keadaan_anak` varchar(100) DEFAULT NULL,
  `status_perkawinan` enum('ya','tidak') DEFAULT NULL,
  `umur_perkawinan` datetime DEFAULT NULL,
  `suami_i` datetime DEFAULT NULL,
  `suami_ii` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL,
  `deleted_at` datetime NOT NULL,
  `id_user` int(11) NOT NULL,
  `status` int(11) DEFAULT '1',
  PRIMARY KEY (`id`),
  KEY `id_visit` (`id_visit`) USING BTREE,
  KEY `id_pegawai` (`id_pegawai`) USING BTREE
) ENGINE=InnoDB AUTO_INCREMENT=5214 DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `trx_pemeriksaan_obgins_perawat_igd`
--

DROP TABLE IF EXISTS `trx_pemeriksaan_obgins_perawat_igd`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `trx_pemeriksaan_obgins_perawat_igd` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_visit` int(11) NOT NULL,
  `id_pegawai` int(11) NOT NULL,
  `tanggal_input` datetime NOT NULL,
  `waktu_input` time NOT NULL,
  `keluhan_utama` text NOT NULL,
  `jns_anamnesa` enum('autoanamnesa','alloanamnesa') NOT NULL,
  `info_nama` varchar(100) DEFAULT NULL,
  `info_hubungan` varchar(100) DEFAULT NULL,
  `pengantar` varchar(100) DEFAULT NULL,
  `info_berkas` varchar(100) DEFAULT NULL,
  `menarche` int(11) DEFAULT NULL,
  `siklus` int(11) DEFAULT NULL,
  `jns_siklus` enum('teratur','tdk_teratur') NOT NULL,
  `pernikahan_ke` int(11) DEFAULT NULL,
  `lama_pernikahan` int(11) DEFAULT NULL,
  `keluhan_saat_haid` enum('tidak','ya') NOT NULL,
  `ket_keluhan_saat_haid` text NOT NULL,
  `jml_g` int(11) DEFAULT NULL,
  `jml_p` int(11) DEFAULT NULL,
  `jml_a` int(11) DEFAULT NULL,
  `jml_rwyt_hdp` int(11) DEFAULT NULL,
  `rwyt_hamil` varchar(100) DEFAULT NULL,
  `kehamilan_ke` int(11) DEFAULT NULL,
  `hpht` datetime DEFAULT NULL,
  `taksiran_persalinan` datetime DEFAULT NULL,
  `usia_kehamilan` varchar(100) DEFAULT NULL,
  `anc` enum('tidak','ya') NOT NULL,
  `ket_anc` enum('dokter_kandungan','bidan','dokter_umum') NOT NULL,
  `riwayat_penyakit` text,
  `riwayat_penyakit_keluarga` enum('Hipertensi','Jantung','Paru','DM','Ginjal') NOT NULL,
  `ket_riwayat_penyakit_keluarga` text,
  `riwayat_kb` enum('tidak','ya') NOT NULL,
  `ket_riwayat_kb` text NOT NULL,
  `lama_pemakaian_kb` int(11) DEFAULT NULL,
  `satuan_pemakian_kb` enum('hari','bulan','tahun') NOT NULL,
  `jenis_kb` varchar(255) DEFAULT NULL,
  `jml_anak_yg_diinginkan` int(11) DEFAULT NULL,
  `pola_makan` varchar(100) DEFAULT NULL,
  `jenis_makanan` varchar(100) DEFAULT NULL,
  `makan_terakhir` varchar(100) DEFAULT NULL,
  `pola_minum` varchar(100) DEFAULT NULL,
  `jenis_minuman` varchar(100) DEFAULT NULL,
  `minum_terakhir` varchar(100) DEFAULT NULL,
  `pola_eliminasi_bak` varchar(100) DEFAULT NULL,
  `warna_bak` varchar(100) DEFAULT NULL,
  `bak_terakhir` varchar(100) DEFAULT NULL,
  `pola_eliminasi_bab` varchar(100) DEFAULT NULL,
  `konsistensi` varchar(100) DEFAULT NULL,
  `bab_terakhir` varchar(100) DEFAULT NULL,
  `pola_istirahat` varchar(100) DEFAULT NULL,
  `sosial_support` enum('suami','orang_tua','mertua','keluarga_inti') DEFAULT NULL,
  `perasaan_menghadapi_persalinan` text NOT NULL,
  `tidur_terakhir` varchar(100) DEFAULT NULL,
  `kebiasaan_hidup` enum('tidak','ya') DEFAULT NULL,
  `ket_kebiasaan_hidup` enum('merokok','alkohol','jamu') DEFAULT NULL,
  `bahasa_sehari_hari` text,
  `hambatan_emosional` enum('ya','tidak') DEFAULT NULL,
  `ket_hambatan_emosional` text,
  `keterbatasan_fisik` enum('ya','tidak') DEFAULT NULL,
  `ket_keterbatasan_fisik` text,
  `ket_cara_edukasi` text,
  `cara_edukasi` enum('diskusi','konseling','demonstrasi') DEFAULT NULL,
  `potensial_kebutuhan_edukasi` enum('proses_penyakit_diagnosa','diet_&_nutrisi','pengobatan','pelayanan_keperawatan','terapi_atau_obat','lain_lain') DEFAULT NULL,
  `asupan_makan_berkurang` enum('ya','tidak') DEFAULT NULL,
  `ket_gangguan_metabolisme` text,
  `pertambahan_berat_badan` enum('ya','tidak') DEFAULT NULL,
  `gangguan_metabolisme` enum('ya','tidak') DEFAULT NULL,
  `nilai_hb` enum('ya','tidak') DEFAULT NULL,
  `total_parameter_ya` int(11) DEFAULT NULL,
  `total_parameter_tidak` int(11) DEFAULT NULL,
  `riwayat_jatuh` int(11) DEFAULT NULL,
  `diagnosa_sekunder` int(11) DEFAULT NULL,
  `alat_bantu` int(11) DEFAULT NULL,
  `pengencer_darah` int(11) DEFAULT NULL,
  `gaya_berjalan` int(11) DEFAULT NULL,
  `status_mental` int(11) DEFAULT NULL,
  `kategori_resiko` varchar(100) DEFAULT NULL,
  `nilai_kategori_resiko` varchar(100) DEFAULT NULL,
  `keluhan_nyeri` enum('ya','tidak') DEFAULT NULL,
  `skala_nyeri` varchar(100) DEFAULT NULL,
  `nyeri_berpindah` enum('ya','tidak') DEFAULT NULL,
  `lama_nyeri` enum('akut','kronik') DEFAULT NULL,
  `seberapa_sering` enum('satu','tiga','krng_30_mnt','lbh_30_mnt') DEFAULT NULL,
  `rasa_nyeri` enum('tajam','nyeri_tumpul','seperti_dibakar','seperti_ditusuk','seperti_dipukul','seperti_kram','seperti_berdenyut','seperti_ditikam') DEFAULT NULL,
  `nyeri_berkurang` enum('kompres','aktifitas') DEFAULT NULL,
  `keadaan_umum` varchar(150) DEFAULT NULL,
  `kesadaran` varchar(150) DEFAULT NULL,
  `tensi` int(11) DEFAULT NULL,
  `nadi` int(11) DEFAULT NULL,
  `suhu` int(11) DEFAULT NULL,
  `pernafasan` int(11) DEFAULT NULL,
  `skor_e` int(11) DEFAULT NULL,
  `skor_m` int(11) DEFAULT NULL,
  `skor_v` int(11) DEFAULT NULL,
  `wajah` varchar(150) DEFAULT NULL,
  `mata` varchar(150) DEFAULT NULL,
  `telinga` varchar(150) DEFAULT NULL,
  `gusi` varchar(150) DEFAULT NULL,
  `payudara` varchar(150) DEFAULT NULL,
  `ekstremitas` varchar(150) DEFAULT NULL,
  `bekas_operasi` varchar(150) DEFAULT NULL,
  `palpasi` varchar(150) DEFAULT NULL,
  `tfu` varchar(150) DEFAULT NULL,
  `gerakan_janin` varchar(150) DEFAULT NULL,
  `kontraksi_uterus` varchar(150) DEFAULT NULL,
  `leopold_i` varchar(150) DEFAULT NULL,
  `leopold_ii` varchar(150) DEFAULT NULL,
  `leopold_iii` varchar(150) DEFAULT NULL,
  `leopold_iv` varchar(150) DEFAULT NULL,
  `leopold_v` varchar(100) DEFAULT NULL,
  `genetalia_eksterna` varchar(100) DEFAULT NULL,
  `anus_dan_rectum` varchar(150) DEFAULT NULL,
  `pemeriksaan_dalam` varchar(150) DEFAULT NULL,
  `cara_datang` varchar(150) DEFAULT NULL,
  `perjalanan_penyakit_sekarang` varchar(150) DEFAULT NULL,
  `assassment` varchar(150) DEFAULT NULL,
  `planning` varchar(150) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL,
  `deleted_at` datetime NOT NULL,
  `id_user` int(11) NOT NULL,
  `status` int(11) NOT NULL DEFAULT '1',
  PRIMARY KEY (`id`),
  KEY `id_visit` (`id_visit`) USING BTREE,
  KEY `id_pegawai` (`id_pegawai`) USING BTREE
) ENGINE=InnoDB AUTO_INCREMENT=750 DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `trx_pemeriksaan_objektif`
--

DROP TABLE IF EXISTS `trx_pemeriksaan_objektif`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `trx_pemeriksaan_objektif` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_visit` int(11) NOT NULL,
  `tfu` varchar(100) NOT NULL,
  `tbj` varchar(100) NOT NULL,
  `djj` varchar(100) NOT NULL,
  `jns_djj` enum('teratur','tidak teratur') NOT NULL,
  `his` varchar(100) NOT NULL,
  `jns_letak` enum('memanjang','melintang','oblique') NOT NULL,
  `jns_peresentasi_janin` enum('kepala','bokong','lainnya') NOT NULL,
  `ket_peresentasi_janin` text,
  `jns_posisi_janin` enum('puki','puka') NOT NULL,
  `jns_luka_operasi` enum('tidak','ya') NOT NULL,
  `ket_lokasi_operasi` text,
  `diastesus_rektus_abdominal` varchar(100) DEFAULT NULL,
  `pemeriksaan_dalam` varchar(100) DEFAULT NULL,
  `pengeluaran_pervaginam` varchar(100) DEFAULT NULL,
  `jml_pendarahan` varchar(100) DEFAULT NULL,
  `jns_perineum` enum('utuh','ruptur','heacting') NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL,
  `deleted_at` datetime NOT NULL,
  `id_user` int(11) NOT NULL,
  `status` int(11) NOT NULL DEFAULT '1',
  PRIMARY KEY (`id`),
  KEY `id_visit` (`id_visit`)
) ENGINE=InnoDB AUTO_INCREMENT=6787 DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `trx_pemeriksaan_obsteri_bidan`
--

DROP TABLE IF EXISTS `trx_pemeriksaan_obsteri_bidan`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `trx_pemeriksaan_obsteri_bidan` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_visit` int(11) DEFAULT NULL,
  `status` int(11) DEFAULT '1',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `id_visit` (`id_visit`) USING BTREE
) ENGINE=InnoDB DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `trx_pemeriksaan_obsteri_dokter`
--

DROP TABLE IF EXISTS `trx_pemeriksaan_obsteri_dokter`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `trx_pemeriksaan_obsteri_dokter` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_visit` int(11) DEFAULT NULL,
  `status` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `id_visit` (`id_visit`) USING BTREE
) ENGINE=InnoDB DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `trx_pendaftaran_online`
--

DROP TABLE IF EXISTS `trx_pendaftaran_online`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `trx_pendaftaran_online` (
  `id_dokter` int(11) DEFAULT NULL,
  `status` enum('booking','selesai','batal','konfirmasi','admisi') DEFAULT NULL,
  `jam` time DEFAULT NULL,
  `tanggal` date DEFAULT NULL,
  `id_pasien` int(11) DEFAULT NULL,
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `no_antrian` varchar(5) DEFAULT NULL,
  `created_at` datetime NOT NULL,
  `updated_at` datetime DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `user_id` int(11) DEFAULT NULL,
  `id_poliklinik` int(11) DEFAULT NULL,
  `id_user` int(11) DEFAULT NULL,
  `id_trx_antrian` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `id_dokter` (`id_dokter`),
  KEY `id_pasien` (`id_pasien`),
  KEY `id_poliklinik` (`id_poliklinik`),
  KEY `id_trx_antrian` (`id_trx_antrian`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `trx_pengajuan`
--

DROP TABLE IF EXISTS `trx_pengajuan`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `trx_pengajuan` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `noPengajuan` varchar(45) DEFAULT NULL,
  `tglSep` datetime DEFAULT NULL,
  `noKartu` varchar(255) DEFAULT NULL,
  `jnsPelayanan` int(11) DEFAULT NULL,
  `jnsPengajuan` int(11) DEFAULT NULL,
  `keterangan` text,
  `id_user` int(11) DEFAULT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated-at` datetime DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `status_pengajuan` enum('pengajuan','aprove') DEFAULT NULL,
  `status` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `trx_pengawasan_pemulihan`
--

DROP TABLE IF EXISTS `trx_pengawasan_pemulihan`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `trx_pengawasan_pemulihan` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_visit` int(11) DEFAULT NULL,
  `catatan_tambahan` text,
  `aktifitas_motorik_dewasa` int(11) DEFAULT '0',
  `aktifitas_motorik_anak` int(11) DEFAULT '0',
  `aktifitas_motorik_masuk` int(11) DEFAULT '0',
  `aktifitas_motorik_keluar` int(11) DEFAULT '0',
  `pernafasan_dewasa` int(11) DEFAULT '0',
  `pernafasan_anak` int(11) DEFAULT '0',
  `pernafasan_masuk` int(11) DEFAULT '0',
  `pernafasan_keluar` int(11) DEFAULT '0',
  `tekanan_darah_dewasa` int(11) DEFAULT '0',
  `tekanan_darah_anak` int(11) DEFAULT '0',
  `tekanan_darah_masuk` int(11) DEFAULT '0',
  `tekanan_darah_keluar` int(11) DEFAULT '0',
  `kesadaran_dewasa` int(11) DEFAULT '0',
  `kesadaran_anak` int(11) DEFAULT '0',
  `kesadaran_masuk` int(11) DEFAULT '0',
  `kesadaran_keluar` int(11) DEFAULT '0',
  `warna_kulit_dewasa` int(11) DEFAULT '0',
  `warna_kulit_anak` int(11) DEFAULT '0',
  `warna_kulit_masuk` int(11) DEFAULT '0',
  `warna_kulit_keluar` int(11) DEFAULT '0',
  `mual_muntah_dewasa` int(11) DEFAULT '0',
  `mual_muntah_anak` int(11) DEFAULT '0',
  `mual_muntah_masuk` int(11) DEFAULT '0',
  `mual_muntah_keluar` int(11) DEFAULT '0',
  `pendarahan_dewasa` int(11) DEFAULT '0',
  `pendarahan_anak` int(11) DEFAULT '0',
  `pendarahan_masuk` int(11) DEFAULT '0',
  `pendarahan_keluar` int(11) DEFAULT '0',
  `totalMasuk` int(11) DEFAULT NULL,
  `totalKeluar` int(11) DEFAULT NULL,
  `bromage_score` int(11) DEFAULT NULL,
  `keterangan_lain` text,
  `tanggal_transaksi` datetime DEFAULT NULL,
  `jam_masuk` time DEFAULT NULL,
  `jam_keluar` time DEFAULT NULL,
  `id_dpjp` int(11) DEFAULT NULL,
  `info_keluar_ruang` enum('ruangan','icu') DEFAULT NULL,
  `id_perawat_ruang_pemulihan` int(11) DEFAULT NULL,
  `id_perawat_bangsal` int(11) DEFAULT NULL,
  `id_dokter_ruang_pemulihan` int(11) DEFAULT NULL,
  `id_bed` int(11) DEFAULT NULL,
  `status` int(11) DEFAULT '1',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `id_user` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `id_visit` (`id_visit`),
  KEY `id_dpjp` (`id_dpjp`),
  KEY `id_perawat_ruang_pemulihan` (`id_perawat_ruang_pemulihan`),
  KEY `id_perawat_bangsal` (`id_perawat_bangsal`),
  KEY `id_dokter_ruang_pemulihan` (`id_perawat_ruang_pemulihan`),
  KEY `id_bed` (`id_bed`)
) ENGINE=InnoDB AUTO_INCREMENT=53 DEFAULT CHARSET=armscii8;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `trx_pengkajian`
--

DROP TABLE IF EXISTS `trx_pengkajian`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `trx_pengkajian` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_visit` int(11) NOT NULL,
  `pasien_mengatakan` varchar(100) NOT NULL,
  `data_objektif_ku` varchar(100) NOT NULL,
  `data_objektif_kesadaran` varchar(100) NOT NULL,
  `data_objektif_doran` varchar(100) NOT NULL,
  `data_objektif_teknus` varchar(100) NOT NULL,
  `data_objektif_perjol` varchar(100) NOT NULL,
  `data_objektif_vulka` varchar(100) NOT NULL,
  `data_objektif_djj` varchar(100) NOT NULL,
  `data_objektif_his` varchar(100) NOT NULL,
  `data_objektif_vt` varchar(100) NOT NULL,
  `kontraksi_uterus` varchar(100) NOT NULL,
  `data_objektif_tfu` varchar(100) NOT NULL,
  `data_objektif_inspeksi` varchar(100) NOT NULL,
  `laserasi` varchar(100) NOT NULL,
  `data_objektif_ppv` varchar(100) DEFAULT NULL,
  `plasenta` varchar(100) DEFAULT NULL,
  `data_objektif_diameter_plasenta` varchar(100) DEFAULT NULL,
  `data_objektif_panjang_tali_pusat` varchar(100) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL,
  `deleted_at` datetime NOT NULL,
  `id_user` int(11) NOT NULL,
  `status` int(11) NOT NULL DEFAULT '1',
  `jenis_kala` enum('1','2','3','4') DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `id_visit` (`id_visit`)
) ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `trx_pengkajian_sosial_psikologis`
--

DROP TABLE IF EXISTS `trx_pengkajian_sosial_psikologis`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `trx_pengkajian_sosial_psikologis` (
  `id_trx_bed` int(11) NOT NULL,
  `id_user` int(11) NOT NULL,
  `kondisi_psikologis` text NOT NULL,
  `riwayat_gangguan_jiwa` tinyint(1) DEFAULT NULL,
  `riwayat_keluarga_gangguan_jiwa` varchar(100) NOT NULL,
  `perilaku` text NOT NULL,
  `tinggal_dengan` varchar(100) NOT NULL,
  `curiga_penganiyaan_penelantaran` tinyint(1) DEFAULT NULL,
  `kegiatan_ibadah` varchar(100) NOT NULL,
  `nilai_nilai_yang_bertentangan_dengan_kebutuhan_kesehatan` text NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY `id_trx_bed` (`id_trx_bed`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `trx_penilaian_fisik`
--

DROP TABLE IF EXISTS `trx_penilaian_fisik`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `trx_penilaian_fisik` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_trx_bed` int(11) NOT NULL,
  `id_user` int(11) NOT NULL,
  `pernafasan` varchar(100) NOT NULL,
  `penglihatan` varchar(100) NOT NULL,
  `pendengaran` varchar(100) NOT NULL,
  `mulut` varchar(100) NOT NULL,
  `refleks_menelan` varchar(100) NOT NULL,
  `bicara` varchar(100) NOT NULL,
  `luka` varchar(100) NOT NULL,
  `defekasi` varchar(100) NOT NULL,
  `miksi` varchar(100) NOT NULL,
  `gastrointestinal` varchar(100) DEFAULT NULL,
  `pola_tidur` varchar(100) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `status` int(11) NOT NULL DEFAULT '1',
  `deskripsi` text,
  PRIMARY KEY (`id`),
  KEY `id_trx_bed` (`id_trx_bed`) USING BTREE,
  CONSTRAINT `trx_penilaian_fisik_ibfk_1` FOREIGN KEY (`id_trx_bed`) REFERENCES `trx_bed` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=4613 DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `trx_perencanaan_pemulangan`
--

DROP TABLE IF EXISTS `trx_perencanaan_pemulangan`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `trx_perencanaan_pemulangan` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_visit` int(11) DEFAULT NULL,
  `rencana_tanggal_keluar` date DEFAULT NULL,
  `rencana_jam_keluar` time DEFAULT NULL,
  `diagnosa_masuk` varchar(255) DEFAULT NULL,
  `screening_usia_lanjut` enum('1','0') DEFAULT '0',
  `screening_hambatan_mobilisasi` enum('1','0') DEFAULT '0',
  `screening_perawatan_berkelanjutan` enum('1','0') DEFAULT '0',
  `screening_tergantung_aktivitas_harian` enum('1','0') DEFAULT '0',
  `perawatan_keluarga_caregiver` enum('1','0') DEFAULT '0',
  `perawatan_dinas_sosial` enum('1','0') DEFAULT '0',
  `perawatan_lain` enum('1','0') DEFAULT '0',
  `perawatan_lain_keterangan` varchar(255) DEFAULT NULL,
  `penanggung_jawab_nama` varchar(255) DEFAULT NULL,
  `penanggung_jawab_no_hp` varchar(255) DEFAULT NULL,
  `penanggung_jawab_hubungan` varchar(255) DEFAULT NULL,
  `transport_ambulance` enum('1','0') DEFAULT '0',
  `transport_kendaraan_pribadi` enum('1','0') DEFAULT '0',
  `transport_lain` enum('1','0') DEFAULT '0',
  `transport_lain_keterangan` varchar(255) DEFAULT NULL,
  `diet_khusus` varchar(255) DEFAULT NULL,
  `alat_oksigen_portable` enum('1','0') DEFAULT '0',
  `alat_tracheostomi` enum('1','0') DEFAULT '0',
  `alat_d_kateter` enum('1','0') DEFAULT '0',
  `alat_ngt` enum('1','0') DEFAULT '0',
  `bantuan_kursi_roda` enum('1','0') DEFAULT '0',
  `bantuan_tongkat` enum('1','0') DEFAULT '0',
  `edukasi_balutan` enum('1','0') DEFAULT '0',
  `edukasi_hindari_beban` enum('1','0') DEFAULT '0',
  `edukasi_jangan_menyetir` enum('1','0') DEFAULT '0',
  `edukasi_cek_laboratorium` enum('1','0') DEFAULT '0',
  `edukasi_batasi_tangga` enum('1','0') DEFAULT '0',
  `edukasi_batasi_aktivitas` enum('1','0') DEFAULT '0',
  `edukasi_keluhan_segera_ke_rs` enum('1','0') DEFAULT '0',
  `edukasi_perawatan_lanjutan` enum('1','0') DEFAULT '0',
  `diberikan_obat` enum('1','0') DEFAULT '0',
  `diberikan_peralatan_pribadi` enum('1','0') DEFAULT '0',
  `diberikan_resep` enum('1','0') DEFAULT '0',
  `diberikan_hasil_penunjang` enum('1','0') DEFAULT '0',
  `hasil_penunjang` varchar(255) DEFAULT NULL,
  `kontrol_id_dokter` int(11) DEFAULT NULL,
  `kontrol_tanggal` varchar(255) DEFAULT NULL,
  `risiko_rumah_ventilasi` enum('1','0') DEFAULT '0',
  `risiko_rumah_pencahayaan` enum('1','0') DEFAULT '0',
  `risiko_rumah_kamar_mandi` enum('1','0') DEFAULT '0',
  `risiko_rumah_lain` varchar(255) DEFAULT NULL,
  `kondisi_kesadaran` varchar(255) DEFAULT NULL,
  `kondisi_keadaan_umum` varchar(255) DEFAULT NULL,
  `kondisi_tekanan_darah` varchar(255) DEFAULT NULL,
  `kondisi_nadi` varchar(255) DEFAULT NULL,
  `kondisi_rr` varchar(255) DEFAULT NULL,
  `kondisi_suhu` varchar(255) DEFAULT NULL,
  `nama_pasien_keluarga` varchar(255) DEFAULT NULL,
  `id_mpp` int(11) DEFAULT NULL,
  `id_perawat_bidan` int(11) DEFAULT NULL,
  `id_user` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `trx_persalinan_kala_ii`
--

DROP TABLE IF EXISTS `trx_persalinan_kala_ii`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `trx_persalinan_kala_ii` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_visit` int(11) NOT NULL,
  `keadaan_umum` varchar(100) NOT NULL,
  `tekanan_darah` varchar(100) NOT NULL,
  `nadi` varchar(100) NOT NULL,
  `suhu` varchar(100) NOT NULL,
  `hb` varchar(100) NOT NULL,
  `uterus` varchar(100) NOT NULL,
  `pendarahan_kala_iii` varchar(100) NOT NULL,
  `pendarahan_kala_iv` varchar(100) NOT NULL,
  `plasenta_bentuk` varchar(100) NOT NULL,
  `tali_pusat` varchar(100) NOT NULL,
  `kulit_ketuban` varchar(100) NOT NULL,
  `jenis_kelamin` varchar(100) NOT NULL,
  `lahir_hidup_mati` varchar(100) NOT NULL,
  `berat_badan` varchar(100) NOT NULL,
  `panjang_badan` varchar(100) NOT NULL,
  `lingkar_dada` varchar(100) NOT NULL,
  `lingkar_kepala` varchar(100) NOT NULL,
  `kelainan_kongenital` varchar(100) NOT NULL,
  `sebab_hidup_meninggal` varchar(100) NOT NULL,
  `sebab_kematian` varchar(100) NOT NULL,
  `total_satu_menit_jantung` varchar(100) NOT NULL,
  `total_lima_menit_jantung` varchar(100) NOT NULL,
  `total_sepuluh_menit_jantung` varchar(100) NOT NULL,
  `total_satu_menit_pernafasan` varchar(100) NOT NULL,
  `total_lima_menit_pernafasan` varchar(100) NOT NULL,
  `total_sepuluh_menit_pernafasan` varchar(100) NOT NULL,
  `total_satu_menit_tonus_otot` varchar(100) NOT NULL,
  `total_lima_menit_tonus_otot` varchar(100) NOT NULL,
  `total_sepuluh_menit_tonus_otot` varchar(100) NOT NULL,
  `total_satu_menit_peka_rangsang` varchar(100) NOT NULL,
  `total_lima_menit_peka_rangsang` varchar(100) NOT NULL,
  `total_sepuluh_menit_peka_rangsang` varchar(100) NOT NULL,
  `total_satu_menit_warna` varchar(100) NOT NULL,
  `total_lima_menit_warna` varchar(100) NOT NULL,
  `total_sepuluh_menit_warna` varchar(100) NOT NULL,
  `oksigen_dimuka_awal` varchar(100) NOT NULL,
  `oksigen_dimuka_akhir` varchar(100) NOT NULL,
  `pompa_udara_berulang_awal` varchar(100) NOT NULL,
  `pompa_udara_berulang_akhir` varchar(100) NOT NULL,
  `intubasi_awal` varchar(100) NOT NULL,
  `intubasi_akhir` varchar(100) NOT NULL,
  `tgl_pecah_kk` varchar(100) NOT NULL,
  `waktu_pecah_kk` varchar(100) NOT NULL,
  `tgl_lahir` varchar(100) NOT NULL,
  `waktu_lahir` varchar(100) NOT NULL,
  `macam_persalinan` varchar(100) DEFAULT NULL,
  `indikasi` varchar(100) NOT NULL,
  `lama_persalinan` varchar(100) NOT NULL,
  `waktu_persalinan` varchar(100) NOT NULL,
  `lain_lain` varchar(100) NOT NULL,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  `deleted_at` datetime NOT NULL,
  `id_user` int(11) NOT NULL,
  `status` int(11) NOT NULL DEFAULT '1',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `trx_persalinan_kala_v`
--

DROP TABLE IF EXISTS `trx_persalinan_kala_v`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `trx_persalinan_kala_v` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_visit` int(11) DEFAULT NULL,
  `uterus` varchar(100) DEFAULT NULL,
  `pendarahan_kala_3` varchar(100) DEFAULT NULL,
  `pendarahan_kala_4` varchar(100) DEFAULT NULL,
  `plasenta` varchar(100) DEFAULT NULL,
  `tali_pusat` varchar(100) DEFAULT NULL,
  `kulit_ketuban` varchar(100) DEFAULT NULL,
  `gender` varchar(2) DEFAULT NULL,
  `lingkar_dada` float DEFAULT NULL,
  `lahir_mati_hidup` varchar(100) DEFAULT NULL,
  `lingkar_kepala` float DEFAULT NULL,
  `sebab_kematian` varchar(255) DEFAULT NULL,
  `sebab_kelahiran_mati` varchar(255) DEFAULT NULL,
  `apgare_score_denyut_1menit` int(11) DEFAULT NULL,
  `apgare_score_denyut_5menit` int(11) DEFAULT NULL,
  `apgare_score_denyut_10menit` int(11) DEFAULT NULL,
  `apgare_score_nafas_1menit` int(11) DEFAULT NULL,
  `apgare_score_nafas_5menit` int(11) DEFAULT NULL,
  `apgare_score_nafas_10menit` int(11) DEFAULT NULL,
  `apgare_score_tonus_1menit` int(11) DEFAULT NULL,
  `apgare_score_tonus_5menit` int(11) DEFAULT NULL,
  `apgare_score_tonus_10menit` int(11) DEFAULT NULL,
  `apgare_score_rangsang_1menit` int(11) DEFAULT NULL,
  `apgare_score_rangsang_5menit` int(11) DEFAULT NULL,
  `apgare_score_rangsang_10menit` int(11) DEFAULT NULL,
  `apgare_score_warna_1menit` int(11) DEFAULT NULL,
  `apgare_score_warna_5menit` int(11) DEFAULT NULL,
  `apgare_score_warna_10menit` int(11) DEFAULT NULL,
  `menit_awal_o2` float DEFAULT NULL,
  `menit_akhir_o2` float DEFAULT NULL,
  `menit_awal_pompa` float DEFAULT NULL,
  `menit_akhir_pompa` float DEFAULT NULL,
  `menit_awal_intubasi` float DEFAULT NULL,
  `menit_akhir_intubasi` float DEFAULT NULL,
  `tgl_kk_pecah` date DEFAULT NULL,
  `jam_kk_pecah` time DEFAULT NULL,
  `tgl_lahir` date DEFAULT NULL,
  `jam_lahir` time DEFAULT NULL,
  `macam_persalinan` text,
  `indikasi` text,
  `lama_persalinan` varbinary(100) DEFAULT NULL,
  `jam_persalinan` time DEFAULT NULL,
  `lainnya` text,
  `id_dokter` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `create_timestamp` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `id_user` int(11) DEFAULT NULL,
  `status` int(11) DEFAULT '1',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `trx_procedure_inacbg`
--

DROP TABLE IF EXISTS `trx_procedure_inacbg`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `trx_procedure_inacbg` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_tbl_bpjs_sep` int(11) DEFAULT NULL,
  `kode` varchar(10) DEFAULT NULL,
  `nama` varchar(255) DEFAULT NULL,
  `tipe` enum('unu','ina') DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `status` int(11) DEFAULT '1',
  `id_user` int(11) NOT NULL,
  `jumlah` int(11) NOT NULL,
  `status_im` varchar(100) DEFAULT NULL,
  PRIMARY KEY (`id`) USING BTREE,
  KEY `id_tbl_bpjs_sep` (`id_tbl_bpjs_sep`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `trx_racikan`
--

DROP TABLE IF EXISTS `trx_racikan`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `trx_racikan` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `jml_item` decimal(10,0) NOT NULL DEFAULT '0',
  `jml_item_farmasi` decimal(10,0) DEFAULT '0',
  `signa` varchar(100) DEFAULT NULL,
  `harga` bigint(20) DEFAULT NULL,
  `catatan` text NOT NULL,
  `keterangan` text NOT NULL,
  `cek_farmasi` enum('0','1') DEFAULT '0',
  `tgl_mulai_pemberian` date DEFAULT NULL,
  `tgl_selesai_pemberian` date DEFAULT NULL,
  `approve` int(11) DEFAULT '1',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `status` int(11) NOT NULL DEFAULT '1',
  `id_user` int(11) DEFAULT NULL,
  `aturan_pakai` varchar(255) DEFAULT NULL,
  `id_ref_obat_jalur_masuk` int(11) DEFAULT NULL,
  `dibawa_pulang` enum('ya','tidak') DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=443015 DEFAULT CHARSET=utf8mb4;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `trx_rad`
--

DROP TABLE IF EXISTS `trx_rad`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `trx_rad` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_visit` int(11) DEFAULT NULL,
  `dokter_pengirim` int(11) DEFAULT NULL,
  `dokter_rad` int(11) DEFAULT NULL,
  `radiografer` int(11) DEFAULT NULL,
  `keterangan` text,
  `detail_rujukan` text,
  `status_pemeriksaan` enum('proses','selesai') DEFAULT 'proses',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT '0000-00-00 00:00:00' ON UPDATE CURRENT_TIMESTAMP,
  `deleted_at` datetime NOT NULL,
  `status` enum('1','0') DEFAULT '1',
  `id_user` int(11) DEFAULT NULL,
  `create_time_stamp` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `waktu_periksa` datetime DEFAULT NULL,
  `catatan` text,
  `ihs_id` text,
  `accession_number` varchar(100) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `id_visit` (`id_visit`),
  KEY `dokter_pengirim` (`dokter_pengirim`),
  KEY `dokter_rad` (`dokter_rad`),
  KEY `radiografer` (`radiografer`)
) ENGINE=InnoDB AUTO_INCREMENT=5412 DEFAULT CHARSET=utf8mb4;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `trx_rad_detail`
--

DROP TABLE IF EXISTS `trx_rad_detail`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `trx_rad_detail` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_trx_rad` int(11) DEFAULT NULL,
  `id_grup_rad` int(11) DEFAULT NULL,
  `keterangan` text,
  `status_pemeriksaan` smallint(6) DEFAULT NULL,
  `interpretasi` smallint(6) NOT NULL DEFAULT '0',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT '0000-00-00 00:00:00' ON UPDATE CURRENT_TIMESTAMP,
  `deleted_at` datetime NOT NULL,
  `status` enum('1','0') DEFAULT '1',
  `id_user` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `id_trx_rad` (`id_trx_rad`),
  KEY `id_grup_rad` (`id_grup_rad`)
) ENGINE=InnoDB AUTO_INCREMENT=5311 DEFAULT CHARSET=utf8mb4;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `trx_rad_detail_image`
--

DROP TABLE IF EXISTS `trx_rad_detail_image`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `trx_rad_detail_image` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_trx_rad` int(11) DEFAULT NULL,
  `id_group_rad` int(11) DEFAULT NULL,
  `file_name` text,
  `judul` varchar(100) DEFAULT NULL,
  `deskripsi` text,
  `status` int(11) DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `id_user` int(11) DEFAULT '1',
  `accession_number` varchar(100) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `id_trx_rad` (`id_trx_rad`),
  KEY `id_group_rad` (`id_group_rad`)
) ENGINE=InnoDB AUTO_INCREMENT=280 DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `trx_rad_detail_pemeriksaan`
--

DROP TABLE IF EXISTS `trx_rad_detail_pemeriksaan`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `trx_rad_detail_pemeriksaan` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_trx_rad` int(11) DEFAULT NULL,
  `id_grup_rad` int(11) DEFAULT NULL,
  `id_kelompok_item_rad` int(11) DEFAULT NULL,
  `id_item_rad` int(11) DEFAULT NULL,
  `hasil` text,
  `catatan` text,
  `keterangan` text,
  `status_normal` enum('0','1','2') DEFAULT '1',
  `status_pemeriksaan` enum('0','1') DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT '0000-00-00 00:00:00' ON UPDATE CURRENT_TIMESTAMP,
  `deleted_at` datetime NOT NULL,
  `status` enum('1','0') DEFAULT '1',
  `id_user` int(11) DEFAULT NULL,
  `status_hasil` enum('Tidak Kritis','Kritis') DEFAULT NULL,
  `ihs_id` text,
  `diagnostic_report_id` text,
  `status_cetak_resume` int(5) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `id_trx_rad` (`id_trx_rad`),
  KEY `id_grup_rad` (`id_grup_rad`),
  KEY `id_kelompok_item_rad` (`id_kelompok_item_rad`),
  KEY `id_item_rad` (`id_item_rad`)
) ENGINE=InnoDB AUTO_INCREMENT=174267 DEFAULT CHARSET=utf8mb4;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `trx_rekonsiliasi_obat`
--

DROP TABLE IF EXISTS `trx_rekonsiliasi_obat`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `trx_rekonsiliasi_obat` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_visit` int(11) NOT NULL,
  `nama_obat` text NOT NULL,
  `dosis` varchar(255) DEFAULT NULL,
  `alasan_penggunaan` text,
  `berlanjut_saat_pengobatan` varchar(5) DEFAULT NULL,
  `jumlah_dibawa_pasien` float DEFAULT NULL,
  `id_petugas` int(11) DEFAULT NULL,
  `created_at` datetime NOT NULL,
  `created_timestamp` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `status` int(11) DEFAULT '1',
  `id_user` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`) USING BTREE
) ENGINE=InnoDB DEFAULT CHARSET=latin1 ROW_FORMAT=DYNAMIC;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `trx_rencana_intervensi`
--

DROP TABLE IF EXISTS `trx_rencana_intervensi`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `trx_rencana_intervensi` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_visit` int(11) NOT NULL,
  `id_rencana_intervensi` int(11) NOT NULL,
  `id_user` int(11) NOT NULL,
  `status` int(11) NOT NULL DEFAULT '1',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL,
  `deleted_at` datetime NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `trx_resep`
--

DROP TABLE IF EXISTS `trx_resep`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `trx_resep` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_visit` int(11) NOT NULL,
  `dokter_pengirim` int(11) DEFAULT NULL,
  `apoteker` int(11) DEFAULT NULL,
  `asisten_apoteker` int(11) DEFAULT NULL,
  `keterangan` text,
  `detail_rujukan` text,
  `status_resep` enum('order','proses','selesai','menunggu_bayar') DEFAULT 'order',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL,
  `deleted_at` datetime NOT NULL,
  `status` int(11) NOT NULL DEFAULT '1',
  `id_user` int(11) DEFAULT NULL,
  `create_time_stamp` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `penyerahan_obat` enum('Belum','Sudah') NOT NULL DEFAULT 'Belum',
  `petugas_penyerahan_obat` int(11) DEFAULT NULL,
  `naratif` text,
  `dibawa_pulang` enum('tidak','ya') NOT NULL DEFAULT 'tidak',
  `ihs_id` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `id_visit` (`id_visit`) USING BTREE
) ENGINE=InnoDB AUTO_INCREMENT=96822 DEFAULT CHARSET=utf8mb4;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `trx_resep_detail`
--

DROP TABLE IF EXISTS `trx_resep_detail`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `trx_resep_detail` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_resep` int(11) NOT NULL,
  `id_racikan` int(11) DEFAULT NULL,
  `id_lgs_log_stok` int(11) NOT NULL,
  `jml_item` decimal(10,0) NOT NULL DEFAULT '0',
  `jml_item_farmasi` decimal(10,0) DEFAULT '0',
  `signa` varchar(100) DEFAULT NULL,
  `catatan` text NOT NULL,
  `fungsi` text,
  `keterangan` text NOT NULL,
  `cek_farmasi` enum('0','1') DEFAULT '0',
  `tgl_mulai_pemberian` date DEFAULT NULL,
  `tgl_selesai_pemberian` date DEFAULT NULL,
  `approve` int(11) DEFAULT '1',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `status` int(11) NOT NULL DEFAULT '1',
  `id_user` int(11) DEFAULT NULL,
  `aturan_pakai` varchar(255) DEFAULT NULL,
  `id_ref_obat_jalur_masuk` int(11) DEFAULT NULL,
  `signa1_bpjs` float DEFAULT NULL,
  `signa2_bpjs` float DEFAULT NULL,
  `send_bpjs` int(11) DEFAULT '0',
  `jenis` varchar(50) DEFAULT NULL,
  `obat_kronis` enum('0','1') CHARACTER SET latin1 DEFAULT '0',
  `ihs_id` text,
  `id_satuan` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `id_lgs_log_stok` (`id_lgs_log_stok`) USING BTREE,
  KEY `id_racikan` (`id_racikan`) USING BTREE,
  KEY `id_resep` (`id_resep`) USING BTREE
) ENGINE=InnoDB AUTO_INCREMENT=1202120 DEFAULT CHARSET=utf8mb4;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `trx_resep_diberikan`
--

DROP TABLE IF EXISTS `trx_resep_diberikan`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `trx_resep_diberikan` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_visit` int(11) NOT NULL,
  `nama_perbekalan` text,
  `aturan_pakai` text,
  `rute` text,
  `dosis` text NOT NULL,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `create_timestamp` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `status` int(11) NOT NULL DEFAULT '1',
  `id_dokter` int(11) DEFAULT NULL,
  `id_user` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`,`create_timestamp`,`status`) USING BTREE
) ENGINE=InnoDB DEFAULT CHARSET=latin1 ROW_FORMAT=DYNAMIC;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `trx_resep_surveilans`
--

DROP TABLE IF EXISTS `trx_resep_surveilans`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `trx_resep_surveilans` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `no_rm` int(11) NOT NULL,
  `id_visit` int(11) NOT NULL,
  `id_obat` int(11) NOT NULL,
  `jml_item` decimal(10,0) NOT NULL,
  `jml_item_farmasi` decimal(10,0) NOT NULL,
  `signa` varchar(100) NOT NULL,
  `catatan` text NOT NULL,
  `cek_farmasi` enum('0','1') NOT NULL,
  `tgl_mulai_pemberian` date NOT NULL,
  `tgl_selesai_pemberian` date NOT NULL,
  `dosis_obat` varchar(100) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL,
  `deleted_at` datetime NOT NULL,
  `status` int(11) NOT NULL DEFAULT '1',
  `id_user` int(11) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `trx_ringkasan_masuk_keluar`
--

DROP TABLE IF EXISTS `trx_ringkasan_masuk_keluar`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `trx_ringkasan_masuk_keluar` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_trx_bed` int(11) DEFAULT NULL,
  `dirawat_ke` int(11) DEFAULT NULL,
  `izin_keluar` enum('Atas persetujuan','Pindah rumah sakit lain','Atas permintaan sendiri','Melarikan diri') DEFAULT NULL,
  `komplikasi` text,
  `penyebab_luar_cedera_keracunan` text,
  `operasi` text,
  `catatan` text,
  `infeksi_nosokomial` text,
  `penyebab_infeksi_nosokomial` text,
  `sejarah_imunisasi` varchar(255) DEFAULT NULL,
  `dokter_jaga` int(11) DEFAULT NULL,
  `dokter_merawat` int(11) DEFAULT NULL,
  `dokter_ahli` int(11) DEFAULT NULL,
  `pasien_meninggal` enum('ya','tidak') DEFAULT 'tidak',
  `penyebab_kematian_langsung` text,
  `lama_kematian_langsung` text,
  `penyebab_pokok_kematian` text,
  `lama_penyebab_pokok_kematian` text,
  `penyebab_kematian_tidak_alamiah` enum('Bunuh Diri','Pembunuhan','Kecelakaan') DEFAULT NULL,
  `keterangan_penyebab_kematian_tidak_alamiah` text,
  `catatan_kematian` text,
  `pemberi_keterangan_kematian` int(11) DEFAULT NULL,
  `alasan_dirawat` varchar(255) DEFAULT NULL,
  `riwayat_kesehatan` varchar(255) DEFAULT NULL,
  `penunjang_lain` varchar(255) DEFAULT NULL,
  `instruksi_edukasi` varchar(255) DEFAULT NULL,
  `latihan` varchar(255) DEFAULT NULL,
  `ke_igd_bila_terjadi` varchar(255) DEFAULT NULL,
  `status` int(11) DEFAULT '1',
  `id_user` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `pemeriksaan_fisik_penting` varchar(255) DEFAULT NULL,
  `laboratorium_penting` varchar(255) DEFAULT NULL,
  `lain_lain` varchar(255) DEFAULT NULL,
  `resume_id_poliklinik_kontrol` int(11) DEFAULT NULL,
  `resume_tanggal_kontrol` date DEFAULT NULL,
  `resume_diagnosa_masuk` text,
  `resume_diagnosa_utama` text,
  `resume_diagnosa_tambahan` text,
  `resume_jenis_tindakan` text,
  `resume_ringkasan_penyakit` text,
  `resume_pemeriksaan_fisik` text,
  `resume_terapi_pasien` text,
  `resume_hasil_konsul` text,
  `resume_pengobatan_selama_dirawat` text,
  `resume_terapi_pulang` text,
  `radiologi_penting` varchar(255) DEFAULT NULL,
  `kondisi_pulang` varchar(100) DEFAULT NULL,
  `cara_keluar` varchar(100) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=482 DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `trx_riwayat_penyakit`
--

DROP TABLE IF EXISTS `trx_riwayat_penyakit`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `trx_riwayat_penyakit` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_pasien` int(11) NOT NULL,
  `id_diagnosa` int(11) NOT NULL,
  `id_user` int(11) NOT NULL,
  `status` int(11) NOT NULL DEFAULT '1',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL,
  `deleted_at` datetime NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `trx_riwayat_vaksinasi`
--

DROP TABLE IF EXISTS `trx_riwayat_vaksinasi`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `trx_riwayat_vaksinasi` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_pasien` int(11) NOT NULL,
  `id_ref_vaksinasi` int(11) NOT NULL,
  `jumlah` int(11) DEFAULT NULL,
  `umur` int(11) DEFAULT NULL,
  `skar_1` decimal(5,2) DEFAULT NULL,
  `skar_2` decimal(5,2) DEFAULT NULL,
  `tempat` varchar(100) DEFAULT NULL,
  `ulangan` int(11) DEFAULT NULL,
  `keterangan` text,
  PRIMARY KEY (`id`),
  KEY `trx_riwayat_vaksinasi_ibfk_1` (`id_pasien`) USING BTREE,
  KEY `trx_riwayat_vaksinasi_ibfk_2` (`id_ref_vaksinasi`) USING BTREE,
  CONSTRAINT `trx_riwayat_vaksinasi_ibfk_1` FOREIGN KEY (`id_pasien`) REFERENCES `ref_pasien` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `trx_riwayat_vaksinasi_ibfk_2` FOREIGN KEY (`id_ref_vaksinasi`) REFERENCES `ref_vaksinasi` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=643 DEFAULT CHARSET=utf8;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `trx_rujukan_eksternal`
--

DROP TABLE IF EXISTS `trx_rujukan_eksternal`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `trx_rujukan_eksternal` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_visit` int(11) DEFAULT NULL,
  `petugas_rs_tujuan` varchar(255) DEFAULT NULL,
  `tanggal_menghubungi` date DEFAULT NULL,
  `jam_menghubungi` time DEFAULT NULL,
  `alasan_transfer` varchar(20) DEFAULT NULL,
  `keterangan_alasan_transfer` text,
  `tanggal_transfer` date DEFAULT NULL,
  `jam_transfer` time DEFAULT NULL,
  `atas_permintaan` varchar(50) DEFAULT NULL,
  `keterangan_atas_permintaan` text,
  `kategori_transfer` varchar(10) DEFAULT NULL,
  `petugas_pendamping` varchar(255) DEFAULT NULL,
  `kualifikasi` varchar(255) DEFAULT NULL,
  `indikasi_dirawat` text,
  `terapi` text,
  `resiko` text,
  `transportasi` varchar(50) DEFAULT NULL,
  `keterangan_transportasi` text,
  `tanggal_penyerahan` date DEFAULT NULL,
  `jam_penyerahan` time DEFAULT NULL,
  `petugas` int(11) DEFAULT NULL,
  `penerima` varchar(100) DEFAULT NULL,
  `id_user` int(11) DEFAULT NULL,
  `status` int(11) DEFAULT '1',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`) USING BTREE
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `trx_screening`
--

DROP TABLE IF EXISTS `trx_screening`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `trx_screening` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_pasien` int(11) DEFAULT NULL,
  `name` varchar(50) DEFAULT NULL,
  `pid` varchar(50) DEFAULT NULL,
  `answer` text,
  `poin` int(11) DEFAULT NULL,
  `description` varchar(50) DEFAULT NULL,
  `status` enum('0','1') NOT NULL DEFAULT '1',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `id_user` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `trx_special_cmg_inacbg`
--

DROP TABLE IF EXISTS `trx_special_cmg_inacbg`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `trx_special_cmg_inacbg` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_tbl_bpjs_sep` int(11) DEFAULT NULL,
  `special_cmg_code` varchar(20) DEFAULT NULL,
  `special_cmg_description` varchar(255) DEFAULT NULL,
  `special_cmg_tarif` int(11) DEFAULT NULL,
  `special_cmg_type` varchar(100) DEFAULT NULL,
  `status` int(11) DEFAULT '1',
  `id_user` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `status_grouping` int(11) DEFAULT '1',
  PRIMARY KEY (`id`) USING BTREE,
  KEY `id_tbl_bpjs_sep` (`id_tbl_bpjs_sep`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `trx_special_cmg_option_inacbg`
--

DROP TABLE IF EXISTS `trx_special_cmg_option_inacbg`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `trx_special_cmg_option_inacbg` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_tbl_bpjs_sep` int(11) DEFAULT NULL,
  `special_cmg_code` varchar(20) DEFAULT NULL,
  `special_cmg_description` varchar(255) DEFAULT NULL,
  `special_cmg_type` varchar(100) DEFAULT NULL,
  `status` int(11) DEFAULT '1',
  `id_user` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `status_grouping` int(11) DEFAULT '1',
  PRIMARY KEY (`id`) USING BTREE,
  KEY `id_tbl_bpjs_sep` (`id_tbl_bpjs_sep`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `trx_stok_instrumen_operasi`
--

DROP TABLE IF EXISTS `trx_stok_instrumen_operasi`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `trx_stok_instrumen_operasi` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_ref_instrumen` int(11) DEFAULT NULL,
  `stok` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `status` int(11) DEFAULT '1',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=armscii8;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `trx_surgical_safety_checklist`
--

DROP TABLE IF EXISTS `trx_surgical_safety_checklist`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `trx_surgical_safety_checklist` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_visit` int(11) DEFAULT NULL,
  `informasi_kebenaran_identitas_dan_telah_memberikan_persetujuan` enum('ya','tidak') DEFAULT NULL,
  `lokasi_operasi_sudah_diberi_tanda_I_marking` enum('ya','tidak') DEFAULT NULL,
  `riwayat_alergi_yang_diketahui` enum('ya','tidak') CHARACTER SET utf8 DEFAULT NULL,
  `resiko_kesulitan_pada_jalan_nafas_dan_resiko_aspirasi` enum('ya','tidak') DEFAULT NULL,
  `nama_pasien_nama_prosedur_dan_dimana_insisi` enum('ya','tidak') DEFAULT NULL,
  `anggota_tim_telah_menyebutkan_nama_dan_peran` enum('ya','tidak') DEFAULT NULL,
  `perlu_diperhatikan_selama_operasi_dalam_bidang_bedah` enum('ya','tidak') DEFAULT NULL,
  `langkah_antisipasi` text,
  `estimasi_lama_operasi` enum('ya','tidak') DEFAULT NULL,
  `ket_estimasi_lama_operasi` text,
  `perkiraan_kehilangan_darah` enum('ya') DEFAULT NULL,
  `ket_perkiraan_kehilangan_darah` text,
  `hal_penting_perlu_diperhatikan` enum('ya') DEFAULT NULL,
  `sterilisasi_alat_dipastikan` enum('ya','tidak') DEFAULT NULL,
  `perhatian_khusus_mengenai_peralatan` enum('ya','tidak') DEFAULT NULL,
  `hasil_rontgen_MRI_CT_Scan` enum('ya','tidak') DEFAULT NULL,
  `nama_prosedur` enum('ya','tidak') DEFAULT NULL,
  `ket_nama_prosedur` text,
  `hitungan_instrumen_spons_dan_jarum` enum('ya','tidak') DEFAULT NULL,
  `label_spesimen_nama_pasien_tanggal_lahir` enum('ya','tidak') DEFAULT NULL,
  `permasalahan_peralatan_yang_perlu_disikapi` enum('ya','tidak') DEFAULT NULL,
  `ket_permasalahan_peralatan_yang_perlu_disikapi` text,
  `pesan_khusus_untuk_pemulihan_pasien` enum('ya','tidak') DEFAULT NULL,
  `ket_pesan_khusus_untuk_pemulihan_pasien` text,
  `jam_sign_in` time DEFAULT NULL,
  `id_dokter_operator_in` int(11) DEFAULT NULL,
  `id_perawat_in` int(11) DEFAULT NULL,
  `jam_time_out` time DEFAULT NULL,
  `id_perawat_sirkuler` int(11) DEFAULT NULL,
  `jam_sign_out` time DEFAULT NULL,
  `id_dokter_operator_out` int(11) DEFAULT NULL,
  `id_perawat_intrumen_out` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `status` enum('0','1') CHARACTER SET utf8 DEFAULT '1',
  `id_user` int(11) DEFAULT NULL,
  `isSubmited` enum('1','0') DEFAULT '0',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=123 DEFAULT CHARSET=dec8;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `trx_surveilans`
--

DROP TABLE IF EXISTS `trx_surveilans`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `trx_surveilans` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_visit` int(11) NOT NULL,
  `ruangan_pertama_masuk` varchar(250) NOT NULL,
  `diagnosis_masuk` text NOT NULL,
  `diagnosis_akhir` text NOT NULL,
  `ruang_perawatan` varchar(250) NOT NULL,
  `faktor_resiko` varchar(250) NOT NULL,
  `jenis_alkes_1` varchar(250) NOT NULL,
  `jenis_alkes_2` varchar(250) NOT NULL,
  `jenis_alkes_3` varchar(250) NOT NULL,
  `jenis_alkes_lain` varchar(250) NOT NULL,
  `tgl_mulai_1` date DEFAULT NULL,
  `tgl_mulai_2` date DEFAULT NULL,
  `tgl_mulai_3` date DEFAULT NULL,
  `tgl_mulai_lain` date DEFAULT NULL,
  `tgl_selesai_1` date DEFAULT NULL,
  `tgl_selesai_2` date DEFAULT NULL,
  `tgl_selesai_3` date DEFAULT NULL,
  `tgl_selesai_lain` date DEFAULT NULL,
  `total_hari_1` varchar(250) NOT NULL,
  `total_hari_2` varchar(250) NOT NULL,
  `total_hari_3` varchar(250) NOT NULL,
  `total_hari_lain` varchar(250) NOT NULL,
  `tgl_infeksi_1` date DEFAULT NULL,
  `tgl_infeksi_2` date DEFAULT NULL,
  `tgl_infeksi_3` date DEFAULT NULL,
  `tgl_infeksi_lain` date DEFAULT NULL,
  `catatan_1` text NOT NULL,
  `catatan_2` text NOT NULL,
  `catatan_3` text NOT NULL,
  `catatan_lain` text NOT NULL,
  `faktor_penyakit` varchar(250) NOT NULL,
  `hbsag` enum('Tidak diperiksa','Negatif','Positif') NOT NULL,
  `hiv` enum('Tidak diperiksa','Negatif','Positif') NOT NULL,
  `radiologi` text NOT NULL,
  `tindakan_operasi` varchar(250) NOT NULL,
  `tgl_operasi` date DEFAULT NULL,
  `operasi_bersih` varchar(250) NOT NULL,
  `operasi_bersih_terkontaminasi` varchar(250) NOT NULL,
  `operasi_terkontaminasi` varchar(250) NOT NULL,
  `operasi_kotor` varchar(250) NOT NULL,
  `antibiotik_profilaksis` varchar(250) NOT NULL,
  `antibiotik_rumatan` varchar(250) NOT NULL,
  `asa_skore_1` varchar(1) NOT NULL,
  `asa_skore_2` varchar(1) NOT NULL,
  `asa_skore_3` varchar(1) NOT NULL,
  `asa_skore_4` varchar(1) NOT NULL,
  `asa_skore_5` varchar(1) NOT NULL,
  `ido` enum('Tidak','Ada') NOT NULL,
  `ket_ido` varchar(250) NOT NULL,
  `ido_hari` int(11) NOT NULL,
  `isk` enum('Tidak','Ada') NOT NULL,
  `ket_isk` varchar(250) NOT NULL,
  `isk_hari` int(11) NOT NULL,
  `tgl_keluar` date DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL,
  `deleted_at` datetime NOT NULL,
  `status` int(11) NOT NULL DEFAULT '1',
  `id_user` int(11) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `trx_tarif_alt_inacbg`
--

DROP TABLE IF EXISTS `trx_tarif_alt_inacbg`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `trx_tarif_alt_inacbg` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_tbl_bpjs_sep` int(11) DEFAULT NULL,
  `kelas` varchar(15) DEFAULT NULL,
  `tarif_inacbg` int(11) DEFAULT NULL,
  `tarif_sp` int(11) DEFAULT NULL,
  `tarif_sr` int(11) DEFAULT NULL,
  `status` int(11) DEFAULT '1',
  `id_user` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`) USING BTREE,
  KEY `id_tbl_bpjs_sep` (`id_tbl_bpjs_sep`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `trx_tindakan`
--

DROP TABLE IF EXISTS `trx_tindakan`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `trx_tindakan` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_visit` int(11) NOT NULL,
  `id_tindakan` int(11) NOT NULL,
  `id_odontogram` int(11) DEFAULT NULL,
  `qty` int(11) DEFAULT '1',
  `diskon` int(11) NOT NULL,
  `group` enum('umum','gigi','ranap') NOT NULL,
  `keterangan` text,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL,
  `deleted_at` datetime NOT NULL,
  `id_user` int(11) DEFAULT NULL,
  `status` int(11) NOT NULL DEFAULT '1',
  `create_time_stamp` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `jenis_kala` enum('1','2','3','4') DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `id_visit` (`id_visit`) USING BTREE,
  KEY `id_tindakan` (`id_tindakan`) USING BTREE,
  KEY `id_odontogram` (`id_odontogram`)
) ENGINE=InnoDB AUTO_INCREMENT=423667 DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `trx_tindakan_jasa_medis`
--

DROP TABLE IF EXISTS `trx_tindakan_jasa_medis`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `trx_tindakan_jasa_medis` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_trx_tindakan` int(11) NOT NULL,
  `id_aktor` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL,
  `deleted_at` datetime NOT NULL,
  `id_user` int(11) NOT NULL,
  `status` int(11) NOT NULL DEFAULT '1',
  `jenis_waktu` varchar(10) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `id_trx_tindakan` (`id_trx_tindakan`),
  KEY `id_aktor` (`id_aktor`)
) ENGINE=InnoDB AUTO_INCREMENT=483420 DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `trx_tindakan_luar`
--

DROP TABLE IF EXISTS `trx_tindakan_luar`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `trx_tindakan_luar` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_pegawai` int(11) DEFAULT NULL,
  `tgl_input` datetime DEFAULT NULL,
  `id_user` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `status` enum('0','1') DEFAULT '1',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `trx_tindakan_luar_detail`
--

DROP TABLE IF EXISTS `trx_tindakan_luar_detail`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `trx_tindakan_luar_detail` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_trx_tindakan_luar` int(11) NOT NULL,
  `id_ref_tarif_tindakan` int(11) NOT NULL,
  `harga` int(11) DEFAULT NULL,
  `status` int(11) NOT NULL DEFAULT '1',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `id_user` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `trx_tindakan_waktu_penatalasana_vk`
--

DROP TABLE IF EXISTS `trx_tindakan_waktu_penatalasana_vk`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `trx_tindakan_waktu_penatalasana_vk` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_visit` int(11) NOT NULL,
  `id_trx_tindakan` int(11) NOT NULL,
  `jml` int(11) NOT NULL,
  `jam` time NOT NULL,
  `response` time NOT NULL,
  `jml_tdk_pagi` int(11) NOT NULL,
  `jml_tdk_malam` int(11) NOT NULL,
  `jml_tdk_siang` int(11) NOT NULL,
  `jam_tdk_pagi` time NOT NULL,
  `jam_tdk_malam` time NOT NULL,
  `jam_tdk_siang` time NOT NULL,
  `response_tdk_pagi` varchar(200) NOT NULL,
  `response_tdk_siang` varchar(200) NOT NULL,
  `response_tdk_malam` varchar(200) NOT NULL,
  `updated_at` datetime DEFAULT NULL,
  `deleted_at` datetime NOT NULL,
  `id_user` int(11) NOT NULL,
  `status` int(11) NOT NULL DEFAULT '1',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `trx_tppri`
--

DROP TABLE IF EXISTS `trx_tppri`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `trx_tppri` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_visit` int(11) DEFAULT NULL,
  `id_dpjp` int(11) DEFAULT NULL,
  `keterangan` varchar(100) DEFAULT NULL,
  `status` int(11) DEFAULT '1',
  `id_user` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `trx_triase`
--

DROP TABLE IF EXISTS `trx_triase`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `trx_triase` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_visit` int(11) DEFAULT NULL,
  `jenis_kasus` varchar(25) DEFAULT NULL,
  `trauma` varchar(25) DEFAULT NULL,
  `dekontaminasi` varchar(25) DEFAULT NULL,
  `resume` varchar(255) DEFAULT NULL,
  `deskripsi` text,
  `status` smallint(6) DEFAULT '1',
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `id_user` int(11) DEFAULT NULL,
  `ket_jenis_kasus` varchar(45) DEFAULT NULL,
  `catatan` text,
  `waktu_initial` time DEFAULT NULL,
  `waktu_secondary1` time DEFAULT NULL,
  `waktu_secondary2` time DEFAULT NULL,
  `hasil_initial_merah` varchar(10) DEFAULT NULL,
  `hasil_initial_kuning` varchar(10) DEFAULT NULL,
  `hasil_initial_hijau` varchar(10) DEFAULT NULL,
  `hasil_initial_hitam` varchar(10) DEFAULT NULL,
  `hasil_secondary1_merah` varchar(10) DEFAULT NULL,
  `hasil_secondary1_kuning` varchar(10) DEFAULT NULL,
  `hasil_secondary1_hijau` varchar(10) DEFAULT NULL,
  `hasil_secondary1_hitam` varchar(10) DEFAULT NULL,
  `hasil_secondary2_merah` varchar(10) DEFAULT NULL,
  `hasil_secondary2_kuning` varchar(10) DEFAULT NULL,
  `hasil_secondary2_hijau` varchar(10) DEFAULT NULL,
  `hasil_secondary2_hitam` varchar(10) DEFAULT NULL,
  `ekg_asistol` varchar(10) DEFAULT NULL,
  `denyut_nadi` varchar(10) DEFAULT NULL,
  `penentu_kematian` varchar(10) DEFAULT NULL,
  `tanggal_kematian` date DEFAULT NULL,
  `jam_kematian` time DEFAULT NULL,
  `petugas_penentu_kematian` int(11) DEFAULT NULL,
  `tindakan_awal` text,
  `skor_kriteria` int(11) DEFAULT NULL,
  `dapat_berjalan` enum('ya','tidak') DEFAULT NULL,
  `nafas_spontan` enum('ya','tidak') DEFAULT NULL,
  `buka_airway` enum('nafas_spontan','apnea') DEFAULT NULL,
  `frekuensi_nafas` enum('> 30','< 30') DEFAULT NULL,
  `perfusi` enum('crt > 2 detik','crt < 2 detik') DEFAULT NULL,
  `status_mental` enum('mengikuti perintah','tidak mengikuti perintah') DEFAULT NULL,
  `nadi_teraba1` enum('ya','tidak') DEFAULT NULL,
  `bantuan_nafas` enum('nafas_spontan','apnea') DEFAULT NULL,
  `frekuensi_nafas_anak` enum('15 - 45','<15 / > 45') DEFAULT NULL,
  `nadi_teraba2` enum('ya','tidak') DEFAULT NULL,
  `asesmen_neurologi` enum('p tidak sesuai u','avp') DEFAULT NULL,
  `dapat_berjalan_anak` enum('ya','tidak') DEFAULT NULL,
  `nafas_spontan_anak` enum('ya','tidak') DEFAULT NULL,
  `buka_airway_anak` enum('nafas_spontan','apnea') DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `id_user` (`id_user`) USING BTREE,
  KEY `id_visit` (`id_visit`) USING BTREE
) ENGINE=InnoDB AUTO_INCREMENT=255 DEFAULT CHARSET=utf8mb4;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `trx_triase_detail`
--

DROP TABLE IF EXISTS `trx_triase_detail`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `trx_triase_detail` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_trx_triase` int(11) DEFAULT NULL,
  `id_ref_triase` int(11) DEFAULT NULL,
  `deskripsi` text,
  `status` smallint(6) DEFAULT '1',
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `id_user` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `id_trx_triase` (`id_trx_triase`),
  KEY `id_ref_triase` (`id_ref_triase`)
) ENGINE=InnoDB AUTO_INCREMENT=2548 DEFAULT CHARSET=utf8mb4;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `trx_visit`
--

DROP TABLE IF EXISTS `trx_visit`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `trx_visit` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_admisi` int(11) NOT NULL,
  `id_poliklinik` int(11) DEFAULT NULL,
  `id_rs` int(11) DEFAULT NULL,
  `order_visum` enum('ya','tidak') NOT NULL,
  `rujukan_internal` varchar(50) NOT NULL,
  `id_poliklinik_previous` int(11) NOT NULL,
  `id_dokter` int(11) NOT NULL,
  `id_perawat` int(11) NOT NULL,
  `id_user_triase` int(11) NOT NULL,
  `id_penanganan_lanjutan` int(11) DEFAULT NULL,
  `status_dilayani` enum('Tidak','Proses','Ya') DEFAULT 'Tidak',
  `status_triase` enum('Tidak','Proses','Ya') DEFAULT 'Tidak',
  `status_janjian` enum('Tidak','Ya') DEFAULT 'Tidak',
  `status_surveilans` enum('Tidak','Ya') DEFAULT 'Tidak',
  `cek_farmasi` enum('Tidak','Ya') DEFAULT 'Tidak',
  `cek_billing` enum('Tidak','Ya') DEFAULT 'Tidak',
  `status_akses` enum('Open','Close') DEFAULT 'Close',
  `status_lama_kunjungan` enum('kurang dari 3 bulan','lebih dari 3 bulan') DEFAULT NULL,
  `kasus` varchar(50) DEFAULT NULL,
  `status` int(11) NOT NULL DEFAULT '1',
  `status_coding` enum('belum_coding','proses_coding','selesai_coding') DEFAULT 'belum_coding',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL,
  `deleted_at` datetime NOT NULL,
  `id_user` int(11) DEFAULT NULL,
  `waktu_mulai_periksa` datetime DEFAULT CURRENT_TIMESTAMP,
  `id_dpjp_residen` int(11) NOT NULL,
  `cek_lunas_visit` enum('sudah bayar','kurang bayar','belum bayar') DEFAULT 'belum bayar',
  `id_jenis_layanan` int(11) DEFAULT NULL,
  `kondisi_akhir_pasien` varchar(45) DEFAULT NULL,
  `transportasi_pasien_pulang` varchar(45) DEFAULT NULL,
  `transportasi_pasien_pulang_lain` varchar(45) DEFAULT NULL,
  `edukasi_pasien_pulang` text,
  `waktu_selesai_pelayanan_igd` datetime DEFAULT NULL,
  `waktu_keluar_igd` datetime DEFAULT NULL,
  `waktu_selesai_periksa` datetime DEFAULT NULL,
  `is_online` int(11) DEFAULT NULL,
  `harga_diagnosis` bigint(20) DEFAULT NULL,
  `ihs_id` varchar(255) DEFAULT NULL,
  `kode_booking` varchar(15) DEFAULT NULL,
  `alasan_rujuk_internal` text,
  `persetujuan_surat_kontrol` enum('tidak','ya') DEFAULT 'tidak',
  `waktu_periksa_triase` time DEFAULT NULL,
  `fhir_id` varchar(255) DEFAULT NULL,
  `id_dpjp_konsultasi` int(11) DEFAULT NULL,
  `jawaban_konsulan` int(11) DEFAULT NULL,
  `status_raber` int(11) DEFAULT NULL,
  `status_alih_rawat` int(11) DEFAULT NULL,
  `tipe_kunjungan_anc` varchar(10) DEFAULT NULL,
  `episode_of_care_id` varchar(100) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `id_admisi` (`id_admisi`),
  KEY `id_poliklinik` (`id_poliklinik`),
  KEY `id_poliklinik_previous` (`id_poliklinik_previous`),
  KEY `id_penanganan_lanjutan` (`id_penanganan_lanjutan`),
  KEY `id_jenis_layanan` (`id_jenis_layanan`),
  KEY `id_rs` (`id_rs`),
  KEY `id_dokter` (`id_dokter`) USING BTREE,
  KEY `id_perawat` (`id_dokter`) USING BTREE,
  KEY `id_user_triase` (`id_user_triase`) USING BTREE,
  KEY `id_user` (`id_user`),
  CONSTRAINT `trx_visit_ibfk_4` FOREIGN KEY (`id_poliklinik`) REFERENCES `ref_poliklinik` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=177797 DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `trx_vital_sign`
--

DROP TABLE IF EXISTS `trx_vital_sign`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `trx_vital_sign` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_visit` int(11) NOT NULL,
  `id_trx_bed` int(11) DEFAULT NULL,
  `sistole` float NOT NULL,
  `diastole` float NOT NULL,
  `nilai_tensi` text,
  `nadi` float NOT NULL,
  `pernafasan` float NOT NULL,
  `spo2` float NOT NULL,
  `suhu` float NOT NULL,
  `berat_badan` float NOT NULL,
  `tinggi_badan` float NOT NULL,
  `imt` text NOT NULL,
  `gol_darah` enum('-','A','B','AB','O') NOT NULL,
  `keluhan` text NOT NULL,
  `temuan` text NOT NULL,
  `keterangan` text,
  `group` enum('ranap') NOT NULL,
  `eye` varchar(45) DEFAULT NULL,
  `voice` varchar(45) DEFAULT NULL,
  `motor` varchar(45) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL,
  `deleted_at` datetime NOT NULL,
  `id_user` int(11) NOT NULL,
  `pupil_left` varchar(45) DEFAULT NULL,
  `refleks_cahaya` varchar(45) DEFAULT NULL,
  `akral` varchar(50) DEFAULT NULL,
  `hasil_tensi` varchar(45) DEFAULT NULL,
  `pupil_right` varchar(45) DEFAULT NULL,
  `check_type` enum('biru','merah','hijau','hitam','kuning') DEFAULT NULL,
  `jam_dilayani` time DEFAULT NULL,
  `create_time_stamp` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `status` int(11) NOT NULL DEFAULT '1',
  `jenis_nadi` varchar(50) DEFAULT NULL,
  `sa02` float DEFAULT NULL,
  `his` varchar(25) DEFAULT NULL,
  `djj` varchar(25) DEFAULT NULL,
  `jenis_kala_persalinan` varchar(10) DEFAULT NULL,
  `hb` float DEFAULT NULL,
  `oedema` enum('muka','seluruh tubuh','ekstremitas atas bawah') DEFAULT NULL,
  `warna_kulit` enum('normal','sianosis','pucat','kemerahan') DEFAULT NULL,
  `capilary_refil` enum('<= 3 detik','> 3 detik') DEFAULT NULL,
  `mulut_gigi` enum('normal','gigi palsu','kesulitan mengunyah') DEFAULT NULL,
  `skor_gcs` float DEFAULT NULL,
  `lingkar_pinggang` float DEFAULT NULL,
  `lingkar_kepala` float DEFAULT NULL,
  `status_cetak_ttv` enum('ya','tidak') NOT NULL DEFAULT 'tidak',
  `status_cetak_antropometri` enum('ya','tidak') NOT NULL DEFAULT 'tidak',
  PRIMARY KEY (`id`),
  KEY `id_visit` (`id_visit`),
  KEY `id_user` (`id_user`),
  KEY `id_trx_bed` (`id_trx_bed`)
) ENGINE=InnoDB AUTO_INCREMENT=174634 DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping events for database 'db_simrs_jepara_new'
--

--
-- Dumping routines for database 'db_simrs_jepara_new'
--

--
--


--
-- Final view structure for view `ref_wilayah`
--

/*!50001 DROP VIEW IF EXISTS `ref_wilayah`*/;
/*!50001 SET @saved_cs_client          = @@character_set_client */;
/*!50001 SET @saved_cs_results         = @@character_set_results */;
/*!50001 SET @saved_col_connection     = @@collation_connection */;
/*!50001 SET character_set_client      = utf8 */;
/*!50001 SET character_set_results     = utf8 */;
/*!50001 SET collation_connection      = utf8_general_ci */;
/*!50001 CREATE ALGORITHM=UNDEFINED */
/*!50001 VIEW `ref_wilayah` AS select concat_ws(' ',`a`.`nama`,`b`.`nama`) AS `kelurahan_kecamatan`,`a`.`nama` AS `kelurahan`,`b`.`nama` AS `kecamatan`,`c`.`nama` AS `kabupaten`,`d`.`nama` AS `provinsi`,`a`.`id` AS `id_kelurahan`,`b`.`id` AS `id_kecamatan`,`c`.`id` AS `id_kabupaten`,`d`.`id` AS `id_provinsi` from (((`ref_kelurahan` `a` join `ref_kecamatan` `b` on((`b`.`id` = `a`.`id_kecamatan`))) join `ref_kabupaten` `c` on((`c`.`id` = `b`.`id_kabupaten`))) join `ref_provinsi` `d` on((`d`.`id` = `c`.`id_provinsi`))) where (`a`.`status` = '1') */;
/*!50001 SET character_set_client      = @saved_cs_client */;
/*!50001 SET character_set_results     = @saved_cs_results */;
/*!50001 SET collation_connection      = @saved_col_connection */;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-11-11  7:34:13

--
-- Tabel pencatat migration Laravel (bukan tabel SIMRS).
-- `php artisan migrate` menghapus tabel ini sebelum memuat file skema dan
-- mengharapkan file skema membuatnya lagi. Sengaja kosong: semua migration
-- di database/migrations tetap dijalankan setelah skema ini dimuat.
--

CREATE TABLE `migrations` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `migration` varchar(255) NOT NULL,
  `batch` int(11) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
