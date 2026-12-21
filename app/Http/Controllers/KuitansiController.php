<?php

namespace App\Http\Controllers;

use App\Models\BtmSetting;
use App\Models\User;
use App\Support\LegacyText;
use App\Support\Terbilang;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class KuitansiController extends Controller
{
    public function show(string $modul, int $id): Response
    {
        $conn = DB::connection('legacy');

        if ($modul === 'tab') {
            $trx = $conn->table('tabtrans as t')
                ->join('tabung as r', 'r.no_rekening', '=', 't.no_rekening')
                ->join('nasabah as n', 'n.nasabah_id', '=', 'r.nasabah_id')
                ->where('t.tabtrans_id', $id)
                ->first(['t.*', 'n.nama_nasabah']);

            abort_if(! $trx, 404);

            $rincian = [['label' => 'Pokok', 'nilai' => (float) $trx->pokok]];
            if ((float) $trx->adm > 0) {
                $rincian[] = ['label' => 'Biaya administrasi', 'nilai' => (float) $trx->adm];
            }
            $nominal = array_sum(array_column($rincian, 'nilai'));
            $jenis = $this->jenisTab((string) $trx->kode_trans);
            $noRek = (string) $trx->no_rekening;
            $nama = (string) LegacyText::fromLatin($trx->nama_nasabah);
            $uraian = (string) LegacyText::fromLatin($trx->keterangan);
        } elseif ($modul === 'kre') {
            $trx = $conn->table('kretrans as t')
                ->join('kredit as r', 'r.no_rekening', '=', 't.no_rekening')
                ->join('nasabah as n', 'n.nasabah_id', '=', 'r.nasabah_id')
                ->where('t.kretrans_id', $id)
                ->first(['t.*', 'n.nama_nasabah']);

            abort_if(! $trx, 404);

            $rincian = [];
            foreach ([
                'pokok' => 'Pokok', 'bunga' => 'Margin/Bunga', 'denda' => 'Denda',
                'provisi' => 'Provisi', 'materai' => 'Materai', 'premi' => 'Premi',
                'notariel' => 'Notariel', 'adm_lainnya' => 'Adm lainnya', 'tabungan' => 'Tabungan',
            ] as $kolom => $label) {
                if ((float) $trx->{$kolom} > 0) {
                    $rincian[] = ['label' => $label, 'nilai' => (float) $trx->{$kolom}];
                }
            }
            $nominal = array_sum(array_column($rincian, 'nilai'));
            $jenis = $this->jenisKre((string) $trx->kode_trans);
            $noRek = (string) $trx->no_rekening;
            $nama = (string) LegacyText::fromLatin($trx->nama_nasabah);
            $uraian = (string) LegacyText::fromLatin($trx->keterangan);
        } else {
            abort(404);
        }

        $userId = (int) $trx->userid;
        $teller = User::query()->where('legacy_user_id', $userId)->value('name') ?? "USER {$userId}";

        return Inertia::render('kuitansi/show', [
            'modul' => $modul,
            'kuitansi' => [
                'no_kuitansi' => $trx->kuitansi ?: 'K-'.$id,
                'tgl_trans' => $trx->tgl_trans,
                'jam' => $trx->jam,
                'no_rekening' => $noRek,
                'nama' => $nama,
                'jenis' => $jenis,
                'uraian' => $uraian,
                'rincian' => $rincian,
                'nominal' => $nominal,
                'terbilang' => Terbilang::make($nominal),
            ],
            'teller' => $teller,
            'lembaga' => [
                'nama' => BtmSetting::get('nama_lembaga', 'Koperasi Syariah'),
                'alamat' => BtmSetting::get('alamat_lembaga', ''),
                'kota' => BtmSetting::get('kota_lembaga', ''),
            ],
        ]);
    }

    private function jenisTab(string $kode): string
    {
        return match ($kode) {
            '100' => 'Setoran Tabungan Tunai',
            '200' => 'Pengambilan Tabungan Tunai',
            '104' => 'Setoran Tabungan OB (Transfer Antar Rekening)',
            '204' => 'Pengambilan Tabungan OB (Transfer Antar Rekening)',
            default => "Transaksi Tabungan Kode {$kode}",
        };
    }

    private function jenisKre(string $kode): string
    {
        return match ($kode) {
            '100' => 'Pencairan Kredit/Pembiayaan Tunai',
            '300' => 'Angsuran Pembiayaan Tunai',
            default => "Transaksi Pembiayaan Kode {$kode}",
        };
    }
}
