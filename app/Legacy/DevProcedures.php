<?php

namespace App\Legacy;

use Illuminate\Support\Facades\DB;

/**
 * Pengganti stored procedure legacy untuk DEV/TEST saja.
 * Database prod sudah memiliki MyErrorSP & AccPerkiraanPostSaldoDK asli;
 * JANGAN jalankan kelas ini ke koneksi produksi.
 */
class DevProcedures
{
    /** @return list<literal-string> */
    public static function statements(): array
    {
        return [
            'DROP PROCEDURE IF EXISTS MyErrorSP',
            <<<'SQL'
CREATE PROCEDURE MyErrorSP(IN msg VARCHAR(255))
BEGIN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = msg;
END
SQL,
            'DROP PROCEDURE IF EXISTS AccPerkiraanPostSaldoDK',
            <<<'SQL'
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
END
SQL,
        ];
    }

    /**
     * Pasang proc dev ke koneksi Laravel tertentu (default: "legacy" = DB dev user).
     * Refuse bila APP_ENV=production.
     */
    public static function install(string $connection = 'legacy'): void
    {
        if (app()->environment('production')) {
            throw new \RuntimeException('Menolak memasang stored procedure dev di environment production.');
        }

        foreach (self::statements() as $sql) {
            DB::connection($connection)->unprepared($sql);
        }
    }
}
