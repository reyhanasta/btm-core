<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Akad Pembiayaan Al-Murabahah</title>
    <style>
        @page {
            size: a4;
            margin: 0.5in 1in;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            color: #000;
            font-family: "DejaVu Sans", sans-serif;
            font-size: 8.5pt;
            line-height: 1;
        }

        h1 {
            margin: 0 0 2pt;
            font-size: 12pt;
            font-weight: bold;
            text-align: center;
        }

        p {
            margin: 0 0 1.5pt;
        }

        .nomor {
            margin: 0 0 4pt;
            text-align: center;
            font-weight: bold;
        }

        .justify {
            text-align: justify;
        }

        .indent {
            margin: 0 0 2pt 18pt;
        }

        .center {
            margin: 4pt 0 2pt;
            text-align: center;
            font-weight: bold;
        }

        .pasal {
            margin: 4pt 0 2pt;
            text-align: center;
            font-weight: bold;
        }

        table.rincian {
            width: 100%;
            border-collapse: collapse;
            margin: 0 0 1.5pt;
        }

        table.rincian td {
            padding: 0;
            vertical-align: bottom;
        }

        table.rincian td.label {
            width: 65%;
            white-space: nowrap;
        }

        table.rincian td.value {
            width: 35%;
            white-space: nowrap;
        }

        .signature {
            width: 100%;
            margin: 10pt 0 0;
            table-layout: fixed;
            text-align: center;
            page-break-inside: avoid;
        }

        .signature td {
            width: 33.33%;
            padding: 0 12pt;
            text-align: center;
            vertical-align: top;
        }

        .signature td.gap {
            height: 32pt;
        }

        .signature td.name {
            font-size: 7pt;
            font-weight: bold;
            letter-spacing: -0.3pt;
            white-space: nowrap;
        }

        .page-break {
            page-break-before: always;
        }

        .kuasa p {
            text-indent: 0.4in;
        }

        .kuasa .kuasa-judul,
        .kuasa .kuasa-no,
        .kuasa .center,
        .kuasa .no-indent {
            text-indent: 0;
        }

        .kuasa-judul {
            margin: 0 0 2pt;
            font-weight: bold;
            text-align: center;
        }

        .kuasa-no {
            margin: 0 0 6pt;
            font-weight: bold;
            text-align: center;
        }

        .kuasa-ttd {
            margin-top: 10pt;
        }

        .kuasa-ttd td {
            vertical-align: top;
        }

        .kuasa-ttd td.name {
            font-size: 7.5pt;
            letter-spacing: -0.2pt;
        }

        .right {
            text-align: right;
        }

        ul,
        ol {
            margin: 0 0 1.5pt;
            padding-left: 14pt;
        }

        li {
            margin: 0 0 1.5pt;
        }

        ul ul {
            margin: 0;
        }

        table.kuasa-data td.label {
            width: auto;
            padding-right: 12pt;
        }

        table.kuasa-data td.value {
            white-space: nowrap;
        }
    </style>
</head>

