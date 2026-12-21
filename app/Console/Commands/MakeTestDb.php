<?php

namespace App\Console\Commands;

use App\Legacy\DevProcedures;
use Illuminate\Console\Command;
use PDO;

/**
 * Menyiapkan database test MyISAM:
 *   - rengat_test : kloning struktur 12 tabel legacy (CREATE TABLE ... LIKE)
 *                   + proc dev + 5 trigger legacy (jalur trigger asli).
 *   - btm_core_test: kosong (jalankan `php artisan migrate --env=testing` setelahnya).
 *
 * Test memakai trait DatabaseTruncation (truncate MyISAM instan antar-test).
 */
class MakeTestDb extends Command
{
    protected $signature = 'btm:make-test-db';

    protected $description = 'Buat rengat_test (struktur legacy + trigger + proc dev) dan btm_core_test untuk test suite';

    public const TEST_LEGACY_DB = 'rengat_test';

    public const TEST_CORE_DB = 'btm_core_test';

    /** @var list<string> tabel legacy yang dibutuhkan test */
    public const TABLES = [
        'my_id_generator', 'perkiraan', 'tab_produk', 'tab_kode_trans',
        'nasabah', 'tabung', 'tabtrans', 'kredit', 'kretrans',
        'transaksi_master', 'transaksi_detail', 'deposito',
        'kre_integrasi', 'kre_produk_kredit',
        'css_kode_agama', 'css_kode_jenis_identitas', 'css_kode_pekerjaan', 'css_kode_propvinsi',
    ];

    public function handle(): int
    {
        $cfg = config('database.connections.legacy');
        $sourceDb = $cfg['database'];

        $pdo = new PDO(
            sprintf('mysql:host=%s;port=%s;charset=latin1', $cfg['host'], $cfg['port']),
            $cfg['username'],
            $cfg['password'],
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION],
        );

        $pdo->exec('DROP DATABASE IF EXISTS `'.self::TEST_LEGACY_DB.'`');
        $pdo->exec('CREATE DATABASE `'.self::TEST_LEGACY_DB.'` CHARACTER SET latin1 COLLATE latin1_swedish_ci');

        foreach (self::TABLES as $table) {
            $pdo->exec(sprintf(
                'CREATE TABLE `%s`.`%s` LIKE `%s`.`%s`',
                self::TEST_LEGACY_DB, $table, $sourceDb, $table,
            ));
        }

        $pdo->exec('USE `'.self::TEST_LEGACY_DB.'`');

        foreach (DevProcedures::statements() as $sql) {
            $pdo->exec($sql);
        }

        foreach ($this->triggerStatements() as $sql) {
            $pdo->exec($sql);
        }

        $pdo->exec('DROP DATABASE IF EXISTS `'.self::TEST_CORE_DB.'`');
        $pdo->exec('CREATE DATABASE `'.self::TEST_CORE_DB.'` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');

        $this->info('rengat_test: '.count(self::TABLES).' tabel + '.count($this->triggerStatements()).' trigger + 2 proc dev; btm_core_test dibuat.');
        $this->line('Langkah berikut: php artisan migrate --env=testing --force');

        return self::SUCCESS;
    }

    /** @return list<string> body verbatim legacy (information_schema.triggers) */
    private function triggerStatements(): array
    {
        return [
            <<<'SQL'
CREATE TRIGGER transaksi_detail_after_ins_tr AFTER INSERT ON transaksi_detail FOR EACH ROW
BEGIN
    DECLARE cKodePerk CHAR(20);
    DECLARE nDebet, nKredit DOUBLE;
    SET cKodePerk = NEW.kode_perk;
    SET nDebet = NEW.debet;
    SET nKredit = NEW.kredit;
    CALL AccPerkiraanPostSaldoDK(cKodePerk, nDebet, nKredit);
END
SQL,
            <<<'SQL'
CREATE TRIGGER transaksi_detail_after_upd_tr AFTER UPDATE ON transaksi_detail FOR EACH ROW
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
END
SQL,
            <<<'SQL'
CREATE TRIGGER transaksi_detail_after_del_tr AFTER DELETE ON transaksi_detail FOR EACH ROW
BEGIN
    DECLARE cKodePerk CHAR(20);
    DECLARE nDebet, nKredit DOUBLE;
    SET cKodePerk = OLD.kode_perk;
    SET nDebet = OLD.debet * -1;
    SET nKredit = OLD.kredit * -1;
    CALL AccPerkiraanPostSaldoDK(cKodePerk, nDebet, nKredit);
END
SQL,
            <<<'SQL'
CREATE TRIGGER tabung_before_del_tr BEFORE DELETE ON tabung FOR EACH ROW
BEGIN
    DECLARE n INTEGER;
    SELECT COUNT(no_rekening) INTO n FROM tabtrans WHERE no_rekening = OLD.no_rekening;
    IF n > 0 THEN
        CALL MyErrorSP('No. Rekening sudah digunakan di table TABTRANS. Tidak boleh dihapus!');
    END IF;
END
SQL,
            <<<'SQL'
CREATE TRIGGER nasabah_before_del_tr BEFORE DELETE ON nasabah FOR EACH ROW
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
END
SQL,
        ];
    }
}
