# Changelog

Semua perubahan penting pada aplikasi ini didokumentasikan di file ini.

Format mengikuti [Keep a Changelog](https://keepachangelog.com/id/1.1.0/),
dan versi mengikuti [Semantic Versioning](https://semver.org/lang/id/).

## [Unreleased]

### Added

- **Verifikasi data master (maker-checker)** untuk nasabah, rekening tabungan, dan rekening pembiayaan:
    - Menu dan halaman **Verifikasi Data** (`/verifikasi`) untuk melihat, mencari, dan memverifikasi data berstatus menunggu.
    - Status verifikasi: `'0'` = menunggu verifikasi, `'1'` = terverifikasi, dan `NULL` (data lama) dianggap sudah terverifikasi.
    - Verifikasi hanya dapat dilakukan pengguna dengan izin `verification.manage`, dan verifikator harus berbeda dari pengguna pembuat data.
    - Setiap verifikasi dicatat ke log aktivitas pada log `verification`.
- **Definisi Produk & Integrasi COA** (`/master/produk`) untuk mengelola produk tabungan, integrasi tabungan, produk pembiayaan, dan integrasi pembiayaan beserta pemetaan akun COA.
- Izin `verification.manage` pada katalog izin, seeder, dan migration; secara default diberikan ke role `admin`.
- Validasi definisi produk: kode produk wajib alfanumerik dan unik, angka tidak boleh negatif, serta kode COA harus terdaftar.

### Changed

- Semua dialog konfirmasi browser (`window.confirm`) — cetak kuitansi setelah buka rekening tabungan, setoran/penarikan/transfer tabungan, hapus role, dan hapus pengguna — kini menggunakan modal `AlertDialog` berukuran small.
- Nasabah baru mengikuti parameter IBS `CSS_VERIFIKASI_DATA`: `MANUAL` menghasilkan status menunggu verifikasi (`'0'`), sedangkan `OTOMATIS`/default langsung terverifikasi (`'1'`).
- Rekening tabungan baru mengikuti parameter IBS `TAB_VERIFIKASI_REKENING`: `MANUAL` menghasilkan status menunggu verifikasi (`'0'`), sedangkan `OTOMATIS`/default langsung terverifikasi (`'1'`). `userid` pembuat rekening sekarang disimpan.
- Nasabah berstatus menunggu verifikasi tidak ditampilkan pada pencarian nasabah untuk buka rekening maupun realisasi pembiayaan, serta ditolak saat proses buka rekening dan realisasi.
- Rekening tabungan berstatus menunggu verifikasi tidak ditampilkan pada pencarian rekening aktif serta ditolak untuk setoran, penarikan, dan transfer.
- Rekening pembiayaan berstatus menunggu verifikasi ditolak untuk pembayaran angsuran.
- Realisasi pembiayaan baru melalui web langsung ditandai terverifikasi (`'1'`).

### Fixed

- Buka rekening tabungan dengan setoran awal pada mode verifikasi rekening `MANUAL` kini ditolak sebelum transaksi dan jurnal diposting; buka rekening dengan setoran awal nol tetap dapat dilakukan dan menunggu verifikasi.
- Kode definisi produk yang mengandung karakter tidak aman (misalnya `/`, spasi, atau titik) ditolak sehingga tidak menghasilkan data yang tidak dapat diakses melalui URL edit.

> Catatan: kolom `verifikasi` pada transaksi (`tabtrans`/`kretrans`) tetap mengikuti parameter `TAB_VERIFIKASI_TRANSAKSI` dan tidak berubah oleh fitur verifikasi data master ini.
