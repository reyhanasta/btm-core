<?php

namespace App\Services;

use App\Models\Spp;
use App\Support\Terbilang;
use Carbon\CarbonInterface;
use DateTimeInterface;
use Dompdf\Dompdf;
use Dompdf\Options;

class AkadPdf
{
    /** @var list<string> */
    private const BULAN = [
        'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
    ];

    /** @var array<int, string> */
    private const ROMAWI = [1 => 'I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X', 'XI', 'XII'];

    public function generate(Spp $spp): string
    {
        $options = new Options;
        $options->set('defaultFont', 'sans-serif');

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml(view('pdf.akad', [
            'spp' => $spp,
            'd' => $this->data($spp),
        ])->render());
        $dompdf->setPaper('a4', 'portrait');
        $dompdf->render();

        return (string) $dompdf->output();
    }

    /** @return array<string, string> */
    private function data(Spp $spp): array
    {
        /** @var CarbonInterface $tanggal */
        $tanggal = $spp->tanggal_pencairan;
        $jatuhTempo = $tanggal->copy()->addDays(100);

        $pihakPertama = $this->titleCase((string) $spp->nama_pihak_2);
        $pihakKedua = $this->titleCase((string) $spp->nama_pihak_1);

        return [
            'no_akad' => (string) $spp->no_akad,
            'bulan_romawi' => self::ROMAWI[(int) $tanggal->format('n')],
            'tahun' => $tanggal->format('Y'),
            'date' => $this->tanggal($tanggal),
            'date_terbilang' => Terbilang::words((int) $tanggal->format('j')).' '.self::BULAN[(int) $tanggal->format('n') - 1].' '.Terbilang::words((int) $tanggal->format('Y')),
            'akad_date' => $this->tanggal($jatuhTempo),
            'pihak_pertama' => $pihakPertama,
            'pihak_kedua' => $pihakKedua,
            'penjamin' => $pihakKedua,
            'alamat_pihak_kedua' => (string) $spp->alamat_pihak_1,
            'ktp_pihak_kedua' => (string) $spp->ktp_pihak_1,
            'no_ktp' => (string) $spp->ktp_pihak_1,
            'jaminan' => (string) $spp->jaminan,
            'usaha' => (string) ($spp->usaha ?: 'jualan RUJAK BUAH'),
            'jml_pembiayaan' => $this->rupiah((float) $spp->plafon),
            'nisbah' => $this->rupiah((float) $spp->pendapatan_murabaah),
            'jml_utang' => $this->rupiah((float) $spp->pembiayaan_murabaah),
            'angsuran' => $this->rupiah((float) $spp->pembiayaan_murabaah / 100),
        ];
    }

    private function rupiah(float $value): string
    {
        return 'Rp '.number_format($value, 0, ',', '.');
    }

    private function titleCase(string $value): string
    {
        return ucwords(mb_strtolower($value));
    }

    private function tanggal(?DateTimeInterface $date): string
    {
        if ($date === null) {
            return '';
        }

        return $date->format('d').' '.self::BULAN[(int) $date->format('n') - 1].' '.$date->format('Y');
    }
}
