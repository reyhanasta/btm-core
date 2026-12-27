<?php

namespace App\Services;

use App\Exceptions\UnbalancedJournalException;
use App\Legacy\IdGenerator;
use App\Models\BtmSetting;
use App\Support\LegacyText;
use Illuminate\Support\Facades\DB;

/**
 * Posting jurnal double-entry mengikuti pola tabel lama:
 *   1 baris transaksi_master + N baris transaksi_detail (semua id dari IdGenerator global).
 *
 * Saldo perkiraan TIDAK di-update di sini: trigger legacy
 * transaksi_detail_after_ins_tr → AccPerkiraanPostSaldoDK yang melakukannya
 * (proc asli ada di prod; pengganti dev di App\Legacy\DevProcedures).
 *
 * Harus dipanggil dari dalam LegacyLock (pemanggil memegang lock) —
 * tabel transaksi_master & transaksi_detail harus termasuk daftar lock.
 */
class JournalService
{
    /**
     * @param  list<array{kode_perk: string, debet: float|int|string, kredit: float|int|string}>  $rows
     * @return int trans_id master yang dibuat
     */
    public function post(?int $transIdSource, string $modul, string $tgl, string $uraian, array $rows, int $userId, ?string $noBukti = null, ?string $kodeJurnal = null): int
    {
        $sumDebet = 0.0;
        $sumKredit = 0.0;
        $normalized = [];

        foreach ($rows as $row) {
            $debet = round((float) $row['debet'], 2);
            $kredit = round((float) $row['kredit'], 2);

            if ($debet < 0 || $kredit < 0) {
                throw new UnbalancedJournalException('Baris jurnal tidak boleh bernilai negatif.');
            }

            if ($debet > 0 && $kredit > 0) {
                throw new UnbalancedJournalException('Satu baris jurnal hanya boleh berisi debet atau kredit.');
            }

            if ($debet === 0.0 && $kredit === 0.0) {
                continue;
            }

            $sumDebet += $debet;
            $sumKredit += $kredit;
            $normalized[] = ['kode_perk' => $row['kode_perk'], 'debet' => $debet, 'kredit' => $kredit];
        }

        if ($normalized === []) {
            throw new UnbalancedJournalException('Jurnal kosong.');
        }

        if (abs($sumDebet - $sumKredit) > 0.005) {
            throw UnbalancedJournalException::make($sumDebet, $sumKredit);
        }

        $conn = DB::connection('legacy');
        $kantor = BtmSetting::get('kode_kantor', '06');

        $masterId = IdGenerator::next();

        $conn->table('transaksi_master')->insert([
            'trans_id' => $masterId,
            'kode_jurnal' => $kodeJurnal ?? $modul,
            'no_bukti' => $noBukti === null ? '' : LegacyText::cut(trim($noBukti), 20),
            'tgl_trans' => $tgl,
            'uraian' => LegacyText::cut($uraian, 110), // cp1252 + max 110 char (kolom char(110))
            'modul_id_source' => $modul,
            'trans_id_source' => $transIdSource,
            'userid' => $userId,
            'is_bank' => null,
            'kode_kantor' => $kantor,
        ]);

        foreach ($normalized as $row) {
            $detailId = IdGenerator::next();

            $conn->table('transaksi_detail')->insert([
                'trans_id' => $detailId,
                'master_id' => $masterId,
                'kode_perk' => $row['kode_perk'],
                'debet' => $row['debet'],
                'kredit' => $row['kredit'],
            ]);
        }

        return $masterId;
    }
}
