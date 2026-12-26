<?php

namespace App\Services;

use DateTimeImmutable;
use setasign\Fpdi\Fpdi;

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

    /** @var list<string> */
    private const KEPALA_TABEL = [
        'No', 'Tanggal', 'Jam', 'Jenis Transaksi', 'Keterangan',
        'Kuitansi', 'Debit', 'Kredit', 'Saldo',
    ];

    /** @var list<int> */
    private const KOLOM_PERSEN = [4, 9, 6, 13, 25, 10, 11, 11, 11];

    private const MARGIN_KIRI = 50.4;

    private const MARGIN_KANAN = 50.4;

    private const MARGIN_ATAS = 39.6;

    private const MARGIN_BAWAH = 39.6;

    /** Tinggi baris dasar (pt): 9pt x 1.15 + padding 2pt atas/bawah. */
    private const TINGGI_BARIS = 14.4;

    private const TINGGI_BARIS_KETERANGAN = 10.4;

    private const TINGGI_BARIS_INFO = 10.8;

    private const PADDING_VERTIKAL = 2.0;

    /** Margin kiri/kanan sel bawaan FPDF pada unit pt (1mm = 2.835pt). */
    private const PADDING_SEL = 2.835;

    /**
     * @param  array<string, mixed>  $statement  hasil SavingsService::statement()
     * @return string binary PDF
     */
    public function generate(array $statement, string $dicetakOleh): string
    {
        $pdf = new Fpdi('L', 'pt', 'A4');
        $pdf->SetTitle('Rekening Koran Tabungan', true);
        $pdf->SetMargins(self::MARGIN_KIRI, self::MARGIN_ATAS, self::MARGIN_KANAN);
        $pdf->SetTopMargin(self::MARGIN_ATAS);
        $pdf->SetAutoPageBreak(false);

        $direktoriFont = resource_path('fonts');
        $pdf->AddFont('DejaVu', '', 'DejaVuSans.json', $direktoriFont);
        $pdf->AddFont('DejaVu', 'B', 'DejaVuSans-Bold.json', $direktoriFont);
        $pdf->AddFont('DejaVuMono', '', 'DejaVuSansMono.json', $direktoriFont);

        $lebarKonten = $pdf->GetPageWidth() - self::MARGIN_KIRI - self::MARGIN_KANAN;
        $lebarKolom = $this->lebarKolom($lebarKonten);

        $tabung = $statement['tabung'];
        $periode = $statement['periode'];

        $info = [
            'no_rekening' => (string) $tabung->no_rekening,
            'nama_nasabah' => (string) ($tabung->nasabah?->nama_nasabah ?? $tabung->nasabah_id),
            'produk' => (string) ($statement['produk']['deskripsi_produk'] ?? '-'),
            'periode' => $this->tanggal($periode['awal']).' s.d. '.$this->tanggal($periode['akhir']),
            'saldo_awal' => $this->angka((float) $statement['saldo_awal']),
            'saldo_akhir_periode' => $this->angka((float) $statement['saldo_akhir_periode']),
            'total_debit' => $this->angka((float) $statement['total_debit']),
            'total_kredit' => $this->angka((float) $statement['total_kredit']),
            'dicetak_pada' => (new DateTimeImmutable)->format('d-m-Y H:i'),
            'dicetak_oleh' => $dicetakOleh,
        ];

        $pdf->AddPage();
        $this->tulisKepalaDokumen($pdf, $info, $lebarKonten);
        $this->tulisKepalaTabel($pdf, $lebarKolom);

        if ($statement['rows'] === []) {
            $this->tulisBarisKosong($pdf, $lebarKonten);
        } else {
            $nomor = 1;

            foreach ($statement['rows'] as $row) {
                $keterangan = trim((string) $row['keterangan']);
                if ($row['no_rekening_vs'] !== null && $row['no_rekening_vs'] !== '') {
                    $keterangan = trim($keterangan.' -> '.$row['no_rekening_vs']);
                }

                $this->tulisBarisData($pdf, [
                    'tanggal' => $this->tanggalPendek((string) $row['tgl_trans']),
                    'jam' => $row['jam'] !== null ? substr((string) $row['jam'], 0, 8) : '',
                    'jenis' => self::JENIS[(string) $row['kode_trans']] ?? 'Kode '.$row['kode_trans'],
                    'keterangan' => $keterangan !== '' ? $keterangan : '-',
                    'kuitansi' => (string) ($row['kuitansi'] ?? ''),
                    'debit' => (float) $row['debit'] > 0 ? $this->angka((float) $row['debit']) : '',
                    'kredit' => (float) $row['kredit'] > 0 ? $this->angka((float) $row['kredit']) : '',
                    'saldo' => $this->angka((float) $row['saldo']),
                ], $nomor, $lebarKolom);

                $nomor++;
            }
        }

        $this->tulisBarisTotal($pdf, $info, $lebarKolom);
        $this->tulisFooter($pdf, $info, $lebarKonten);

        return (string) $pdf->Output('S');
    }

    /**
     * @param  array<string, mixed>  $info
     */
    private function tulisKepalaDokumen(Fpdi $pdf, array $info, float $lebarKonten): void
    {
        $y = self::MARGIN_ATAS;

        $pdf->SetXY(self::MARGIN_KIRI, $y);
        $pdf->SetFont('DejaVu', 'B', 14);
        $pdf->Cell($lebarKonten, 16, $this->teks('REKENING KORAN'), 0, 0, 'C');
        $y += 16 + 2;

        $pdf->SetXY(self::MARGIN_KIRI, $y);
        $pdf->SetFont('DejaVu', 'B', 10);
        $pdf->Cell($lebarKonten, 12, $this->teks('Mutasi Rekening Tabungan — BTM WM'), 0, 0, 'C');
        $y += 12 + 10;

        $lebarLabel = $lebarKonten * 0.15;
        $lebarSep = $lebarKonten * 0.05;
        $lebarNilai = ($lebarKonten - (2 * $lebarLabel) - $lebarSep) / 2;
        $lebarInfo = [$lebarLabel, $lebarNilai, $lebarSep, $lebarLabel, $lebarNilai];

        $barisInfo = [
            [
                ['No. Rekening', 'DejaVu', 'B', 9, 'L'],
                [$info['no_rekening'], 'DejaVuMono', '', 8.5, 'L'],
                ['', 'DejaVu', '', 9, 'L'],
                ['Nama Nasabah', 'DejaVu', 'B', 9, 'L'],
                [$info['nama_nasabah'], 'DejaVu', '', 9, 'L'],
            ],
            [
                ['Produk', 'DejaVu', 'B', 9, 'L'],
                [$info['produk'], 'DejaVu', '', 9, 'L'],
                ['', 'DejaVu', '', 9, 'L'],
                ['Periode', 'DejaVu', 'B', 9, 'L'],
                [$info['periode'], 'DejaVu', '', 9, 'L'],
            ],
            [
                ['Saldo Awal', 'DejaVu', 'B', 9, 'L'],
                [$info['saldo_awal'], 'DejaVuMono', '', 8.5, 'R'],
                ['', 'DejaVu', '', 9, 'L'],
                ['Saldo Akhir Periode', 'DejaVu', 'B', 9, 'L'],
                [$info['saldo_akhir_periode'], 'DejaVuMono', '', 8.5, 'R'],
            ],
        ];

        foreach ($barisInfo as $baris) {
            $pdf->SetXY(self::MARGIN_KIRI, $y);

            foreach ($baris as $i => [$teks, $family, $style, $ukuran, $align]) {
                $pdf->SetFont($family, $style, $ukuran);
                $pdf->Cell($lebarInfo[$i], self::TINGGI_BARIS_INFO, $this->teks($teks), 0, 0, $align);
            }

            $y += self::TINGGI_BARIS_INFO;
        }

        $pdf->SetXY(self::MARGIN_KIRI, $y + 10);
    }

    /**
     * @param  list<float>  $lebarKolom
     */
    private function tulisKepalaTabel(Fpdi $pdf, array $lebarKolom): void
    {
        $y = $pdf->GetY();
        $pdf->SetFont('DejaVu', 'B', 9);
        $pdf->SetXY(self::MARGIN_KIRI, $y);

        foreach (self::KEPALA_TABEL as $i => $judul) {
            $pdf->Cell($lebarKolom[$i], self::TINGGI_BARIS, $this->teks($judul), 1, 0, 'C');
        }

        $pdf->SetXY(self::MARGIN_KIRI, $y + self::TINGGI_BARIS);
    }

    /**
     * @param  array<string, string>  $row
     * @param  list<float>  $lebarKolom
     */
    private function tulisBarisData(Fpdi $pdf, array $row, int $nomor, array $lebarKolom): void
    {
        $pdf->SetFont('DejaVu', '', 8.5);
        $keterangan = $this->teks($row['keterangan']);
        $barisKeterangan = $this->bungkus(
            $pdf,
            $keterangan,
            $lebarKolom[4] - (2 * self::PADDING_SEL),
        );
        $tinggi = max(
            self::TINGGI_BARIS,
            (count($barisKeterangan) * self::TINGGI_BARIS_KETERANGAN) + (2 * self::PADDING_VERTIKAL),
        );

        if ($pdf->GetY() + $tinggi > $pdf->GetPageHeight() - self::MARGIN_BAWAH) {
            $pdf->AddPage();
            $this->tulisKepalaTabel($pdf, $lebarKolom);
        }

        $y = $pdf->GetY();
        $x = self::MARGIN_KIRI;

        $sel = [
            [(string) $nomor, 'DejaVu', '', 9, 'C'],
            [$row['tanggal'], 'DejaVuMono', '', 8.5, 'L'],
            [$row['jam'], 'DejaVuMono', '', 8.5, 'L'],
            [$row['jenis'], 'DejaVu', '', 9, 'L'],
            [$row['kuitansi'], 'DejaVuMono', '', 8.5, 'L'],
            [$row['debit'], 'DejaVuMono', '', 8.5, 'R'],
            [$row['kredit'], 'DejaVuMono', '', 8.5, 'R'],
            [$row['saldo'], 'DejaVuMono', '', 8.5, 'R'],
        ];

        foreach ($lebarKolom as $i => $lebar) {
            if ($i === 4) {
                $pdf->Rect($x, $y, $lebar, $tinggi);
                $pdf->SetFont('DejaVu', '', 8.5);

                foreach ($barisKeterangan as $j => $baris) {
                    $pdf->SetXY($x, $y + self::PADDING_VERTIKAL + ($j * self::TINGGI_BARIS_KETERANGAN));
                    $pdf->Cell($lebar, self::TINGGI_BARIS_KETERANGAN, $baris, 0, 0, 'L');
                }
            } else {
                $indeks = $i < 4 ? $i : $i - 1;
                [$teks, $family, $style, $ukuran, $align] = $sel[$indeks];
                $pdf->SetFont($family, $style, $ukuran);
                $pdf->SetXY($x, $y);
                $pdf->Cell($lebar, $tinggi, $this->teks($teks), 1, 0, $align);
            }

            $x += $lebar;
        }

        $pdf->SetXY(self::MARGIN_KIRI, $y + $tinggi);
    }

    private function tulisBarisKosong(Fpdi $pdf, float $lebarKonten): void
    {
        $y = $pdf->GetY();
        $pdf->SetFont('DejaVu', '', 9);
        $pdf->SetXY(self::MARGIN_KIRI, $y);
        $pdf->Cell(
            $lebarKonten,
            self::TINGGI_BARIS,
            $this->teks('Tidak ada mutasi pada periode ini.'),
            1,
            0,
            'C',
        );
        $pdf->SetXY(self::MARGIN_KIRI, $y + self::TINGGI_BARIS);
    }

    /**
     * @param  array<string, mixed>  $info
     * @param  list<float>  $lebarKolom
     */
    private function tulisBarisTotal(Fpdi $pdf, array $info, array $lebarKolom): void
    {
        if ($pdf->GetY() + self::TINGGI_BARIS > $pdf->GetPageHeight() - self::MARGIN_BAWAH) {
            $pdf->AddPage();
            $this->tulisKepalaTabel($pdf, $lebarKolom);
        }

        $y = $pdf->GetY();
        $x = self::MARGIN_KIRI;
        $lebarLabel = array_sum(array_slice($lebarKolom, 0, 6));

        $pdf->SetFont('DejaVu', 'B', 9);
        $pdf->SetXY($x, $y);
        $pdf->Cell($lebarLabel, self::TINGGI_BARIS, $this->teks('TOTAL'), 1, 0, 'R');
        $x += $lebarLabel;

        $pdf->SetFont('DejaVuMono', '', 8.5);

        foreach ([
            $info['total_debit'],
            $info['total_kredit'],
            $info['saldo_akhir_periode'],
        ] as $i => $nilai) {
            $lebar = $lebarKolom[6 + $i];
            $pdf->SetXY($x, $y);
            $pdf->Cell($lebar, self::TINGGI_BARIS, $this->teks($nilai), 1, 0, 'R');
            $x += $lebar;
        }

        $pdf->SetXY(self::MARGIN_KIRI, $y + self::TINGGI_BARIS);
    }

    /**
     * @param  array<string, mixed>  $info
     */
    private function tulisFooter(Fpdi $pdf, array $info, float $lebarKonten): void
    {
        if ($pdf->GetY() + 10 + 10.2 > $pdf->GetPageHeight() - self::MARGIN_BAWAH) {
            $pdf->AddPage();
        }

        $y = $pdf->GetY() + 10;
        $teks = 'Dicetak pada '.$info['dicetak_pada'].' oleh '.$info['dicetak_oleh'].'.';

        $pdf->SetFont('DejaVu', '', 8.5);
        $pdf->SetXY(self::MARGIN_KIRI, $y);
        $pdf->Cell($lebarKonten, 10.2, $this->teks($teks), 0, 0, 'L');
        $pdf->SetXY(self::MARGIN_KIRI, $y + 10.2);
    }

    /**
     * Lebar kolom tabel mutasi (pt) dari persentase lebar konten.
     *
     * @return list<float>
     */
    private function lebarKolom(float $lebarKonten): array
    {
        $lebar = [];

        foreach (self::KOLOM_PERSEN as $persen) {
            $lebar[] = $lebarKonten * $persen / 100;
        }

        return $lebar;
    }

    /**
     * Bungkus teks (sudah cp1252) menjadi baris yang muat dalam lebar sel.
     *
     * @return list<string>
     */
    private function bungkus(Fpdi $pdf, string $teks, float $lebarMaksimal): array
    {
        $hasil = [];
        $barisIni = '';
        $daftarKata = preg_split('/\s+/', trim($teks)) ?: [];

        foreach ($daftarKata as $kata) {
            if ($kata === '') {
                continue;
            }

            $gabungan = $barisIni === '' ? $kata : $barisIni.' '.$kata;

            if ($pdf->GetStringWidth($gabungan) <= $lebarMaksimal) {
                $barisIni = $gabungan;

                continue;
            }

            if ($barisIni !== '') {
                $hasil[] = $barisIni;
                $barisIni = '';
            }

            while ($pdf->GetStringWidth($kata) > $lebarMaksimal) {
                $potongan = '';
                $panjang = strlen($kata);

                for ($i = 0; $i < $panjang; $i++) {
                    $calon = $potongan.$kata[$i];
                    if ($potongan !== '' && $pdf->GetStringWidth($calon) > $lebarMaksimal) {
                        break;
                    }
                    $potongan = $calon;
                }

                if ($potongan === '') {
                    $potongan = $kata[0];
                }

                $hasil[] = $potongan;
                $kata = substr($kata, strlen($potongan));
            }

            $barisIni = $kata;
        }

        if ($barisIni !== '') {
            $hasil[] = $barisIni;
        }

        return $hasil === [] ? [''] : $hasil;
    }

    private function teks(string $utf8): string
    {
        $hasil = @iconv('UTF-8', 'cp1252//TRANSLIT', $utf8);

        if ($hasil === false) {
            $hasil = mb_convert_encoding($utf8, 'Windows-1252', 'UTF-8');
        }

        return $hasil;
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
