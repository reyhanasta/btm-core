<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Rekening Koran Tabungan</title>
    <style>
        @page {
            size: a4 landscape;
            margin: 0.55in 0.7in;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            color: #000;
            font-family: "DejaVu Sans", sans-serif;
            font-size: 9pt;
            line-height: 1.2;
        }

        h1 {
            margin: 0 0 2pt;
            font-size: 14pt;
            font-weight: bold;
            text-align: center;
        }

        .sub {
            margin: 0 0 10pt;
            text-align: center;
            font-weight: bold;
            font-size: 10pt;
        }

        table.info {
            width: 100%;
            margin: 0 0 10pt;
            border-collapse: collapse;
        }

        table.info td {
            padding: 0;
            vertical-align: top;
        }

        table.info td.label {
            width: 15%;
            font-weight: bold;
        }

        table.info td.sep {
            width: 5%;
        }

        table.mutasi {
            width: 100%;
            border-collapse: collapse;
        }

        table.mutasi th,
        table.mutasi td {
            border: 1px solid #000;
            padding: 2pt 4pt;
            line-height: 1.15;
        }

        table.mutasi th {
            text-align: center;
            white-space: nowrap;
        }

        .center {
            text-align: center;
        }

        .right {
            text-align: right;
            white-space: nowrap;
        }

        .mono {
            font-family: "DejaVu Sans Mono", monospace;
            font-size: 8.5pt;
        }

        table.mutasi td.ket {
            font-size: 8.5pt;
        }

        .total td {
            font-weight: bold;
        }

        .footer {
            margin: 10pt 0 0;
            font-size: 8.5pt;
        }
    </style>
</head>

<body>
    <h1>REKENING KORAN</h1>
    <p class="sub">Mutasi Rekening Tabungan — BTM WM</p>

    <table class="info">
        <tbody>
            <tr>
                <td class="label">No. Rekening</td>
                <td class="mono">{{ $d['no_rekening'] }}</td>
                <td class="sep"></td>
                <td class="label">Nama Nasabah</td>
                <td>{{ $d['nama_nasabah'] }}</td>
            </tr>
            <tr>
                <td class="label">Produk</td>
                <td>{{ $d['produk'] }}</td>
                <td class="sep"></td>
                <td class="label">Periode</td>
                <td>{{ $d['periode'] }}</td>
            </tr>
            <tr>
                <td class="label">Saldo Awal</td>
                <td class="right mono">{{ $d['saldo_awal'] }}</td>
                <td class="sep"></td>
                <td class="label">Saldo Akhir Periode</td>
                <td class="right mono">{{ $d['saldo_akhir_periode'] }}</td>
            </tr>
        </tbody>
    </table>

    <table class="mutasi">
        <thead>
            <tr>
                <th style="width: 4%">No</th>
                <th style="width: 9%">Tanggal</th>
                <th style="width: 6%">Jam</th>
                <th style="width: 13%">Jenis Transaksi</th>
                <th>Keterangan</th>
                <th style="width: 10%">Kuitansi</th>
                <th style="width: 11%">Debit</th>
                <th style="width: 11%">Kredit</th>
                <th style="width: 11%">Saldo</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($d['rows'] as $i => $row)
                <tr>
                    <td class="center">{{ $i + 1 }}</td>
                    <td class="mono">{{ $row['tanggal'] }}</td>
                    <td class="mono">{{ $row['jam'] }}</td>
                    <td>{{ $row['jenis'] }}</td>
                    <td class="ket">{{ $row['keterangan'] }}</td>
                    <td class="mono">{{ $row['kuitansi'] }}</td>
                    <td class="right mono">{{ $row['debit'] }}</td>
                    <td class="right mono">{{ $row['kredit'] }}</td>
                    <td class="right mono">{{ $row['saldo'] }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="9" class="center">Tidak ada mutasi pada periode ini.</td>
                </tr>
            @endforelse
        </tbody>
        <tfoot>
            <tr class="total">
                <td colspan="6" class="right">TOTAL</td>
                <td class="right mono">{{ $d['total_debit'] }}</td>
                <td class="right mono">{{ $d['total_kredit'] }}</td>
                <td class="right mono">{{ $d['saldo_akhir_periode'] }}</td>
            </tr>
        </tfoot>
    </table>

    <p class="footer">Dicetak pada {{ $d['dicetak_pada'] }} oleh {{ $d['dicetak_oleh'] }}.</p>
</body>

</html>
