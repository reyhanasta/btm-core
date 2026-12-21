-- ============================================================================
--  DEV-ONLY: pengganti stored procedure legacy yang TIDAK ikut dump mysql.proc
--  (MyErrorSP & AccPerkiraanPostSaldoDK). Trigger legacy memanggil keduanya.
--
--  * Jalankan HANYA di DB dev/test (rengat / #mysql50#ussi-db / rengat_test).
--  * JANGAN PERNAH dijalankan di DB PRODUKSI — di prod proc aslinya sudah ada
--    dan perilaku prod yang berlaku.
--  * Diimplementasikan juga di PHP: App\Legacy\DevProcedures (dipakai
--    btm:make-test-db & instalasi dev). File ini padanan CLI-nya:
--
--    mysql --no-defaults -h127.0.0.1 -P3306 -uroot -p < legacy-procs.sql
-- ============================================================================

DROP PROCEDURE IF EXISTS MyErrorSP;
DROP PROCEDURE IF EXISTS AccPerkiraanPostSaldoDK;

DELIMITER $$

CREATE PROCEDURE MyErrorSP(IN msg VARCHAR(255))
BEGIN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = msg;
END$$

-- Aproksimasi dev dari proc prod:
--  * akun HARTA/BIAYA  : SALDO_AKHIR naik sebesar (debet - kredit)
--  * akun lainnya      : SALDO_AKHIR naik sebesar (kredit - debet)
--  * semua akun induk (KODE_INDUK chain s.d. akar) ikut bergeser dengan delta
--    yang sama (SALDO_AKHIR induk = jumlah SALDO_AKHIR anak-anaknya).
-- Diverifikasi terhadap data: 1010101=debet-kredit, 20101/40101=kredit-debet,
-- 301 MODAL=kredit-debet, root 1/2/3/4 = jumlah turunan.
CREATE PROCEDURE AccPerkiraanPostSaldoDK(IN cKodePerk CHAR(20), IN nDebet DOUBLE, IN nKredit DOUBLE)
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
END$$

DELIMITER ;