<body>
    <h1>AKAD AL MURABAHAH</h1>

    <p class="nomor">Nomer :{{ $d['no_akad'] }}/{{ $d['bulan_romawi'] }}/BTMWM/{{ $d['tahun'] }}</p>

    <p class="justify"><strong>AKAD PEMBIAYAAN AL-MURABAHAH</strong> ini dibuat dan ditandatangani pada hari
        {{ $d['date_terbilang'] }} oleh dan antara:
    </p>

    <ul>
        <li class="justify"><strong>BTM WM</strong> yang berkedudukan di Jalan H. Agus Salim, dalam hal ini diwakili
            oleh
            {{ $d['pihak_pertama'] }} selaku KEPALA KANTOR BTM WM Rengat, selanjutnya disebut sebagai Penyedia
            Pembiayaan
            disebut PIHAK PERTAMA.
        </li>
        <li class=" justify"><strong>{{ $d['pihak_kedua'] }}</strong>, Pedagang bertempat tinggal di
            {{ $d['alamat_pihak_kedua'] }}. Pemegang KTP No. {{ $d['ktp_pihak_kedua'] }}, diterbitkan Kelurahan KAMPUNG
            DAGANG, dalam hal ini bertindak untuk dan atas nama diri pribadinya, selanjutnya disebut sebagai PIHAK
            KEDUA.
        </li>
    </ul>

    <p>Para pihak terlebih dahulu menerangkan hal-hal sebagai berikut:</p>

    <p class="justify">Selanjutnya kedua belah pihak (Para Pihak) sepakat menuangkan akad pembiayaan Al MURABAHAH dengan
        ketentuan sebagai berikut:</p>

    <p class="pasal">Pasal 1<br>PEMBIAYAAN DAN PENGGUNAANNYA</p>

    <p class="justify">Pihak Pertama berjanji untuk menyediakan fasilitas pembiayaan kepada Pihak Kedua yang semata-mata
        hanya digunakan untuk; pembelian barang-barang dagangan, dan Pihak Kedua berjanji dan mengikatkan diri untuk
        menerima fasilitas pembiayaan tersebut dan karenanya telah berutang kepada Pihak Pertama sejumlah sebagai
        berikut:</p>

    <table class="rincian">
        <tbody>
            <tr>
                <td class="label">Jumlah Pembiayaan</td>
                <td class="value">{{ $d['jml_pembiayaan'] }}</td>
            </tr>
            <tr>
                <td class="label">Biaya-biaya (nisbah)</td>
                <td class="value">{{ $d['nisbah'] }}</td>
            </tr>
            <tr>
                <td class="label">Jumlah Utang</td>
                <td class="value">{{ $d['jml_utang'] }}</td>
            </tr>
            <tr>
                <td class="label">Pembayaran setiap hari</td>
                <td class="value">{{ $d['angsuran'] }}</td>
            </tr>
        </tbody>
    </table>

    <p>Pihak Pertama member kuasa pada pihak kedua untuk membeli barang dagangan dengan rincian terlampir</p>

    <p class="pasal">Pasal 2<br>JANGKA WAKTU PEMBIAYAAN</p>

    <p class="justify">Pembiayaan dimaksud dalam akad ini berlangsung untuk jangka waktu 100 hari kerja terhitung sejak
        tanggal akad ini ditandatangani sampai dengan tanggal <strong>{{ $d['akad_date'] }}.</strong></p>

    <p class="pasal">Pasal 3<br>PENARIKAN PEMBIAYAAN</p>

    <p class="justify">Memperhatikan dan mentaati ketentuan-ketentuan yang ditetapkan oleh Pihak Pertama sebagai
        penyedia fasilitas pembiayaan, dengan ini mengikatkan diri mengizinkan Pihak Kedua menarik pembiayaan setelah
        memenuhi syarat-syarat sebagai berikut:</p>

    <ul>
        <li class="justify">Menyerahkan kepada Pihak Pertama permohonan realisasi pembiayaan yang berisi rincian
            barang-barang dagangan yang akan dibiayai dengan fasilitas pembiayaan.</li>
        <li class="justify">Menyerahkan kepada Pihak Pertama seluruh dokumen-dokumen Pihak Kedua tidak terlepas
            dokumen-dokumen jaminan yang berkaitan dengan akad ini.</li>
        <li class="justify">Setiap penarikan pembiayaan seluruh atau sebagian oleh Pihak Kedua berkewajiban untuk
            membuat dan menerima tanda bukti penerimaan uang dan menyerahkannya kepada Pihak Pertama.</li>
        <li class="justify">Memberikan setiap saat pada Pihak Pertama untuk melakukan penilaian kembali atas
            perhitungan usaha yang diajukan Pihak kedua, dan menerima perhitungan usaha tersebut dari Pihak Kedua
            disertai bukti-bukti.</li>
    </ul>

    <p class="pasal">Pasal 4<br>JANGKA WAKTU DAN CARA PEMBAYARAN</p>

    <ol>
        <li class="justify">Pihak Kedua berjanji untuk mengikatkan diri membayar kembali jumlah angsuran seluruh
            utangnya kepada Pihak Pertama sebagaimana tersebut dalam Pasal 1 dalam akad ini; dalam jangka waktu 100 hari
            kerja terhitung dari tanggal akad ditandatangani, dengan cara mengangsur sesuai dengan jadwal angsuran yang
            ditetapkan (terlampir dalam perjanjian ini).</li>
        <li class="justify">Setiap pembayaran oleh Pihak Kedua kepada Pihak Pertama lebih dahulu digunakan untuk
            membayar biaya administrasi dan biaya lainnya berdasarkan akad ini, dan sisanya dihitung sebagai pembayaran
            angsuran atas barang dan margin keuntungan.</li>
    </ol>

    <p class="pasal">Pasal 5<br>PEMBAYARAN KEMBALI</p>

    <p class="justify">Dengan memperhatikan ketentuan-ketentuan yang ditetapkan Pihak Pertama tentang pembatasan
        penyediaan dana, maka dengan ini Pihak Pertama Memberikan ijin kepada Pihak Kedua untuk memenuhi persyaratan
        sebagai berikut:</p>
    <ul>
        <li class="justify">Pihak Kedua berjanji mengikatkan diri untuk melunasi pembiayaan yang diterimanya, berikut
            margin keuntungan (nisbah) sesuai dengan jadual angsuran yang ditetapkan terlampir dalam akad ini.</li>
        <li class="justify">Untuk keperluan tersebut Pihak Kedua memberikan kuasa kepada Pihak Pertama membebani
            tabungan yang ada pada Pihak Pertama.</li>
        <li class="justify">Dalam hal Pihak Kedua membayar kembali atau melunasi pembiayaan yang diberikan Pihak
            Pertama lebih awal dari jadwal yang diperjanjikan, maka tidak berarti pembayaran tersebut akan menghapus
            atau mengurangi margin keuntungan sebagaimana yang ditetapkan dalam akad ini.</li>
    </ul>

    <p class="pasal">Pasal 6<br>SISTEM BAGI HASIL</p>

    <p class="justify">Pihak Pertama dan Pihak Kedua, sepakat untuk saling mengikatkan diri satu dengan lainnya, bahwa
        margin keuntungan (nisbah) adalah :</p>
    <ul>
        <li class="justify">0,1% (nol koma satu persen) dari plafon pembiayaan setiap hari.</li>
        <li class="justify">Pihak Kedua menyatakan bersedia melaksanakan angsuran pokok berikut margin keuntungan
            (nisbah) setiap hari.</li>
        <li class="justify">Pihak Kedua berjanji untuk mengikatkan diri untuk menyerahkan perhitungan barang-barang
            yang akan dibiayai dengan fasilitas pembiayaan secara periodik.</li>
    </ul>

    <p class="pasal">Pasal 7<br>PERNYATAAN DAN JAMINAN</p>

    <p class="justify">Untuk menjamin pelunasan atas pembiayaan ini tepat pada waktunya, maka Pihak Kedua
        berjanji untuk menyerahkan jaminan dan membuat pengikatan kepada Pihak Pertama dan merupakan tidak
        terpisahkan dari akad ini. Adapun jaminan yang diberikan berupa: <strong>Seluruh barang dagangan dan seluruh
            aset
            yang dimiliki, serta peralatan-peralatan yang menurut BTM WM layak untuk
            dijaminkan{{ trim($d['jaminan']) === '' ? '' : ' ' . $d['jaminan'] }}.</strong></p>

    <p class="pasal">Pasal 8<br>WANPRESTASI (CEDERA JANJI) DAN AKIBAT HUKUMNYA</p>

    <ol>
        <li class="justify">Pihak Pertama berhak untuk menuntut (menagih) pembayaran dari Pihak Kedua atau siapa pun
            juga yang memperoleh hak daripadanya bila terjadi salah satu hak atau sebagian atas seluruh jumlah utang
            kepada Pihak Pertama berdasarkan akad ini, untuk dibayar seketika dan sekaligus tanpa diperlukan adanya
            surat pemberitahuan, surat teguran atau surat lainnya, apabila:
            <ul>
                <li class="justify">Pihak Kedua tidak melaksanakan kewajiban pembayaran (pelunasan) pada waktu yang
                    diperjanjikan sesuai dengan tanggal jatuh tempo.</li>
                <li class="justify">Surat-surat, keterangan yang diberikan kepada Pihak Pertama tidak benar atau
                    palsu.</li>
                <li class="justify">Pihak Kedua atau pihak yang mewakili nasabah dalam akad ini, menjadi pemboros,
                    pemabuk atau dihukum berdasarkan putusan Pengadilan yang telah berkekuatan hukum tetap (in kracht
                    van gewijsde) karena perbuatan kejahatan yang dilakukannya diancam hukuman penjara atau kurungan
                    satu tahun lebih.</li>
            </ul>
        </li>
        <li class="justify">Apabila Pihak Kedua, sebagaimana tersebut dalam Pasal 5 tidak melaksanakan pembayaran
            seketika dan sekaligus maka Pihak Pertama berhak menjual barang-barang yang menjadi jaminan, dan hasil
            penjualannya akan digunakan untuk melunasi sisa utang.</li>
        <li class="justify">Harga penjualan barang jaminan ditetapkan oleh Pihak Pertama dan dilakukan di bawah tangan
            dengan harga yang wajar menurut harga pasar.</li>
        <li class="justify">Jika hasil penjualan barang jaminan tidak mencukupi untuk membayar utang Pihak Pertama,
            maka nasabah dengan ini berjanji mengikatkan diri bertanggung jawab melunasi sisa utangnya yang belum
            dibayar sampai dengan lunas, atau sebaliknya apabila hasil penjualan barang jaminan melebihi utang atau
            sisa utang kepada Pihak Pertama, maka Pihak Pertama akan mengembalikan kelebihan tersebut kepada Pihak
            Kedua.</li>
    </ol>
    <p class="pasal">Pasal 9<br>PENYELESAIAN PERSELISIHAN</p>

    <ol>
        <li class="justify">Apabila terjadi perbedaan pendapat dalam memahami atau menafsirkan bagian-bagian dari isi,
            atau terjadi perselisihan dalam melaksanakan akad ini, maka Pihak Kedua dan Pihak Pertama berusaha untuk
            menyelesaikan secara musyawarah dan mufakat.</li>
        <li class="justify">Apabila dalam usaha menyelesaikan pendapat atau perselisihan melalui musyawarah untuk
            mufakat tidak menghasilkan keputusan yang disepakati oleh kedua belah pihak, maka dengan ini Pihak Kedua
            dan Pihak Pertama sepakat untuk menunjuk domisili hukum Pengadilan Negeri Rengat dan lembaga hukum yang
            ada di daerah domisili.</li>
    </ol>
    <p class="pasal">Pasal 10<br>PENUTUP</p>

    <ol>
        <li class="justify">Apabila hal-hal yang belum diatur dalam akad ini, maka Pihak Pertama dan Pihak Kedua
            sepakat akan mengaturnya dalam suatu addendum.</li>
        <li class="justify">Addendum terhadap akad ini merupakan satu kesatuan yang tidak terpisahkan dari akad
            ini.</li>
    </ol>

    <p class="justify">Demikian akad ini dibuat bermaterai cukup yang memiliki kekuatan hukum.</p>

    <table class="signature">
        <tbody>
            <tr>
                <td><strong>BTM WM<br>PIHAK PERTAMA</strong></td>
                <td><strong>PIHAK KEDUA</strong></td>
                <td><strong>PENJAMIN</strong></td>
            </tr>
            <tr>
                <td class="gap"></td>
                <td class="gap"></td>
                <td class="gap"></td>
            </tr>
            <tr>
                <td class="name">{{ $d['pihak_pertama'] }}</td>
                <td class="name">{{ $d['pihak_kedua'] }}</td>
                <td class="name">{{ $d['penjamin'] }}</td>
            </tr>
        </tbody>
    </table>

    <div class="page-break kuasa">
        <p class="kuasa-judul">SURAT KUASA MENJUAL/MEMINDAHKAN HAK DAN PEMBERIAN PINJAMAN</p>

        <p class="kuasa-no">NO:{{ $d['no_akad'] }} Tanggal {{ $d['date'] }}</p>

        <p class="justify">Yang bertanda tangan di bawah ini <strong>{{ $d['pihak_kedua'] }}</strong> dalam hal ini
            bertindak atas diri sendiri dan atau atas nama: <strong>{{ $d['pihak_kedua'] }}</strong> disebut PEMINJAM,
            dengan ini memberi kuasa yang tidak dapat ditarik kembali ke BTM WM RENGAT untuk menjual atau untuk
            memindahkan hak dalam bentuk apapun baik di muka umum maupun di bawah tangan dengan harga yang dianggap
            patut oleh BTM WM-RENGAT atas barang-barang berupa:</p>

        <p>Debitur menyerahkan jaminan berupa stock barang dagangan dan beserta peralatan-peralatan yang menurut BTM WM
            layak untuk dijaminkan.</p>

        <p class="justify no-indent">yang diserahkan kepada BTM WM-RENGAT sebagai jaminan dari pinjaman berdasarkan
            surat
            perjanjian pembiayaan nomor :{{ $d['no_akad'] }}/{{ $d['bulan_romawi'] }}/{{ $d['tahun'] }} Tanggal :
            {{ $d['date'] }} dan atau berdasarkan apapun apabila BTM WM-RENGAT menganggap bahwa PEMINJAM tersebut di
            atas tidak memenuhi kewajiban membayar utang yang timbul sebagai akibat dari hal-hal tersebut di atas
            termasuk pembayaran bagi hasil, provisi dan ongkos-ongkos lainnya yang sepenuhnya akan ditentukan oleh BTM
            WM-RENGAT.
        </p>

        <p class="justify">Semua hasil penjualan barang-barang tersebut setelah dikurangi ongkos-ongkos supaya
            diperhitungkan untuk melunasi utang PEMINJAM kepada BTM WM-RENGAT.</p>

        <p class="justify">Terhitung sejak tanggal Surat Kuasa ini ditandatangani, BTM WM-RENGAT berhak dan berwenang
            untuk mengurus, menandatangani surat-surat sehubungan dengan jaminan-jaminan tersebut, baik terhadap yang
            berwajib maupun kepada pihak yang lain. Selanjutnya kepada BTM WM-RENGAT dikuasakan untuk membuat dan
            menandatangani surat jual beli proses verbal lelang umum, memberi kwintansi untuk semua penerimaan uang dan
            semua tindakan yang berhubungan dengan pemindahan hak penjualan barang.</p>

        <p class="justify">Dengan ini pula yang bertanda tangan di bawah ini mengikat diri untuk mematuhi, memenuhi
            segala keputusan BTM WM-RENGAT mengenai barang-barang tersebut.</p>

        <p>Dengan ini memberikan kuasa kepada :</p>

        <table class="rincian">
            <tbody>
                <tr>
                    <td class="label">Nama</td>
                    <td class="value">:{{ $d['pihak_kedua'] }}</td>
                </tr>
                <tr>
                    <td class="label">Alamat</td>
                    <td class="value">:{{ $d['alamat_pihak_kedua'] }}</td>
                </tr>
                <tr>
                    <td class="label">Nomor KTP</td>
                    <td class="value">: {{ $d['no_ktp'] }}</td>
                </tr>
            </tbody>
        </table>
        <p>Untuk tambahan modal usaha {{ $d['usaha'] }}, sebagaimana persetujuan yang tercantum dalam Surat
            Pemberitahuan Pencairan Pembiayaan, Nomor {{ $d['no_akad'] }}</p>

        <p>Tanggal : {{ $d['date'] }}</p>

        <p class="center">RINCIAN PEMBELIAN BARANG</p>

        <table class="rincian">
            <tbody>
                <tr>
                    <td class="label">BELI {{ $d['product'] }}</td>
                    <td class="value">{{ $d['jml_pembiayaan'] }}</td>
                </tr>
            </tbody>
        </table>

        <table class="rincian kuasa-data">
            <tbody>
                <tr>
                    <td class="label">Jumlah</td>
                    <td class="value">{{ $d['jml_pembiayaan'] }}</td>
                </tr>
            </tbody>
        </table>

        <p>Demikian Surat Kuasa ini dibuat untuk dapat dipergunakan seperlunya.</p>

        <table class="signature">
            <tbody>
                <tr>
                    <td>Pemberi Kuasa</td>
                    <td class="right">Rengat, {{ $d['date'] }}<br> Penerima Kuasa</td>
                </tr>
                <tr>
                    <td style="height: 40pt;"></td>
                    <td></td>
                </tr>
                <tr>
                    <td class="name">{{ $d['pihak_pertama'] }}</td>
                    <td class="name right">{{ $d['pihak_kedua'] }}</td>
                </tr>
            </tbody>
        </table>
    </div>
</body>

</html>