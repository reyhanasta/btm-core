<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>SPP</title>
    <style>
        @page {
            size: a4;
            margin: 1in 1.25in;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            color: #000;
            font-family: "DejaVu Sans", sans-serif;
            font-size: 11pt;
            line-height: 1.2;
        }

        h1 {
            margin: 0 0 8pt;
            font-size: 14pt;
            font-weight: bold;
            line-height: 1.1;
            text-align: center;
        }

        h2 {
            margin: 10pt 0 6pt;
            font-size: 14pt;
            font-weight: bold;
            text-align: center;
        }

        p {
            margin: 0 0 4pt;
            font-weight: bold;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        .info td {
            padding: 0;
            line-height: 1.15;
            vertical-align: top;
        }

        .info td.label {
            width: 38%;
            font-weight: bold;
        }

        .info td.value {
            width: 62%;
        }

        .info td.value-name {
            font-size: 12pt;
        }

        .bold {
            font-weight: bold;
        }

        .signature {
            width: 120%;
            margin: 24pt -10% 24pt;
            padding-top: 8pt;
            padding-bottom: 18pt;
            table-layout: fixed;
            text-align: center;
            page-break-inside: avoid;
        }

        .signature th,
        .signature td {
            width: 25%;
            padding-left: 6pt;
            padding-right: 6pt;
            text-align: center;
            vertical-align: top;
        }

        .signature th {
            padding-top: 0;
            font-size: 10pt;
            padding-bottom: 80pt;
            font-weight: normal;
        }

        .signature td {
            font-size: 8pt;
            font-weight: bold;
            letter-spacing: -0.3pt;
            line-height: 1.1;
            padding-top: 2pt;
            padding-bottom: 2pt;
        }

        .ndk-intro {
            margin: 0 0 4pt;
            font-weight: normal;
        }

        .ndk th,
        .ndk td {
            border: 1px solid #000;
            line-height: 1.15;
            padding: 1pt 4pt;
            font-size: 11pt;
        }

        .ndk th {
            font-weight: bold;
            text-align: center;
        }

        .ndk .center {
            text-align: center;
        }

        .ndk .uang {
            text-align: right;
            white-space: nowrap;
        }

        .ndk td.no {
            width: 7%;
        }

        .ndk td.penjelasan {
            width: 43%;
        }

        .ndk td.debit,
        .ndk td.kredit {
            width: 25%;
        }
    </style>
</head>

<body>
    <h1>Surat Perintah Pembayaran</h1>

    <p>Harap dibayarkan kepada :</p>

    <table class="info">
        <tbody>
            <tr>
                <td class="label">Nama</td>
                <td class="value value-name">{{ $d['nama_pihak_1'] }}</td>
            </tr>
            <tr>
                <td class="label">Nomor Aqad</td>
                <td class="value">{{ $d['no_akad'] }}</td>
            </tr>
            <tr>
                <td class="label">Jenis Pembiayaan</td>
                <td class="value">{{ $d['payment_type'] }}</td>
            </tr>
            <tr>
                <td class="label">Tgl Cair</td>
                <td class="value">{{ $d['tanggal_pencairan'] }}</td>
            </tr>
            <tr>
                <td class="label">Plafon</td>
                <td class="value">{{ $d['plafon'] }}</td>
            </tr>
            <tr class="bold">
                <td class="label">Biaya:</td>
                <td class="value"></td>
            </tr>
            <tr>
                <td class="label">Provisi 2%</td>
                <td class="value">{{ $d['biaya_profisi'] }}</td>
            </tr>
            <tr>
                <td class="label">Administrasi</td>
                <td class="value">{{ $d['biaya_adm'] }}</td>
            </tr>
            <tr>
                <td class="label">Meterai</td>
                <td class="value">{{ $d['biaya_materai'] }}</td>
            </tr>
            <tr>
                <td class="label">Fee Meterai</td>
                <td class="value">{{ $d['fee_materai'] }}</td>
            </tr>
            <tr class="bold">
                <td class="label">Jumlah Potongan</td>
                <td class="value">{{ $d['potongan_biaya'] }}</td>
            </tr>
            <tr class="bold">
                <td class="label">Jumlah Dibayarkan</td>
                <td class="value">{{ $d['biaya_total'] }}</td>
            </tr>
        </tbody>
    </table>

    <table class="signature">
        <thead>
            <tr>
                <th>Disetujui Oleh</th>
                <th>Dibayarkan Oleh</th>
                <th>Dibuat Oleh</th>
                <th>Diterima Oleh Debitur</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>{{ $d['nama_pihak_2'] }}</td>
                <td>{{ $d['nama_pihak_3'] }}</td>
                <td>{{ $d['nama_pihak_4'] }}</td>
                <td>{{ $d['nama_pihak_1'] }}</td>
            </tr>
        </tbody>
    </table>

    <h2>Nota Debet Kredit</h2>

    <p class="ndk-intro">Kami telah melakukan debet/kredit atas rekening sebagai berikut:</p>

    <table class="ndk">
        <thead>
            <tr>
                <th>No</th>
                <th>Penjelasan</th>
                <th>Debit</th>
                <th>Kredit</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td class="no center">1</td>
                <td class="penjelasan">Pembiayaan Murabahah</td>
                <td class="debit uang">{{ $d['pembiayaan_murabaah'] }}</td>
                <td class="kredit uang"></td>
            </tr>
            <tr>
                <td class="no center">2</td>
                <td class="penjelasan">Pendapatan Administrasi</td>
                <td class="debit uang"></td>
                <td class="kredit uang">{{ $d['biaya_adm'] }}</td>
            </tr>
            <tr>
                <td class="no center">3</td>
                <td class="penjelasan">Pendapatan Provisi</td>
                <td class="debit uang"></td>
                <td class="kredit uang">{{ $d['biaya_profisi'] }}</td>
            </tr>
            <tr>
                <td class="no center">4</td>
                <td class="penjelasan">Persediaan Materai</td>
                <td class="debit uang"></td>
                <td class="kredit uang">{{ $d['biaya_materai'] }}</td>
            </tr>
            <tr>
                <td class="no center">5</td>
                <td class="penjelasan">Pendapatan Fee Materai</td>
                <td class="debit uang"></td>
                <td class="kredit uang">{{ $d['fee_materai'] }}</td>
            </tr>
            <tr>
                <td class="no center">6</td>
                <td class="penjelasan">Pendapatan Murabahah</td>
                <td class="debit uang"></td>
                <td class="kredit uang">{{ $d['pendapatan_murabaah'] }}</td>
            </tr>
            <tr class="bold">
                <td class="no center"></td>
                <td class="penjelasan">Jumlah</td>
                <td class="debit uang">{{ $d['total_debet'] }}</td>
                <td class="kredit uang">{{ $d['total_kredit'] }}</td>
            </tr>
            <tr>
                <td class="no center"></td>
                <td class="penjelasan">Tunai</td>
                <td class="debit uang"></td>
                <td class="kredit uang">{{ $d['total_kredit_debit'] }}</td>
            </tr>
        </tbody>
    </table>
</body>

</html>