# BTM Core

Sistem core **microbanking koperasi syariah** (tabungan, pembiayaan, akuntansi double-entry, kuitansi). Dibangun dengan Laravel 13 + Inertia + React 19 di atas **database legacy MyISAM yang sudah berjalan** (`ussi-db` / `rengat`) tanpa mengubah skema lama selain 3 index tambahan.

## Stack

| Lapisan  | Teknologi                                                                          |
| -------- | ---------------------------------------------------------------------------------- |
| Backend  | PHP 8.3, Laravel 13, Fortify (login/sesi; registrasi mandiri dinonaktifkan)        |
| Frontend | React 19, TypeScript, Inertia v3, Tailwind CSS v4, Vite+                           |
| Database | MySQL 5.7 — 3 koneksi: `mysql` (core), `legacy` (sistem lama), `sys` (konfigurasi) |
| Test     | PHPUnit (Laravel test runner), PHPStan, Pint, vp check                             |

## Arsitektur database

| Koneksi  | `.env`        | Database                                    | Isi                                                                                                                                                    |
| -------- | ------------- | ------------------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------ |
| `mysql`  | `DB_*`        | `btm_core`                                  | Tabel aplikasi baru: `btm_settings`, `users` (+ `legacy_user_id`, `is_active`), role/permission Spatie, sesi/queue                                     |
| `legacy` | `DB_LEGACY_*` | `#mysql50#ussi-db` (dev) / `rengat` (studi) | Tabel inti lama (Nasabah, Tabung, Tabtrans, Kredit, Kretrans, Perkiraan, TransaksiMaster, TransaksiDetail, dll.) — **MyISAM, tanpa FK, latin1/cp1252** |
| `sys`    | `DB_SYS_*`    | `ussi_sys` (dev) / `rengat_sys`             | `sys_mysysid` (parameter), menu, user, template — read-only                                                                                            |

Nama DB dengan tanda hubung (`ussi-db`) dibaca MySQL sebagai `#mysql50#...` — karena itu `DB_LEGACY_DATABASE` ditulis `#mysql50#ussi-db` (lihat `config/database.php`).

### Konvensi legacy yang dipatuhi kode

- **ID global** — semua ID transaksi (`tabtrans_id`, `kretrans_id`, `transaksi_master.trans_id`, `transaksi_detail.trans_id`) berasal dari satu sequence `my_id_generator` (`App\Legacy\IdGenerator::next()`).
- **Atomicity MyISAM** — tulis multi-tabel dibungkus `LOCK TABLES … WRITE` via `App\Legacy\LegacyLock::run([...tabel], fn)`. Jangan pakai `DB::transaction` untuk tabel legacy (tidak mendukung rollback).
- **Teks latin1/cp1252** — konversi UTF-8 ↔ Windows-1252 lewat `App\Support\LegacyText` (`cut()` untuk kolom `char(n)`), model memakai `App\Casts\LegacyTextCast`; koneksi legacy di-set `PDO::ATTR_CASE => CASE_LOWER` agar nama kolom huruf besar bisa diakses lowercase.
- **Trigger & stored procedure** — validasi, proteksi hapus, cascade, dan posting saldo (`AccPerkiraanPostSaldoDK`, `MyErrorSP`) ada di trigger/proc database legacy; kode baru menulis baris lalu membiarkan trigger bekerja. Stored procedure dev hanya untuk DB dev/test (lihat bagian _Menyiapkan DB dev/test_).
- **Jurnal** — `App\Services\JurnalService::post()` membuat 1 `transaksi_master` + N `transaksi_detail` seimbang (debet = kredit) dan menunjuk sumber lewat `MODUL_ID_SOURCE` (`TAB`/`KRE`) + `TRANS_ID_SOURCE`.

## Fitur & halaman

| Halaman                                                                         | Route                       | Akses                                               |
| ------------------------------------------------------------------------------- | --------------------------- | --------------------------------------------------- |
| Dashboard                                                                       | `/dashboard`                | semua user login                                    |
| Nasabah (cari, detail, tambah, edit)                                            | `/nasabah*`                 | baca: semua; tulis: **admin**                       |
| Tabungan (daftar, buka rekening, detail, setor tunai, tarik tunai, transfer OB) | `/tabungan*`                | baca: semua; transaksi: **admin/teller/akuntansi**  |
| Pembiayaan (daftar, realisasi, detail, angsuran/pelunasan)                      | `/kredit*`                  | baca: semua; transaksi: **admin/teller/akuntansi**  |
| GL: Neraca Percobaan, Buku Besar, Jurnal Umum                                   | `/gl/*`                     | semua user login                                    |
| Kuitansi cetak                                                                  | `/kuitansi/{tab\|kre}/{id}` | semua user login (layout bersih + `window.print()`) |
| Pengguna (daftar, tambah, ubah, aktif/nonaktif, hapus, role)                    | `/users*`                   | kelola: **admin** (`users.manage`)                  |
| Role & izin akses (daftar, tambah, ubah, hapus, matriks izin)                   | `/roles*`                   | kelola: **admin** (`roles.manage`)                  |

Role awal: `admin`, `teller`, `akuntansi`; role lain (mis. `pengurus` baca-saja) dapat dibuat lewat `/roles`. Registrasi mandiri dimatikan; akun dibuat admin lewat `/users` atau seed. Role `admin` dilindungi sebagai super-user; user nonaktif tidak dapat login.

## Menjalankan lokal (dev)

### Prasyarat

