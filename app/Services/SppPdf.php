<?php

namespace App\Services;

use App\Models\Spp;
use DateTimeImmutable;
use DateTimeInterface;
use Dompdf\Dompdf;
use Dompdf\Options;

class SppPdf
{
    /** @var list<string> */
    private const BULAN = [
        'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
    ];

    public function generate(Spp $spp): string
    {
        $options = new Options;
        $options->set('defaultFont', 'sans-serif');

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml(view('pdf.spp', [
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
        $plafon = (float) $spp->plafon;
        $biayaProfisi = (float) $spp->biaya_profisi;
        $biayaAdm = (float) $spp->biaya_adm;
        $biayaMaterai = (float) $spp->biaya_materai;
        $feeMaterai = (float) $spp->fee_materai;
        $pendapatanMurabaah = (float) $spp->pendapatan_murabaah;
        $pembiayaanMurabaah = (float) $spp->pembiayaan_murabaah;

        $potonganBiaya = $biayaProfisi + $biayaAdm + $biayaMaterai + $feeMaterai;
        $biayaTotal = $plafon - $potonganBiaya;
        $totalKredit = $biayaAdm + $biayaProfisi + $biayaMaterai + $feeMaterai + $pendapatanMurabaah + $biayaTotal;

        return [
            'nama_pihak_1' => (string) $spp->nama_pihak_1,
            'nama_pihak_2' => (string) $spp->nama_pihak_2,
            'nama_pihak_3' => (string) $spp->nama_pihak_3,
            'nama_pihak_4' => (string) $spp->nama_pihak_4,
            'no_akad' => (string) $spp->no_akad,
            'payment_type' => $this->titleCase((string) $spp->payment_type),
            'tanggal_pencairan' => $this->tanggal($spp->tanggal_pencairan),
            'plafon' => $this->rupiah($plafon),
            'biaya_profisi' => $this->rupiah($biayaProfisi),
            'biaya_adm' => $this->rupiah($biayaAdm),
            'biaya_materai' => $this->rupiah($biayaMaterai),
            'fee_materai' => $this->rupiah($feeMaterai),
            'pendapatan_murabaah' => $this->rupiah($pendapatanMurabaah),
            'pembiayaan_murabaah' => $this->rupiah($pembiayaanMurabaah),
            'potongan_biaya' => $this->rupiah($potonganBiaya),
            'biaya_total' => $this->rupiah($biayaTotal),
            'total_kredit_debit' => $this->rupiah($biayaTotal),
            'total_debet' => $this->rupiah($pembiayaanMurabaah),
            'total_kredit' => $this->rupiah($totalKredit),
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

    private function tanggal(DateTimeInterface|string|null $date): string
    {
        if (is_string($date)) {
            $date = trim($date) === '' ? null : new DateTimeImmutable($date);
        }

        if ($date === null) {
            return '';
        }

        return $date->format('d').' '.self::BULAN[(int) $date->format('n') - 1].' '.$date->format('Y');
    }
}
