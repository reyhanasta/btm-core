
-- Skema DB test legacy (rengat_test): 18 tabel MakeTestDb::TABLES + 5 trigger + 2 proc dev.
-- Struktur saja (tanpa data), diekspor dari rengat_test lokal:
--   mysqldump -uroot -p --no-data --routines --triggers --skip-comments \
--     --set-gtid-purged=OFF rengat_test <daftar tabel di MakeTestDb::TABLES>
-- DEFINER dihapus agar bisa diimpor user CI mana pun. Diimpor oleh .github/workflows/tests.yml.
-- Impor ke database yang sudah dibuat (latin1), mis.:
--   mysql -e "CREATE DATABASE rengat_test CHARACTER SET latin1 COLLATE latin1_swedish_ci"
--   mysql rengat_test < database/schema/rengat-test.sql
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
DROP TABLE IF EXISTS `my_id_generator`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `my_id_generator` (
  `NEXT_ID` int(11) NOT NULL AUTO_INCREMENT,
  PRIMARY KEY (`NEXT_ID`)
) ENGINE=MyISAM AUTO_INCREMENT=1001 DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `perkiraan`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `perkiraan` (
  `KODE_PERK` char(20) NOT NULL DEFAULT '',
  `NAMA_PERK` char(50) DEFAULT NULL,
  `KODE_INDUK` char(20) DEFAULT NULL,
  `LEVEL_PERK` int(11) DEFAULT '0',
  `G_OR_D` char(1) DEFAULT 'D',
  `SALDO_AWAL` decimal(15,2) DEFAULT '0.00',
  `SALDO_DEBET` decimal(15,2) DEFAULT '0.00',
  `SALDO_KREDIT` decimal(15,2) DEFAULT '0.00',
  `SALDO_AKHIR` decimal(15,2) DEFAULT '0.00',
  `IS_BANK` char(1) DEFAULT 'F',
  `D_OR_K` char(1) DEFAULT NULL,
  `JUST_A_TRIGGER` char(1) DEFAULT '0',
  `TYPE_PERK` char(15) DEFAULT NULL,
  `SALDO_AWAL_TEMP` decimal(15,2) DEFAULT '0.00',
  `SALDO_DEBET_TEMP` decimal(15,2) DEFAULT '0.00',
  `SALDO_KREDIT_TEMP` decimal(15,2) DEFAULT '0.00',
  `SALDO_AKHIR_TEMP` decimal(15,2) DEFAULT '0.00',
  `TANGGAL_TEMP` date DEFAULT NULL,
  `SALDO_AKHIR_TEMP1` decimal(15,2) DEFAULT '0.00',
  `SALDO_AKHIR_TEMP2` decimal(15,2) DEFAULT '0.00',
  `SALDO_AKHIR_TEMP3` decimal(15,2) DEFAULT '0.00',
  `SALDO_AKHIR_TEMP4` decimal(15,2) DEFAULT '0.00',
  `SALDO_AKHIR_TEMP5` decimal(15,2) DEFAULT '0.00',
  `SALDO_AKHIR_TEMP6` decimal(15,2) DEFAULT '0.00',
  `SALDO_AKHIR_TEMP7` decimal(15,2) DEFAULT '0.00',
  `SALDO_AKHIR_TEMP8` decimal(15,2) DEFAULT '0.00',
  `SALDO_AKHIR_TEMP9` decimal(15,2) DEFAULT '0.00',
  `SALDO_AKHIR_TEMP10` decimal(15,2) DEFAULT '0.00',
  `SALDO_AKHIR_TEMP11` decimal(15,2) DEFAULT '0.00',
  `SALDO_AKHIR_TEMP12` decimal(15,2) DEFAULT '0.00',
  `TANGGAL_TEMP1` date DEFAULT NULL,
  `TANGGAL_TEMP2` date DEFAULT NULL,
  `rencana` decimal(18,2) DEFAULT NULL,
  `KODE_ALTERNATIF` char(20) DEFAULT NULL,
  `KODE_KONSOLIDASI` char(20) DEFAULT NULL,
  `SALDO_AWAL1` decimal(18,2) DEFAULT NULL,
  `SALDO_AWAL2` decimal(18,2) DEFAULT NULL,
  `SALDO_AWAL3` decimal(18,2) DEFAULT NULL,
  `SALDO_AWAL4` decimal(18,2) DEFAULT NULL,
  `SALDO_AWAL5` decimal(18,2) DEFAULT NULL,
  `SALDO_AWAL6` decimal(18,2) DEFAULT NULL,
  `SALDO_AWAL7` decimal(18,2) DEFAULT NULL,
  `SALDO_AWAL8` decimal(18,2) DEFAULT NULL,
  `SALDO_AWAL9` decimal(18,2) DEFAULT NULL,
  `SALDO_AWAL10` decimal(18,2) DEFAULT NULL,
  `SALDO_AWAL11` decimal(18,2) DEFAULT NULL,
  `SALDO_AWAL12` decimal(18,2) DEFAULT NULL,
  `saldo_001` decimal(18,2) DEFAULT NULL,
  `saldo_002` decimal(18,2) DEFAULT NULL,
  `saldo_003` decimal(18,2) DEFAULT NULL,
  `saldo_004` decimal(18,2) DEFAULT NULL,
  `saldo_005` decimal(18,2) DEFAULT NULL,
  `saldo_006` decimal(18,2) DEFAULT NULL,
  `saldo_007` decimal(18,2) DEFAULT NULL,
  `saldo_008` decimal(18,2) DEFAULT NULL,
  `saldo_009` decimal(18,2) DEFAULT NULL,
  `saldo_010` decimal(18,2) DEFAULT NULL,
  `saldo_011` decimal(18,2) DEFAULT NULL,
  `saldo_012` decimal(18,2) DEFAULT NULL,
  `saldo_013` decimal(18,2) DEFAULT NULL,
  `saldo_kons` decimal(18,2) DEFAULT NULL,
  `ID_PERK` int(11) NOT NULL,
  `ID_INDUK` int(11) NOT NULL,
  `rencana_01` decimal(18,2) DEFAULT NULL,
  `rencana_02` decimal(18,2) DEFAULT NULL,
  `rencana_03` decimal(18,2) DEFAULT NULL,
  `rencana_04` decimal(18,2) DEFAULT NULL,
  `rencana_05` decimal(18,2) DEFAULT NULL,
  `rencana_06` decimal(18,2) DEFAULT NULL,
  `rencana_07` decimal(18,2) DEFAULT NULL,
  `rencana_08` decimal(18,2) DEFAULT NULL,
  `rencana_09` decimal(18,2) DEFAULT NULL,
  `rencana_10` decimal(18,2) DEFAULT NULL,
  `rencana_11` decimal(18,2) DEFAULT NULL,
  `rencana_12` decimal(18,2) DEFAULT NULL,
  `realisasi_bulanan` decimal(18,2) DEFAULT NULL,
  `saldo_tahun_lalu` decimal(18,2) DEFAULT NULL,
  `kode_kantor_perk` char(3) DEFAULT NULL,
  `tahun` int(11) DEFAULT NULL,
  `SANDI_BI` char(10) DEFAULT NULL,
  `My150111111845` decimal(15,2) DEFAULT '0.00',
  PRIMARY KEY (`KODE_PERK`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `tab_produk`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `tab_produk` (
  `KODE_PRODUK` char(3) NOT NULL DEFAULT '',
  `DESKRIPSI_PRODUK` char(40) DEFAULT NULL,
  `SUKU_BUNGA_DEFAULT` decimal(5,2) DEFAULT NULL,
  `PPH_DEFAULT` decimal(5,2) DEFAULT NULL,
  `KODE_PERK_HUTANG_POKOK` char(20) DEFAULT NULL,
  `KODE_PERK_HUTANG_BUNGA` char(20) DEFAULT NULL,
  `KODE_PERK_BIAYA_BUNGA` char(20) DEFAULT NULL,
  `KODE_PERK_PAJAK_BUNGA` char(20) DEFAULT NULL,
  `KODE_PERK_PEND_ADM` char(20) DEFAULT NULL,
  `KODE_PERK_PEND_PENUTUPAN` char(20) DEFAULT NULL,
  `SETORAN_MINIMUM_DEFAULT` decimal(18,2) DEFAULT NULL,
  `SALDO_MINIMUM_DEFAULT` decimal(18,2) DEFAULT NULL,
  `TYPE_BUNGA` char(35) DEFAULT NULL,
  `SALDO_MIN_BUNGA` decimal(18,2) DEFAULT NULL,
  `ADM_PER_BULAN` decimal(18,2) DEFAULT NULL,
  `SALDO_AKHIR_TEMP1` decimal(15,2) DEFAULT '0.00',
  `SALDO_AKHIR_TEMP2` decimal(15,2) DEFAULT '0.00',
  `SALDO_AKHIR_TEMP3` decimal(15,2) DEFAULT '0.00',
  `SALDO_AKHIR_TEMP4` decimal(15,2) DEFAULT '0.00',
  `SALDO_AKHIR_TEMP5` decimal(15,2) DEFAULT '0.00',
  `TANGGAL_TEMP1` date DEFAULT NULL,
  `JML_REKENING_TEMP` int(11) DEFAULT NULL,
  `PERSEN_TEMP` decimal(5,2) DEFAULT NULL,
  `TANGGAL_TEMP2` date DEFAULT NULL,
  `KODE_PERK_KAS` char(20) DEFAULT NULL,
  `methode_hitung_bunga` char(6) DEFAULT NULL,
  `FORMAT_BUKU` int(11) DEFAULT NULL,
  `FORMAT_KARTU` int(11) DEFAULT NULL,
  `ADM_PENUTUPAN` decimal(18,2) DEFAULT NULL,
  `kode_simpanan` char(3) DEFAULT NULL,
  `no_rekening_temp` char(30) DEFAULT NULL,
  `JENIS` char(3) DEFAULT NULL,
  `TOTAL_SIMPANAN_POKOK` decimal(15,2) DEFAULT '0.00',
  `POTONGAN` decimal(15,2) DEFAULT '0.00',
  `min_kena_pajak` decimal(18,2) DEFAULT NULL,
  `adm_tab_pasif` decimal(18,2) DEFAULT NULL,
  `JKW_tab_pasif` int(11) DEFAULT NULL,
  PRIMARY KEY (`KODE_PRODUK`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `tab_kode_trans`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `tab_kode_trans` (
  `KODE_TRANS` char(3) NOT NULL,
  `SANDI_TRANS_DEFAULT` char(3) DEFAULT NULL,
  `TOB` char(1) DEFAULT NULL,
  `DESKRIPSI_TRANS` char(50) DEFAULT NULL,
  `DESKRIPSI_TRANS1` char(50) DEFAULT NULL,
  `DESKRIPSI_TRANS2` char(50) DEFAULT NULL,
  `DESKRIPSI_TRANS3` char(50) DEFAULT NULL,
  `keterangan_trans` char(100) DEFAULT NULL,
  PRIMARY KEY (`KODE_TRANS`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `nasabah`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `nasabah` (
  `NASABAH_ID` varchar(20) NOT NULL,
  `NAMA_NASABAH` char(100) DEFAULT NULL,
  `ALAMAT` char(100) DEFAULT NULL,
  `TELPON` char(50) DEFAULT NULL,
  `JENIS_KELAMIN` char(2) DEFAULT NULL,
  `TEMPATLAHIR` varchar(50) DEFAULT NULL,
  `TGLLAHIR` date DEFAULT NULL,
  `JENIS_ID` char(1) DEFAULT NULL,
  `NO_ID` varchar(30) DEFAULT NULL,
  `KETERANGAN` varchar(50) DEFAULT NULL,
  `KODE_GROUP1` char(3) DEFAULT NULL,
  `KODE_GROUP2` char(3) DEFAULT NULL,
  `KODE_GROUP3` char(3) DEFAULT NULL,
  `KODE_AGAMA` varchar(10) DEFAULT NULL,
  `DESA` varchar(50) DEFAULT NULL,
  `KECAMATAN` varchar(50) DEFAULT NULL,
  `KOTA_KAB` varchar(20) DEFAULT NULL,
  `PROPINSI` varchar(20) DEFAULT NULL,
  `WARIS_NAMA` char(40) DEFAULT NULL,
  `WARIS_ALAMAT` char(100) DEFAULT NULL,
  `WARIS_TELP` char(20) DEFAULT NULL,
  `VERIFIKASI` char(1) DEFAULT NULL,
  `HP` char(50) DEFAULT NULL,
  `TGL_REGISTER` date DEFAULT NULL,
  `PHOTO` longblob,
  `TANDATANGAN` blob,
  `NAMA_IBU_KANDUNG` varchar(35) DEFAULT NULL,
  `NAMA_ALIAS` char(50) DEFAULT NULL,
  `NPWP` char(20) DEFAULT NULL,
  `STATUS_GELAR` char(4) DEFAULT NULL,
  `KET_STATUS` char(50) DEFAULT NULL,
  `JENIS_DEBITUR` char(1) DEFAULT NULL,
  `TEMPAT_BADAN_USAHA` char(50) DEFAULT NULL,
  `TGL_AKTE_AWAL` date DEFAULT NULL,
  `NO_AKTE_AWAL` char(30) DEFAULT NULL,
  `NO_PASPOR` char(30) DEFAULT NULL,
  `kodepos` char(5) DEFAULT NULL,
  `DIN` varchar(100) DEFAULT NULL,
  `KODE_KANTOR` char(4) DEFAULT NULL,
  `USERID` int(11) DEFAULT NULL,
  `WARIS_TGL_LAHIR` date DEFAULT NULL,
  `WARIS_SEX` char(1) DEFAULT NULL,
  `WARIS_HUB` char(20) DEFAULT NULL,
  `WARIS2_NAMA` char(40) DEFAULT NULL,
  `WARIS2_ALAMAT` char(100) DEFAULT NULL,
  `WARIS2_TGL_LAHIR` date DEFAULT NULL,
  `WARIS2_SEX` char(1) DEFAULT NULL,
  `WARIS2_HUB` char(20) DEFAULT NULL,
  `WARIS3_NAMA` char(40) DEFAULT NULL,
  `WARIS3_ALAMAT` char(100) DEFAULT NULL,
  `WARIS3_TGL_LAHIR` date DEFAULT NULL,
  `WARIS3_SEX` char(1) DEFAULT NULL,
  `WARIS3_HUB` char(20) DEFAULT NULL,
  `ALAMAT_KTP` char(200) DEFAULT NULL,
  `ALAMAT_SURAT` char(200) DEFAULT NULL,
  `EMAIL` char(50) DEFAULT NULL,
  `ALAMAT_KANTOR` char(200) DEFAULT NULL,
  `NAMA_KANTOR` char(75) DEFAULT NULL,
  `NAMA_INSTANSI` char(75) DEFAULT NULL,
  `TELPON_KANTOR` char(50) DEFAULT NULL,
  `kode_area` char(4) DEFAULT NULL,
  `negara_domisili` char(3) DEFAULT NULL,
  `gol_debitur` char(3) DEFAULT NULL,
  `sandi_pekerjaan` char(3) DEFAULT NULL,
  `tempat_bekerja` char(50) DEFAULT NULL,
  `bidang_usaha` char(5) DEFAULT NULL,
  `hub_dgn_bank` char(4) DEFAULT NULL,
  `langgar_bmpk` char(1) DEFAULT NULL,
  `lampaui_bmpk` char(1) DEFAULT NULL,
  `MASA_BERLAKU_KTP` date DEFAULT NULL,
  `tujuan_pembukaan_rekening_tab` char(100) DEFAULT NULL,
  `penghasilan_utama` decimal(18,2) DEFAULT NULL,
  `kode_sumber_penghasilan` char(3) DEFAULT NULL,
  `kode_pemasukan_per_bulan` char(3) DEFAULT NULL,
  `kode_frek_pemasukan_per_bulan` char(3) DEFAULT NULL,
  `kode_pengeluaran_per_bulan` char(3) DEFAULT NULL,
  `kode_frek_pengeluaran_per_bulan` char(3) DEFAULT NULL,
  `kode_sumber_dana_untuk_setoran` char(3) DEFAULT NULL,
  `tujuan_penggunaan_dana` char(100) DEFAULT NULL,
  `nasabah_alternatif` char(20) DEFAULT NULL,
  `NAMA_NASABAH_SID` char(100) DEFAULT NULL,
  `NAMA_SUAMI_ATAU_ISTRI` char(100) DEFAULT NULL,
  `TGL_LAHIR_SUAMI_ATAU_ISTRI` date DEFAULT NULL,
  `TGL_PERNIKAHAN_SUAMI_ATAU_ISTRI` date DEFAULT NULL,
  `HOBI` char(75) DEFAULT NULL,
  `NAMA_ANAK1` char(100) DEFAULT NULL,
  `TGL_LAHIR_ANAK1` date DEFAULT NULL,
  `NAMA_ANAK2` char(100) DEFAULT NULL,
  `TGL_LAHIR_ANAK2` date DEFAULT NULL,
  `NAMA_ANAK3` char(100) DEFAULT NULL,
  `TGL_LAHIR_ANAK3` date DEFAULT NULL,
  `NAMA_ANAK4` char(100) DEFAULT NULL,
  `TGL_LAHIR_ANAK4` date DEFAULT NULL,
  `NAMA_ANAK5` char(100) DEFAULT NULL,
  `TGL_LAHIR_ANAK5` date DEFAULT NULL,
  `NAMA_ANAK6` char(100) DEFAULT NULL,
  `TGL_LAHIR_ANAK6` date DEFAULT NULL,
  `NAMA_ANAK7` char(100) DEFAULT NULL,
  `TGL_LAHIR_ANAK7` date DEFAULT NULL,
  `NAMA_PERUSAHAAN` char(100) DEFAULT NULL,
  `ALAMAT_PERUSAHAAN` char(125) DEFAULT NULL,
  `TELPON_PERUSAHAAN` char(50) DEFAULT NULL,
  `FAX_PERUSAHAAN` char(50) DEFAULT NULL,
  `NAMA_PEJABAT1` char(100) DEFAULT NULL,
  `TEMPAT_LAHIR_PEJABAT1` char(50) DEFAULT NULL,
  `TGL_LAHIR_PEJABAT1` date DEFAULT NULL,
  `ALAMAT_PEJABAT1` char(125) DEFAULT NULL,
  `TELPON_PEJABAT1` char(50) DEFAULT NULL,
  `NAMA_PEJABAT2` char(100) DEFAULT NULL,
  `TEMPAT_LAHIR_PEJABAT2` char(50) DEFAULT NULL,
  `TGL_LAHIR_PEJABAT2` date DEFAULT NULL,
  `ALAMAT_PEJABAT2` char(125) DEFAULT NULL,
  `TELPON_PEJABAT2` char(50) DEFAULT NULL,
  `kode_group4` char(3) DEFAULT NULL,
  `kode_group5` char(3) DEFAULT NULL,
  `ALAMAT2` char(100) DEFAULT NULL,
  `FLAG_SID` char(1) DEFAULT NULL,
  `NO_REK_BANK` char(50) DEFAULT NULL,
  PRIMARY KEY (`NASABAH_ID`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = latin1 */ ;
/*!50003 SET character_set_results = latin1 */ ;
/*!50003 SET collation_connection  = latin1_swedish_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50003 TRIGGER nasabah_before_del_tr BEFORE DELETE ON nasabah FOR EACH ROW
BEGIN
    DECLARE n INTEGER;
    SELECT COUNT(nasabah_id) INTO n FROM tabung WHERE nasabah_id = OLD.nasabah_id;
    IF n > 0 THEN
        CALL MyErrorSP('Nasabah ID ini digunakan di table TABUNG. Tidak boleh dihapus!');
    END IF;
    SELECT COUNT(nasabah_id) INTO n FROM kredit WHERE nasabah_id = OLD.nasabah_id;
    IF n > 0 THEN
        CALL MyErrorSP('Nasabah ID ini digunakan di table KREDIT. Tidak boleh dihapus!');
    END IF;
    SELECT COUNT(nasabah_id) INTO n FROM deposito WHERE nasabah_id = OLD.nasabah_id;
    IF n > 0 THEN
        CALL MyErrorSP('Nasabah ID ini digunakan di table DEPOSITO. Tidak boleh dihapus!');
    END IF;
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
DROP TABLE IF EXISTS `tabung`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `tabung` (
  `NO_REKENING` char(20) NOT NULL COMMENT 'nomor rekening tabungan',
  `NO_ALTERNATIF` char(20) DEFAULT NULL,
  `NASABAH_ID` char(20) DEFAULT NULL COMMENT 'nomor keanggotaan (DIN - Debitur Identification Number)',
  `KODE_PRODUK` char(3) DEFAULT NULL COMMENT 'kode produk tabungan',
  `KODE_BI_PEMILIK` char(3) DEFAULT NULL COMMENT 'kode pemilik (untuk pengelompokan laporan ke Bank Indonesia)',
  `SUKU_BUNGA` decimal(5,2) DEFAULT NULL,
  `PERSEN_PPH` decimal(5,2) DEFAULT NULL,
  `TGL_REGISTER` date DEFAULT NULL,
  `SALDO_AKHIR` decimal(18,2) DEFAULT NULL,
  `SALDO_EFEKTIF_BLN_INI` decimal(18,2) DEFAULT NULL,
  `SUKU_BUNGA_EFEKTIF_BLN_INI` decimal(5,2) DEFAULT NULL,
  `BUNGA_BLN_INI` decimal(18,2) DEFAULT NULL,
  `PAJAK_BLN_INI` decimal(20,2) DEFAULT NULL,
  `ADM_BLN_INI` decimal(18,2) DEFAULT NULL,
  `KODE_GROUP1` char(5) DEFAULT NULL,
  `KODE_GROUP2` char(5) DEFAULT NULL,
  `KODE_GROUP3` char(5) DEFAULT NULL,
  `KETERANGAN` char(40) DEFAULT NULL,
  `MINIMUM` decimal(18,2) DEFAULT NULL,
  `LAST_TGL_ADM` date DEFAULT NULL,
  `SETORAN_MINIMUM` decimal(18,2) DEFAULT NULL,
  `TGL_JT` date DEFAULT NULL,
  `SETORAN_PER_BLN` decimal(18,2) DEFAULT NULL,
  `JKW` int(11) DEFAULT NULL,
  `LAST_TGL_TRANS` date DEFAULT NULL,
  `ABP` smallint(6) DEFAULT NULL,
  `BARIS_BUKU` int(11) DEFAULT NULL,
  `BARIS_KARTU` int(11) DEFAULT NULL,
  `BARIS_BUKU_ALT` int(11) DEFAULT NULL,
  `BARIS_KARTU_ALT` int(11) DEFAULT NULL,
  `VERIFIKASI` char(1) DEFAULT NULL,
  `MIGRASI_SALDO_AWAL` decimal(18,4) DEFAULT NULL,
  `STATUS` smallint(6) DEFAULT NULL,
  `SETORAN_WAJIB` decimal(18,2) DEFAULT NULL,
  `ADM_PER_BLN` decimal(18,2) DEFAULT NULL,
  `STATUS_EFEKTIF_BLN_INI` char(1) DEFAULT NULL,
  `SALDO_AKHIR_TEMP1` decimal(15,2) DEFAULT NULL,
  `SALDO_AKHIR_TEMP2` decimal(15,2) DEFAULT NULL,
  `SALDO_AKHIR_TEMP3` decimal(15,2) DEFAULT NULL,
  `SALDO_AKHIR_TEMP4` decimal(15,2) DEFAULT NULL,
  `SALDO_AKHIR_TEMP5` decimal(15,2) DEFAULT NULL,
  `TANGGAL_TEMP1` date DEFAULT NULL,
  `TANGGAL_TEMP2` date DEFAULT NULL,
  `PERSEN_PPH_EFEKTIF_BLN_INI` decimal(5,2) DEFAULT NULL,
  `TANGGAL_TEMP3` date DEFAULT NULL,
  `TANGGAL_TEMP4` date DEFAULT NULL,
  `TANGGAL_TEMP5` date DEFAULT NULL,
  `NO_REK_JAM_KREDIT` char(20) DEFAULT NULL,
  `SALDO_JAM_KREDIT` decimal(18,2) DEFAULT NULL,
  `BUNGA_NASABAH` decimal(18,2) DEFAULT NULL,
  `BUNGA_PROMOSI` decimal(18,2) DEFAULT NULL,
  `KODE_KANTOR` char(4) DEFAULT NULL,
  `KODE_INTEGRASI` char(3) DEFAULT NULL,
  `no_rekening_baru` char(20) DEFAULT NULL,
  `USERID` int(11) DEFAULT NULL,
  `SETORAN_AWAL` decimal(18,2) DEFAULT NULL,
  `P2P_STATUS` int(11) DEFAULT NULL,
  `target_nominal` decimal(18,2) DEFAULT NULL,
  `JML_UNDIAN` int(11) DEFAULT NULL,
  `NOREK_TAB_PROGRAM` char(20) DEFAULT NULL,
  `SALDO_AKHIR_TITIPAN_BUNGA` decimal(18,2) DEFAULT NULL,
  `MIGRASI_SALDO_AWAL_TITIPAN` decimal(18,2) DEFAULT NULL,
  `tunggakan_setoran` decimal(18,2) DEFAULT NULL,
  `saldo_seharusnya` decimal(18,2) DEFAULT NULL,
  `ft_tunggakan` int(11) DEFAULT NULL,
  `saldo_penyesuaian` decimal(18,2) DEFAULT NULL,
  `kode_bi_lokasi` char(3) DEFAULT NULL,
  `POTONGAN_TABUNGAN` decimal(15,2) DEFAULT NULL,
  `POTONGAN_SP` decimal(15,2) DEFAULT NULL,
  `POTONGAN_SW` decimal(15,2) DEFAULT NULL,
  `POTONGAN_SS` decimal(15,2) DEFAULT NULL,
  `POTONGAN_LAINNYA` decimal(15,2) DEFAULT NULL,
  `saldo_titipan_pokok` decimal(18,2) DEFAULT NULL,
  `migrasi_saldo_titipan_pokok` decimal(18,2) DEFAULT NULL,
  `setoran_insentif_per_bln` decimal(18,2) DEFAULT NULL,
  `migrasi_titipan_bunga_ks` decimal(18,2) DEFAULT NULL,
  `saldo_titipan_bunga_ks` decimal(18,2) DEFAULT NULL,
  `potongan_tab` decimal(18,2) DEFAULT NULL,
  `adm_tab_pasif_bln_ini` decimal(18,2) DEFAULT NULL,
  PRIMARY KEY (`NO_REKENING`),
  KEY `NASABAH_ID` (`NASABAH_ID`),
  KEY `KODE_PRODUK` (`KODE_PRODUK`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = latin1 */ ;
/*!50003 SET character_set_results = latin1 */ ;
/*!50003 SET collation_connection  = latin1_swedish_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50003 TRIGGER tabung_before_del_tr BEFORE DELETE ON tabung FOR EACH ROW
BEGIN
    DECLARE n INTEGER;
    SELECT COUNT(no_rekening) INTO n FROM tabtrans WHERE no_rekening = OLD.no_rekening;
    IF n > 0 THEN
        CALL MyErrorSP('No. Rekening sudah digunakan di table TABTRANS. Tidak boleh dihapus!');
    END IF;
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
DROP TABLE IF EXISTS `tabtrans`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `tabtrans` (
  `TABTRANS_ID` int(11) NOT NULL,
  `TGL_TRANS` date DEFAULT NULL,
  `NO_REKENING` char(20) DEFAULT NULL,
  `KODE_TRANS` char(3) DEFAULT NULL,
  `MY_KODE_TRANS` smallint(6) DEFAULT NULL,
  `POKOK` decimal(18,4) DEFAULT NULL,
  `ADM` decimal(18,2) DEFAULT NULL,
  `KUITANSI` char(20) DEFAULT NULL,
  `USERID` int(11) DEFAULT NULL,
  `KETERANGAN` char(120) DEFAULT NULL,
  `VERIFIKASI` char(1) DEFAULT NULL,
  `MODUL_ID_SOURCE` char(3) DEFAULT NULL,
  `TRANS_ID_SOURCE` int(11) DEFAULT NULL,
  `TOB` char(1) DEFAULT NULL,
  `PRINT_BUKU` char(1) DEFAULT NULL,
  `PRINT_KARTU` char(1) DEFAULT NULL,
  `TABTRANS_TAG` int(11) DEFAULT NULL,
  `SANDI_TRANS` char(3) DEFAULT NULL,
  `OTORISASI` int(11) DEFAULT NULL,
  `FLAG` smallint(6) DEFAULT NULL,
  `KODE_PERK_OB` char(20) DEFAULT NULL,
  `KODE_PERK_RAK` char(20) DEFAULT NULL,
  `NO_REKENING_VS` char(20) DEFAULT NULL,
  `POSTED_TO_GL` tinyint(1) DEFAULT '1',
  `KODE_KOLEKTOR` char(3) DEFAULT NULL,
  `KODE_KANTOR` char(4) DEFAULT NULL,
  `counter_sign` int(11) DEFAULT NULL,
  `ADM_PENUTUPAN` decimal(18,2) DEFAULT NULL,
  `common_id` int(11) DEFAULT NULL,
  `TITIPAN_BUNGA` decimal(18,2) DEFAULT NULL,
  `jam` time DEFAULT NULL,
  `ip_add` char(35) DEFAULT NULL,
  `flag_insentif` char(1) DEFAULT NULL,
  `flag_jt` char(1) DEFAULT NULL,
  PRIMARY KEY (`TABTRANS_ID`),
  KEY `TGL_TRANS` (`TGL_TRANS`),
  KEY `NO_REKENING` (`NO_REKENING`),
  KEY `MY_KODE_TRANS` (`MY_KODE_TRANS`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `kredit`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `kredit` (
  `NO_REKENING` char(25) NOT NULL,
  `NO_ALTERNATIF` char(25) DEFAULT NULL,
  `NASABAH_ID` char(20) DEFAULT NULL,
  `PENJAMIN` char(25) DEFAULT NULL,
  `PEKERJAAN_PENJAMIN` char(25) DEFAULT NULL,
  `ALAMAT_PENJAMIN` char(100) DEFAULT NULL,
  `BI_GOL_PENJAMIN` char(3) DEFAULT NULL,
  `BI_SIFAT` char(1) DEFAULT NULL,
  `BI_JENIS_PENGGUNAAN` char(2) DEFAULT NULL,
  `BI_GOL_DEBITUR` char(3) DEFAULT NULL,
  `BI_SEKTOR_EKONOMI` char(4) DEFAULT NULL,
  `JML_PINJAMAN` decimal(18,2) DEFAULT NULL,
  `JML_MARK_UP` decimal(18,2) DEFAULT NULL,
  `SUKU_BUNGA_PER_TAHUN` decimal(5,2) DEFAULT NULL,
  `SATUAN_WAKTU_ANGSURAN` char(1) DEFAULT NULL,
  `PERIODE_ANGSURAN` int(11) DEFAULT NULL,
  `JML_ANGSURAN` int(11) DEFAULT NULL,
  `kode_integrasi` char(5) DEFAULT NULL,
  `TYPE_KREDIT` char(3) DEFAULT NULL,
  `TGL_REALISASI` date DEFAULT NULL,
  `TGL_JATUH_TEMPO` date DEFAULT NULL,
  `PROVISI` decimal(18,2) DEFAULT NULL,
  `TABUNGAN` decimal(18,2) DEFAULT NULL,
  `MATERAI` decimal(18,2) DEFAULT NULL,
  `PREMI` decimal(18,2) DEFAULT NULL,
  `NOTARIEL` decimal(18,2) DEFAULT NULL,
  `ADM_LAINNYA` decimal(18,2) DEFAULT NULL,
  `KODE_GROUP1` char(5) DEFAULT NULL,
  `KODE_GROUP2` char(5) DEFAULT NULL,
  `KODE_GROUP3` char(5) DEFAULT NULL,
  `KETERANGAN` char(40) DEFAULT NULL,
  `MIGRASI_POKOK_SALDO_AWAL` decimal(18,2) DEFAULT NULL,
  `MIGRASI_BUNGA_SALDO_AWAL` decimal(18,2) DEFAULT NULL,
  `MIGRASI_BUNGA_TUNGGAKAN_AWAL` decimal(18,2) DEFAULT NULL,
  `MIGRASI_DENDA_TUNGGAKAN_AWAL` decimal(18,2) DEFAULT NULL,
  `MIGRASI_ADMIN_TUNGGAKAN_AWAL` decimal(18,2) DEFAULT NULL,
  `POKOK_SALDO_AKHIR` decimal(18,2) DEFAULT NULL,
  `BUNGA_SALDO_AKHIR` decimal(18,2) DEFAULT NULL,
  `USERID` smallint(6) DEFAULT NULL,
  `NOREK_TABUNGAN` char(20) DEFAULT NULL,
  `VERIFIKASI` char(1) DEFAULT NULL,
  `TGL_TAGIHAN` smallint(6) DEFAULT NULL,
  `STATUS` smallint(6) DEFAULT '0',
  `PERC_DENDA` decimal(5,2) DEFAULT NULL,
  `ADM_PER_BLN` decimal(15,2) DEFAULT NULL,
  `KOLEKTIBILITAS` smallint(6) DEFAULT NULL,
  `NAMA_PASANGAN` char(25) DEFAULT NULL,
  `ALAMAT_PASANGAN` char(50) DEFAULT NULL,
  `PEKERJAAN_PASANGAN` char(25) DEFAULT NULL,
  `STATUS_PASANGAN` char(10) DEFAULT 'Isteri',
  `JENIS_AGUNAN` char(10) DEFAULT '1',
  `KUANTUM_AGUNAN` smallint(6) DEFAULT NULL,
  `IKATAN_AGUNAN` char(1) DEFAULT NULL,
  `NILAI_TAKSASI_AGUNAN` decimal(18,2) DEFAULT NULL,
  `KODE_ASURANSI` char(3) DEFAULT NULL,
  `NILAI_ASURANSI` decimal(18,2) DEFAULT NULL,
  `AGUNAN_ID1` char(20) DEFAULT NULL,
  `AGUNAN_ID2` char(20) DEFAULT NULL,
  `AGUNAN_ID3` char(20) DEFAULT NULL,
  `AGUNAN_ID4` char(20) DEFAULT NULL,
  `IS_ADVANCE` char(1) DEFAULT '0',
  `SALDO_AKHIR_TEMP1` decimal(15,2) DEFAULT NULL,
  `SALDO_AKHIR_TEMP2` decimal(15,2) DEFAULT NULL,
  `SALDO_AKHIR_TEMP3` decimal(15,2) DEFAULT NULL,
  `SALDO_AKHIR_TEMP4` decimal(15,2) DEFAULT NULL,
  `SALDO_AKHIR_TEMP5` decimal(15,2) DEFAULT NULL,
  `SALDO_AKHIR_TEMP6` decimal(15,2) DEFAULT NULL,
  `SALDO_AKHIR_TEMP7` decimal(15,2) DEFAULT NULL,
  `SALDO_AKHIR_TEMP8` decimal(15,2) DEFAULT NULL,
  `SALDO_AKHIR_TEMP9` decimal(15,2) DEFAULT NULL,
  `SALDO_AKHIR_TEMP10` decimal(15,2) DEFAULT NULL,
  `SALDO_AKHIR_TEMP11` decimal(15,2) DEFAULT NULL,
  `SALDO_AKHIR_TEMP12` decimal(15,2) DEFAULT NULL,
  `SALDO_AKHIR_TEMP13` decimal(15,2) DEFAULT NULL,
  `SALDO_AKHIR_TEMP14` decimal(15,2) DEFAULT NULL,
  `JML_ANGSURAN_TEMP1` int(11) DEFAULT NULL,
  `JML_ANGSURAN_TEMP2` int(11) DEFAULT NULL,
  `JML_ANGSURAN_TEMP3` int(11) DEFAULT NULL,
  `JML_ANGSURAN_TEMP4` int(11) DEFAULT NULL,
  `TANGGAL_TEMP1` date DEFAULT NULL,
  `TANGGAL_TEMP2` date DEFAULT NULL,
  `TYPE_KOLEK` char(3) DEFAULT 'BUL',
  `FT_POKOK_TEMP1` int(11) DEFAULT NULL,
  `FT_BUNGA_TEMP1` int(11) DEFAULT NULL,
  `KOLEKTIBILITAS_TEMP` char(2) DEFAULT NULL,
  `GRACE_PERIOD` int(11) DEFAULT NULL,
  `NOREK_TAWAB` char(20) DEFAULT NULL,
  `KODE_SUMBER_DANA` char(3) DEFAULT NULL,
  `POTONGAN_POKOK` decimal(15,2) DEFAULT NULL,
  `POTONGAN_BUNGA` decimal(15,2) DEFAULT NULL,
  `POTONGAN_TABUNGAN` decimal(15,2) DEFAULT NULL,
  `POTONGAN_ANGS_KE` int(3) DEFAULT '0',
  `AGUNAN_ID5` char(20) DEFAULT NULL,
  `DEBIUS` smallint(6) DEFAULT '0',
  `AGUNAN_DESC` char(224) DEFAULT NULL,
  `TGL_LUNAS` date DEFAULT NULL,
  `POTONGAN_DENDA` decimal(15,2) DEFAULT NULL,
  `PHOTO_LOKASI` longblob,
  `PHOTO_JAMINAN` longblob,
  `RECHEDULLING` int(11) DEFAULT NULL,
  `SALDO_AWAL_PROVISI` decimal(15,2) DEFAULT NULL,
  `NOMIN_YAD` decimal(18,2) DEFAULT NULL,
  `BUNGA_YAD` decimal(18,2) DEFAULT NULL,
  `tunggakan_bunga` decimal(18,2) DEFAULT NULL,
  `MIg_tunggakan_bunga` decimal(18,2) DEFAULT NULL,
  `SALDO_AWAL_PYD` decimal(15,2) DEFAULT NULL,
  `KODE_KANTOR` char(4) DEFAULT NULL,
  `SALDO_AKHIR_PROVISI` decimal(15,2) DEFAULT NULL,
  `AMORTISASI_BLN_INI` decimal(15,2) DEFAULT NULL,
  `KOREKSI_SALDO_AKHIR_PROVISI` decimal(15,2) DEFAULT NULL,
  `TGL_DEBIUS` date DEFAULT NULL,
  `SALDO_DEBIUS` decimal(15,2) DEFAULT NULL,
  `SIMP_YG_DIJAMINKAN` decimal(15,2) DEFAULT NULL,
  `PERSEN_DIJAMINKAN` decimal(5,2) DEFAULT NULL,
  `NISBAH_PEMINJAM` decimal(3,0) DEFAULT NULL,
  `NISBAH_LEMBAGA` decimal(3,0) DEFAULT NULL,
  `NISBAH_PROYEKSI` decimal(18,2) DEFAULT NULL,
  `SALDO_PENYESUAIAN` decimal(18,2) DEFAULT NULL,
  `CAD_KODPFO` char(3) DEFAULT NULL,
  `CAD` char(5) DEFAULT NULL,
  `CAD2` char(4) DEFAULT NULL,
  `kode_produk` char(5) DEFAULT NULL,
  `no_rekening_baru` char(20) DEFAULT NULL,
  `no_rekening_tab` char(20) DEFAULT NULL,
  `nilai_njop_agunan` decimal(18,2) DEFAULT NULL,
  `kolek_reschedulling` char(2) DEFAULT NULL,
  `PERSEN_PENJAMIN` decimal(5,2) DEFAULT NULL,
  `FT_JT_TEMP` int(3) DEFAULT NULL,
  `NOREK_DEPOSITO` char(20) DEFAULT NULL,
  `DEP_Yg_DIJAMINKAN` decimal(18,2) DEFAULT NULL,
  `ACCRU_YAD_TEMP` decimal(18,2) DEFAULT NULL,
  `NOMIN_YAD_TEMP` decimal(18,2) DEFAULT NULL,
  `BUNGA_YAD_TEMP` decimal(18,2) DEFAULT NULL,
  `saldo_bunga_yad` decimal(18,2) DEFAULT NULL,
  `SALDO_JAM_KREDIT` decimal(18,2) DEFAULT NULL,
  `rek_tab_premi` char(20) DEFAULT NULL,
  `rek_tab_notariel` char(20) DEFAULT NULL,
  `NO_SPK` char(30) DEFAULT NULL,
  `POTONGAN_BAYAR_POKOK` decimal(18,2) DEFAULT NULL,
  `POTONGAN_BAYAR_BUNGA` decimal(18,2) DEFAULT NULL,
  `POTONGAN_TGL_TAGIHAN` date DEFAULT NULL,
  `IDENTITAS_PENJAMIN` char(25) DEFAULT NULL,
  `NPWP_PENJAMIN` char(20) DEFAULT NULL,
  `JENIS_FASILITAS` char(4) DEFAULT NULL,
  `SIFAT` char(2) DEFAULT NULL,
  `GOL_KREDIT` char(2) DEFAULT NULL,
  `JEN_PENGGUNAAN` char(2) DEFAULT NULL,
  `SEKTOR_EKONOMI` char(5) DEFAULT NULL,
  `potongan1` decimal(18,2) DEFAULT NULL,
  `potongan2` decimal(18,2) DEFAULT NULL,
  `potongan3` decimal(18,2) DEFAULT NULL,
  `rek_tab_potongan1` char(20) DEFAULT NULL,
  `rek_tab_potongan2` char(20) DEFAULT NULL,
  `rek_tab_potongan3` char(20) DEFAULT NULL,
  `KOLEK_OVERRIDE` char(2) DEFAULT NULL,
  `anggaran_pyad` decimal(18,2) DEFAULT NULL,
  `pengembalian_pyad` decimal(18,2) DEFAULT NULL,
  `migrasi_saldo_akhir_debius` decimal(18,2) DEFAULT NULL,
  `saldo_akhir_denda` decimal(18,2) DEFAULT NULL,
  `NOREK_TABUNGAN_DIJAMIN` char(20) DEFAULT NULL,
  `saldo_akhir_debius` decimal(18,2) DEFAULT NULL,
  `reschedulling_temp1` int(1) DEFAULT NULL,
  `reschedulling_temp` int(1) DEFAULT NULL,
  `plafond` decimal(18,2) DEFAULT NULL,
  `tunggakan_pokok_angs_kolektif` decimal(18,2) DEFAULT NULL,
  `tunggakan_bunga_angs_kolektif` decimal(18,2) DEFAULT NULL,
  `BARIS_KARTU` int(11) DEFAULT NULL,
  `norek_potongan_pelunasan` char(20) DEFAULT NULL,
  `potongan_pelunasan_pokok` decimal(18,2) DEFAULT NULL,
  `potongan_pelunasan_bunga` decimal(18,2) DEFAULT NULL,
  `ANGS_POKOK` decimal(15,2) DEFAULT NULL,
  `ANGS_BUNGA` decimal(15,2) DEFAULT NULL,
  `ANGS_ADM` decimal(15,2) DEFAULT NULL,
  `FLAG_SID` char(1) DEFAULT NULL,
  `norek_potongan_pelunasan1` char(20) DEFAULT NULL,
  `potongan_pelunasan_pokok1` decimal(18,2) DEFAULT NULL,
  `potongan_pelunasan_bunga1` decimal(18,2) DEFAULT NULL,
  `tujuan_usaha` char(100) DEFAULT NULL,
  `alamat_usaha` char(100) DEFAULT NULL,
  `payment` decimal(18,2) DEFAULT NULL,
  PRIMARY KEY (`NO_REKENING`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COMMENT='\r\n';
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `kretrans`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `kretrans` (
  `KRETRANS_ID` int(11) NOT NULL,
  `TGL_TRANS` date DEFAULT NULL,
  `NO_REKENING` char(25) DEFAULT NULL,
  `MY_KODE_TRANS` int(11) DEFAULT NULL,
  `KUITANSI` char(20) DEFAULT NULL,
  `ANGSURAN_KE` int(11) DEFAULT NULL,
  `POKOK` decimal(18,2) DEFAULT NULL,
  `BUNGA` decimal(18,2) DEFAULT NULL,
  `DENDA` decimal(18,2) DEFAULT NULL,
  `PROVISI` decimal(15,2) DEFAULT NULL,
  `MATERAI` decimal(15,2) DEFAULT NULL,
  `PREMI` decimal(15,2) DEFAULT NULL,
  `NOTARIEL` decimal(15,2) DEFAULT NULL,
  `ADM_LAINNYA` decimal(18,2) DEFAULT NULL,
  `TABUNGAN` decimal(15,2) DEFAULT NULL,
  `KETERANGAN` char(100) DEFAULT NULL,
  `VERIFIKASI` char(1) DEFAULT NULL,
  `USERID` int(11) DEFAULT NULL,
  `KODE_TRANS` char(3) DEFAULT NULL,
  `NO_REKENING_TABUNGAN` char(20) DEFAULT NULL,
  `KRETRANS_TAG` int(11) DEFAULT NULL,
  `TOB` char(1) DEFAULT NULL,
  `DEBIUS` smallint(6) DEFAULT '0',
  `pelunasan` char(1) DEFAULT NULL,
  `ACCRUAL` char(1) DEFAULT '',
  `Kolek` char(2) DEFAULT NULL,
  `OTORISASI` int(11) DEFAULT NULL,
  `FLAG` smallint(6) DEFAULT NULL,
  `KODE_KANTOR` char(4) DEFAULT NULL,
  `KODE_PERK_OB` char(20) DEFAULT NULL,
  `KODE_PERK_RAK` char(20) DEFAULT NULL,
  `POSTED_TO_GL` tinyint(1) DEFAULT '1',
  `counter_sign` int(11) DEFAULT NULL,
  `bunga_yad` decimal(18,2) DEFAULT NULL,
  `TRANS_ID_SOURCE` int(11) DEFAULT NULL,
  `MODUL_ID_SOURCE` char(3) DEFAULT NULL,
  `rek_tab_premi` char(20) DEFAULT NULL,
  `rek_tab_notariel` char(20) DEFAULT NULL,
  `kode_kolektor` char(4) DEFAULT NULL,
  `potongan1` decimal(18,2) DEFAULT NULL,
  `potongan2` decimal(18,2) DEFAULT NULL,
  `potongan3` decimal(18,2) DEFAULT NULL,
  `rek_tab_potongan1` char(20) DEFAULT NULL,
  `rek_tab_potongan2` char(20) DEFAULT NULL,
  `rek_tab_potongan3` char(20) DEFAULT NULL,
  `SUKU_BUNGA` decimal(5,2) DEFAULT NULL,
  `JKW` int(11) DEFAULT NULL,
  `PRINT_KARTU` char(1) DEFAULT NULL,
  `jam` time DEFAULT NULL,
  `ip_add` char(35) DEFAULT NULL,
  `flag_pelunasan` char(1) DEFAULT NULL,
  `jml_pinjaman_lama` decimal(18,2) DEFAULT NULL,
  `jml_provisi_lama` decimal(18,2) DEFAULT NULL,
  `suku_bunga_lama` decimal(5,2) DEFAULT NULL,
  PRIMARY KEY (`KRETRANS_ID`),
  KEY `TGL_TRANS` (`TGL_TRANS`),
  KEY `NO_REKENING` (`NO_REKENING`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `transaksi_master`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `transaksi_master` (
  `TRANS_ID` int(11) NOT NULL,
  `KODE_JURNAL` char(3) DEFAULT NULL,
  `NO_BUKTI` char(20) DEFAULT NULL,
  `TGL_TRANS` date DEFAULT NULL,
  `URAIAN` char(110) DEFAULT NULL,
  `MODUL_ID_SOURCE` char(3) DEFAULT NULL,
  `TRANS_ID_SOURCE` int(11) DEFAULT NULL,
  `USERID` int(11) DEFAULT NULL,
  `IS_BANK` char(1) DEFAULT NULL,
  `KODE_KANTOR` char(4) DEFAULT NULL,
  PRIMARY KEY (`TRANS_ID`),
  KEY `transaksi_master_tgl_trans_index` (`TGL_TRANS`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `transaksi_detail`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `transaksi_detail` (
  `TRANS_ID` int(11) NOT NULL DEFAULT '0',
  `MASTER_ID` int(11) DEFAULT NULL,
  `KODE_PERK` char(20) DEFAULT NULL,
  `DEBET` decimal(20,2) DEFAULT NULL,
  `KREDIT` decimal(20,2) DEFAULT NULL,
  PRIMARY KEY (`TRANS_ID`),
  KEY `transaksi_detail_master_id_index` (`MASTER_ID`),
  KEY `transaksi_detail_kode_perk_index` (`KODE_PERK`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = latin1 */ ;
/*!50003 SET character_set_results = latin1 */ ;
/*!50003 SET collation_connection  = latin1_swedish_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50003 TRIGGER transaksi_detail_after_ins_tr AFTER INSERT ON transaksi_detail FOR EACH ROW
BEGIN
    DECLARE cKodePerk CHAR(20);
    DECLARE nDebet, nKredit DOUBLE;
    SET cKodePerk = NEW.kode_perk;
    SET nDebet = NEW.debet;
    SET nKredit = NEW.kredit;
    CALL AccPerkiraanPostSaldoDK(cKodePerk, nDebet, nKredit);
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = latin1 */ ;
/*!50003 SET character_set_results = latin1 */ ;
/*!50003 SET collation_connection  = latin1_swedish_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50003 TRIGGER transaksi_detail_after_upd_tr AFTER UPDATE ON transaksi_detail FOR EACH ROW
BEGIN
    DECLARE cKodePerk CHAR(20);
    DECLARE nDebet, nKredit DOUBLE;
    SET cKodePerk = OLD.kode_perk;
    SET nDebet = OLD.debet * -1;
    SET nKredit = OLD.kredit * -1;
    CALL AccPerkiraanPostSaldoDK(cKodePerk, nDebet, nKredit);
    SET cKodePerk = NEW.kode_perk;
    SET nDebet = NEW.debet;
    SET nKredit = NEW.kredit;
    CALL AccPerkiraanPostSaldoDK(cKodePerk, nDebet, nKredit);
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = latin1 */ ;
/*!50003 SET character_set_results = latin1 */ ;
/*!50003 SET collation_connection  = latin1_swedish_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50003 TRIGGER transaksi_detail_after_del_tr AFTER DELETE ON transaksi_detail FOR EACH ROW
BEGIN
    DECLARE cKodePerk CHAR(20);
    DECLARE nDebet, nKredit DOUBLE;
    SET cKodePerk = OLD.kode_perk;
    SET nDebet = OLD.debet * -1;
    SET nKredit = OLD.kredit * -1;
    CALL AccPerkiraanPostSaldoDK(cKodePerk, nDebet, nKredit);
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
DROP TABLE IF EXISTS `deposito`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `deposito` (
  `NO_REKENING` char(20) NOT NULL,
  `NO_ALTERNATIF` char(20) DEFAULT NULL,
  `NASABAH_ID` char(20) DEFAULT NULL,
  `KODE_INTEGRASI` char(3) DEFAULT NULL,
  `KODE_BI_PEMILIK` char(3) DEFAULT NULL,
  `SUKU_BUNGA` decimal(5,2) DEFAULT NULL,
  `PERSEN_PPH` decimal(5,2) DEFAULT NULL,
  `TGL_REGISTRASI` date DEFAULT NULL,
  `KODE_GROUP1` char(3) DEFAULT NULL,
  `KODE_GROUP2` char(3) DEFAULT NULL,
  `KODE_GROUP3` char(3) DEFAULT NULL,
  `KETERANGAN` char(40) DEFAULT NULL,
  `STATUS_AKTIF` smallint(6) DEFAULT NULL,
  `TGL_JT` date DEFAULT NULL,
  `JKW` int(11) DEFAULT NULL,
  `NAMA_KUASA` char(30) DEFAULT NULL,
  `ALMT_KUASA` char(40) DEFAULT NULL,
  `ABP` smallint(6) DEFAULT NULL,
  `VERIFIKASI` char(1) DEFAULT NULL,
  `ARO` smallint(6) DEFAULT NULL,
  `JML_DEPOSITO` decimal(18,2) DEFAULT NULL,
  `TABUNG_OR_TITIPAN` smallint(6) DEFAULT NULL,
  `NO_REKENING_TABUNGAN` char(20) DEFAULT NULL,
  `MIGRASI_SALDO_AWAL_POKOK` decimal(15,2) DEFAULT NULL,
  `MIGRASI_SALDO_AWAL_TITIPAN` decimal(15,2) DEFAULT NULL,
  `MIGRASI_SALDO_AWAL_BUNGA` decimal(15,2) DEFAULT NULL,
  `MIGRASI_SALDO_AWAL_PAJAK` decimal(15,2) DEFAULT NULL,
  `SALDO_AKHIR_POKOK` decimal(18,2) DEFAULT NULL,
  `SALDO_AKHIR_TITIPAN` decimal(15,2) DEFAULT NULL,
  `SALDO_AKHIR_BUNGA` decimal(18,2) DEFAULT NULL,
  `SALDO_AKHIR_PAJAK` decimal(15,2) DEFAULT NULL,
  `SALDO_AKHIR_POKOK_TEMP1` decimal(15,2) DEFAULT NULL,
  `SALDO_AKHIR_TITIPAN_TEMP1` decimal(15,2) DEFAULT NULL,
  `SALDO_AKHIR_BUNGA_TEMP1` decimal(15,2) DEFAULT NULL,
  `SALDO_AKHIR_PAJAK_TEMP1` decimal(15,2) DEFAULT NULL,
  `SALDO_EFEKTIF_BLN_INI` decimal(15,2) DEFAULT NULL,
  `SUKU_BUNGA_EFEKTIF_BLN_INI` decimal(5,2) DEFAULT NULL,
  `PERSEN_PPH_EFEKTIF_BLN_INI` decimal(5,2) DEFAULT NULL,
  `STATUS_EFEKTIF_BLN_INI` char(1) DEFAULT NULL,
  `HARIAN_OR_BULANAN` char(1) DEFAULT NULL,
  `SALDO_AKHIR_TEMP1` decimal(15,2) DEFAULT NULL,
  `SALDO_AKHIR_TEMP2` decimal(15,2) DEFAULT NULL,
  `SALDO_AKHIR_TEMP3` decimal(15,2) DEFAULT NULL,
  `SALDO_AKHIR_TEMP4` decimal(15,2) DEFAULT NULL,
  `SALDO_AKHIR_TEMP5` decimal(15,2) DEFAULT NULL,
  `TANGGAL_TEMP1` date DEFAULT NULL,
  `TANGGAL_TEMP2` date DEFAULT NULL,
  `TANGGAL_TEMP3` date DEFAULT NULL,
  `TGL_MULAI` date DEFAULT NULL,
  `NO_REK_JAM_KREDIT` char(20) DEFAULT NULL,
  `BUNGA_BDD` decimal(15,2) DEFAULT NULL,
  `PAJAK_BDD` decimal(15,2) DEFAULT NULL,
  `BUNGA_BLN_INI` decimal(18,2) DEFAULT NULL,
  `PAJAK_BLN_INI` decimal(18,2) DEFAULT NULL,
  `SALDO_AKHIR_TITIPAN_PAJAK` decimal(15,2) DEFAULT NULL,
  `KOREKSI_BUNGA_BLN_INI` decimal(18,2) DEFAULT NULL,
  `KOREKSI_PAJAK_BLN_INI` decimal(18,2) DEFAULT NULL,
  `KENA_PAJAK` int(11) DEFAULT NULL,
  `KODE_KANTOR` char(4) DEFAULT NULL,
  `POINT` decimal(12,0) DEFAULT NULL,
  `KODE_PRODUK` char(3) DEFAULT NULL,
  `KODE_BUNGA` char(5) DEFAULT NULL,
  `IS_BUNGA_BDD` int(1) DEFAULT '0',
  `no_rekening_baru` char(20) DEFAULT NULL,
  `no_rekening_tab` char(20) DEFAULT NULL,
  `USERID` int(11) DEFAULT NULL,
  `ROLL_OVER_KE` int(11) DEFAULT NULL,
  `KETERANGAN1` char(100) DEFAULT NULL,
  `SALDO_JAM_KREDIT` decimal(18,2) DEFAULT NULL,
  `bunga_pyad` decimal(18,2) DEFAULT NULL,
  `kode_bi_lokasi` char(3) DEFAULT NULL,
  `saldo_akhir_titipan_pokok` decimal(18,2) DEFAULT NULL,
  `migrasi_saldo_titipan_pokok` decimal(18,2) DEFAULT NULL,
  PRIMARY KEY (`NO_REKENING`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `kre_integrasi`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `kre_integrasi` (
  `kode_integrasi` char(5) NOT NULL DEFAULT '',
  `DESKRIPSI_INTEGRASI` char(40) DEFAULT NULL,
  `TYPE_KREDIT_DEFAULT` char(3) DEFAULT NULL,
  `KODE_PERK_KREDIT` char(20) DEFAULT NULL,
  `KODE_PERK_PROVISI` char(20) DEFAULT NULL,
  `KODE_PERK_MATERAI` char(20) DEFAULT NULL,
  `KODE_PERK_NOTARIEL` char(20) DEFAULT NULL,
  `KODE_PERK_PREMI` char(20) DEFAULT NULL,
  `KODE_PERK_ADM_LAINNYA` char(20) DEFAULT NULL,
  `KODE_PERK_BUNGA` char(20) DEFAULT NULL,
  `KODE_PERK_DENDA` char(20) DEFAULT NULL,
  `SALDO_AKHIR_TEMP1` decimal(15,2) DEFAULT NULL,
  `SALDO_AKHIR_TEMP2` decimal(15,2) DEFAULT NULL,
  `SALDO_AKHIR_TEMP3` decimal(15,2) DEFAULT NULL,
  `SALDO_AKHIR_TEMP4` decimal(15,2) DEFAULT NULL,
  `SALDO_AKHIR_TEMP5` decimal(15,2) DEFAULT NULL,
  `TANGGAL_TEMP1` date DEFAULT NULL,
  `TANGGAL_TEMP2` date DEFAULT NULL,
  `JML_REKENING_TEMP` int(11) DEFAULT NULL,
  `PERSEN_TEMP` decimal(5,3) DEFAULT NULL,
  `KODE_PERK_KAS` char(20) DEFAULT NULL,
  `KODE_PERK_BUNGA_YAD` char(20) DEFAULT NULL,
  `KODE_PERK_BIAYA_BUNGA` char(20) DEFAULT NULL,
  `KODE_PERK_TITIPAN_ANGSURAN` char(20) DEFAULT NULL,
  `BUNGA_YAD` decimal(18,2) DEFAULT NULL,
  `KODE_PERK_PPAP` char(20) DEFAULT NULL,
  `kode_perk_adm_angsuran` char(20) DEFAULT NULL,
  `kode_perk_potongan1` char(20) DEFAULT NULL,
  `kode_perk_potongan2` char(20) DEFAULT NULL,
  `kode_perk_potongan3` char(20) DEFAULT NULL,
  `kode_perk_pend_bunga_debius` char(20) DEFAULT NULL,
  `kode_perk_pend_provisi` char(20) DEFAULT NULL,
  `kode_perk_margin_ditangguhkan` char(20) DEFAULT NULL,
  `kode_perk_persediaan` char(20) DEFAULT NULL,
  `kode_perk_bunga_administratif` char(20) DEFAULT NULL,
  `kode_perk_pokok_administratif` char(20) DEFAULT NULL,
  `kode_perk_tawab` char(20) DEFAULT NULL,
  PRIMARY KEY (`kode_integrasi`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `kre_produk_kredit`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `kre_produk_kredit` (
  `KODE_PRODUK` char(3) NOT NULL,
  `DESKRIPSI_PRODUK` char(40) DEFAULT NULL,
  `TYPE_KREDIT_DEFAULT` char(3) DEFAULT NULL,
  `KODE_PERK_KREDIT` char(20) DEFAULT NULL,
  `KODE_PERK_PROVISI` char(20) DEFAULT NULL,
  `KODE_PERK_MATERAI` char(20) DEFAULT NULL,
  `KODE_PERK_NOTARIEL` char(20) DEFAULT NULL,
  `KODE_PERK_PREMI` char(20) DEFAULT NULL,
  `KODE_PERK_ADM_LAINNYA` char(20) DEFAULT NULL,
  `KODE_PERK_BUNGA` char(20) DEFAULT NULL,
  `KODE_PERK_DENDA` char(20) DEFAULT NULL,
  `SALDO_AKHIR_TEMP1` decimal(15,2) DEFAULT NULL,
  `SALDO_AKHIR_TEMP2` decimal(15,2) DEFAULT NULL,
  `SALDO_AKHIR_TEMP3` decimal(15,2) DEFAULT NULL,
  `SALDO_AKHIR_TEMP4` decimal(15,2) DEFAULT NULL,
  `SALDO_AKHIR_TEMP5` decimal(15,2) DEFAULT NULL,
  `TANGGAL_TEMP1` date DEFAULT NULL,
  `TANGGAL_TEMP2` date DEFAULT NULL,
  `JML_REKENING_TEMP` int(11) DEFAULT NULL,
  `PERSEN_TEMP` decimal(5,3) DEFAULT NULL,
  `KODE_PERK_KAS` char(20) DEFAULT NULL,
  `KODE_PERK_BUNGA_YAD` char(20) DEFAULT NULL,
  `KODE_PERK_BIAYA_BUNGA` char(20) DEFAULT NULL,
  `KODE_PERK_TITIPAN_ANGSURAN` char(20) DEFAULT NULL,
  `BUNGA_YAD` decimal(18,2) DEFAULT NULL,
  `KODE_PERK_PPAP` char(20) DEFAULT NULL,
  `ACCRU_YAD_TEMP` decimal(18,2) DEFAULT NULL,
  `BUNGA_YAD_TEMP` decimal(18,2) DEFAULT NULL,
  PRIMARY KEY (`KODE_PRODUK`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `css_kode_agama`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `css_kode_agama` (
  `DESKRIPSI` char(20) DEFAULT NULL
) ENGINE=MyISAM DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `css_kode_jenis_identitas`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `css_kode_jenis_identitas` (
  `JENIS_ID` char(1) NOT NULL,
  `NAMA_IDENTITAS` char(10) DEFAULT NULL,
  PRIMARY KEY (`JENIS_ID`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `css_kode_pekerjaan`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `css_kode_pekerjaan` (
  `KODE_PEKERJAAN` char(10) NOT NULL,
  `DESKRIPSI_PEKERJAAN` char(30) DEFAULT NULL,
  PRIMARY KEY (`KODE_PEKERJAAN`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `css_kode_propvinsi`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `css_kode_propvinsi` (
  `KODE_PROVINSI` char(5) NOT NULL,
  `NAMA_PROVINSI` char(25) DEFAULT NULL,
  PRIMARY KEY (`KODE_PROVINSI`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!50003 DROP PROCEDURE IF EXISTS `AccPerkiraanPostSaldoDK` */;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = latin1 */ ;
/*!50003 SET character_set_results = latin1 */ ;
/*!50003 SET collation_connection  = latin1_swedish_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
CREATE PROCEDURE `AccPerkiraanPostSaldoDK`(IN cKodePerk CHAR(20), IN nDebet DOUBLE, IN nKredit DOUBLE)
BEGIN
    DECLARE vKode CHAR(20);
    DECLARE vInduk CHAR(20);
    DECLARE vType CHAR(15);
    DECLARE nDelta DECIMAL(18,2);

    SET vKode = cKodePerk;

    akun_loop: WHILE vKode IS NOT NULL AND vKode <> '' AND vKode <> '0' DO
        SELECT TYPE_PERK, KODE_INDUK INTO vType, vInduk
          FROM perkiraan WHERE KODE_PERK = vKode;

        IF vType IS NULL THEN
            LEAVE akun_loop;
        END IF;

        IF vType IN ('HARTA', 'BIAYA') THEN
            SET nDelta = nDebet - nKredit;
        ELSE
            SET nDelta = nKredit - nDebet;
        END IF;

        UPDATE perkiraan
           SET SALDO_DEBET  = SALDO_DEBET  + nDebet,
               SALDO_KREDIT = SALDO_KREDIT + nKredit,
               SALDO_AKHIR  = SALDO_AKHIR  + nDelta
         WHERE KODE_PERK = vKode;

        SET vKode = vInduk;
    END WHILE akun_loop;
END ;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!50003 DROP PROCEDURE IF EXISTS `MyErrorSP` */;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = latin1 */ ;
/*!50003 SET character_set_results = latin1 */ ;
/*!50003 SET collation_connection  = latin1_swedish_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
CREATE PROCEDURE `MyErrorSP`(IN msg VARCHAR(255))
BEGIN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = msg;
END ;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