1. PHP 8.3 + Composer, Node + npm.
2. MySQL 5.7 di `127.0.0.1:3306` berisi database `#mysql50#ussi-db` (data lama) dan `ussi_sys` (konfigurasi).
3. Database `btm_core` (otomatis dibuat `migrate` bila belum ada).
4. Di DB legacy dev sudah terpasang **stored procedure dev** (`MyErrorSP`, `AccPerkiraanPostSaldoDK`) dan definer trigger yang valid di mesin lokal. Untuk mesin baru tanpa dump lengkap, lihat bagian _Menyiapkan DB dev_.

### Langkah

```bash
cd btm-core
composer install
npm install
cp .env.example .env        # lalu isi DB_* / DB_LEGACY_* / DB_SYS_*
php artisan key:generate
php artisan migrate         # btm_core: btm_settings, users (+ legacy_user_id, is_active), tabel role/permission, + 3 index legacy
php artisan db:seed         # settings aplikasi + 3 user dev
npm run build               # atau: npm run dev (terminal terpisah untuk hot reload)
php artisan serve --host=127.0.0.1 --port=8000
```

Buka `http://127.0.0.1:8000`.

### Akun dev (password semua: `password`)

| Email                 | Role      |
| --------------------- | --------- |
| `admin@btm.local`     | admin     |
| `teller@btm.local`    | teller    |
| `akuntansi@btm.local` | akuntansi |

### Kesehatan data

```bash
php artisan btm:reconcile --dari=2026-12-19 --sampai=2026-12-19
```

Memeriksa (per periode): jurnal tidak seimbang, master tanpa detail, detail yatim dalam jendela ID periode, dan sequence `NEXT_ID` tertinggal di belakang ID maksimum. Exit code 0 = bersih.

## Menyiapkan DB dev/test

- **Test suite** memakai `btm_core_test` + `rengat_test` (lihat `.env.testing` & `phpunit.xml`), dan **tidak pernah menyentuh** `ussi-db`/`ussi_sys`.
- `php artisan btm:make-test-db` membuat ulang `rengat_test` (18 tabel inti + trigger + proc dev) dari nol, lalu `php artisan migrate --env=testing --force`.
- `database/dev-only/legacy-procs.sql` — pengganti proc legacy (`MyErrorSP`, `AccPerkiraanPostSaldoDK`) khusus dev. **Jangan jalankan ke DB produksi** (proc asli sudah ada di prod).
- `App\Console\Commands\MakeTestDb` dan `App\Legacy\DevProcedures` menolak berjalan bila `APP_ENV=production`.

## Test & kualitas kode

```bash
php artisan test          # suite penuh (unit + feature, service + halaman + reconcile)
composer lint             # Pint
npm run check             # format + lint frontend (vp check)
npm run types:check       # TypeScript via tsc --noEmit
```

## Struktur folder penting

```
app/
  Casts/LegacyTextCast.php     konversi cp1252 ↔ UTF-8 untuk kolom legacy
  Console/Commands/            Reconcile, MakeTestDb, InstallFeaturesCommand
  Exceptions/                  exception domain (BtmException & turunan)
  Http/Controllers/            Dashboard, Nasabah, Tabungan, Kredit, Gl, Kuitansi
  Http/Middleware/             HandleInertiaRequests, EnsureUserIsActive
  Legacy/                      IdGenerator, LegacyLock, DevProcedures
  Models/                      model legacy (LegacyModel) + BtmSetting
  Services/                    JurnalService, TabunganService, KreditService, NasabahService
  Support/                     LegacyText, Terbilang
database/
  migrations/                  3 migration btm-core + 2026_12_19_000000_add_legacy_indexes (additive, guarded)
  seeders/BtmSeeder.php        settings + user dev
  dev-only/legacy-procs.sql    stored procedure dev (JANGAN untuk prod)
resources/js/pages/            halaman Inertia (React/TSX)
routes/web.php                 route aplikasi
tests/LegacyTestCase.php       basis test DB truncation untuk MyISAM
```

## Catatan produksi

- **Stored procedure**: prod sudah memiliki `MyErrorSP` & `AccPerkiraanPostSaldoDK` asli. Jangan jalankan file dev-only / `DevProcedures`.
- **Migration legacy**: `add_legacy_indexes` hanya menambah `transaksi_detail(master_id)`, `transaksi_detail(kode_perk)`, `transaksi_master(tgl_trans)` (idempoten, guarded `SHOW INDEX`). Di tabel 7,2 jt baris (MyISAM) build index memakan ±1–2 menit dan mengunci tabel — jadwalkan di luar jam operasional.
- **Trigger legacy**: definer trigger harus user yang ada di server prod; cek dengan `SELECT TRIGGER_NAME, DEFINER FROM information_schema.TRIGGERS`.
- **Zona waktu**: `APP_TIMEZONE=Asia/Jakarta` (default di `config/app.php`).
- **Zero-date legacy**: sebagian row lama punya tanggal `0000-00-00` / tahun mustahil. Kode tidak memakai cast tanggal Eloquent; format via helper di `resources/js/lib/btm.ts` (menampilkan `-`).
- **Nama lembaga** di kuitansi dibaca dari `btm_settings` (`nama_lembaga`, `alamat_lembaga`, `kota_lembaga`) — sesuaikan setelah `db:seed`, atau ubah lewat tabel `btm_settings`.
- DB lama **tidak diubah skemanya** selain 3 index tersebut; sebaiknya tetap ada backup sebelum menjalankan migration pertama.
