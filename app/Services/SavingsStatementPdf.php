<?php

namespace App\Services;

use DateTimeImmutable;
use Dompdf\Dompdf;
use Dompdf\Options;

/**
 * Menyusun PDF rekening koran (cetak mutasi) rekening tabungan.
 * Input: hasil SavingsService::statement() plus nama petugas pencetak.
 */
class SavingsStatementPdf
{
    /** @var list<string> */
    private const BULAN = [
        'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
    ];

    /** @var array<string, string> */
    private const JENIS = [
        '100' => 'Setoran Tunai',
        '200' => 'Penarikan Tunai',
        '104' => 'Setoran OB',
        '204' => 'Penarikan OB',
    ];

    /**
     * @param  array<string, mixed>  $statement  hasil SavingsService::statement()
     * @return string binary PDF
     */
    public function generate(array $statement, string $dicetakOleh): string
    {
        $options = new Options;
        $options->set('defaultFont', 'sans-serif');

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml(view('pdf.koran', [
            'd' => $this->data($statement, $dicetakOleh),
        ])->render());
        $dompdf->setPaper('a4', 'landscape');
        $dompdf->render();

        return (string) $dompdf->output();
    }

    /**
     * @param  array<string, mixed>  $statement
     * @return array<string, mixed>
     */
    private function data(array $statement, string $dicetakOleh): array
    {
        $tabung = $statement['tabung'];
        $periode = $statement['periode'];

        $rows = [];
        foreach ($statement['rows'] as $row) {
            $keterangan = trim((string) $row['keterangan']);
            if ($row['no_rekening_vs'] !== null && $row['no_rekening_vs'] !== '') {
                $keterangan = trim($keterangan.' → '.$row['no_rekening_vs']);
            }

            $rows[] = [
                'tanggal' => $this->tanggalPendek((string) $row['tgl_trans']),
                'jam' => $row['jam'] !== null ? substr((string) $row['jam'], 0, 8) : '',
                'jenis' => self::JENIS[(string) $row['kode_trans']] ?? 'Kode '.$row['kode_trans'],
                'keterangan' => $keterangan !== '' ? $keterangan : '-',
                'kuitansi' => (string) ($row['kuitansi'] ?? ''),
                'debit' => (float) $row['debit'] > 0 ? $this->angka((float) $row['debit']) : '',
                'kredit' => (float) $row['kredit'] > 0 ? $this->angka((float) $row['kredit']) : '',
                'saldo' => $this->angka((float) $row['saldo']),
            ];
        }

        return [
            'no_rekening' => (string) $tabung->no_rekening,
            'nama_nasabah' => $tabung->nasabah?->nama_nasabah ?? (string) $tabung->nasabah_id,
            'produk' => $statement['produk']['deskripsi_produk'] ?? '-',
            'periode' => $this->tanggal($periode['awal']).' s.d. '.$this->tanggal($periode['akhir']),
            'saldo_awal' => $this->angka((float) $statement['saldo_awal']),
            'saldo_akhir_periode' => $this->angka((float) $statement['saldo_akhir_periode']),
            'total_debit' => $this->angka((float) $statement['total_debit']),
            'total_kredit' => $this->angka((float) $statement['total_kredit']),
            'rows' => $rows,
            'dicetak_pada' => (new DateTimeImmutable)->format('d-m-Y H:i'),
            'dicetak_oleh' => $dicetakOleh,
        ];
    }

    private function angka(float $value): string
    {
        return number_format($value, 2, ',', '.');
    }

    private function tanggal(string $ymd): string
    {
        $date = new DateTimeImmutable($ymd);

        return $date->format('d').' '.self::BULAN[(int) $date->format('n') - 1].' '.$date->format('Y');
    }

    private function tanggalPendek(string $ymd): string
    {
        return (new DateTimeImmutable($ymd))->format('d-m-Y');
    }
}
