<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Fixture minimal untuk test suite (DB: rengat_test + btm_core_test).
 * Akun perkiraan mengikuti hierarki nyata: level 0 (1 digit) → 1 (3 digit) → 2 (5 digit) → 3 (7 digit).
 */
class TestSeeder extends Seeder
{
    public function run(): void
    {
        $legacy = DB::connection('legacy');

        // Legacy test DB minimal belum menyertakan tabel konfigurasi integrasi.
        $legacy->unprepared('DROP TABLE IF EXISTS `tab_integrasi`');
        $legacy->unprepared(
            'CREATE TABLE `tab_integrasi` (
                `KODE_INTEGRASI` char(3) NOT NULL,
                `DESKRIPSI_INTEGRASI` char(40) DEFAULT NULL,
                `SUKU_BUNGA_DEFAULT` decimal(5,2) DEFAULT NULL,
                `PPH_DEFAULT` decimal(5,2) DEFAULT NULL,
                `KODE_PERK_HUTANG_POKOK` char(20) DEFAULT NULL,
                `KODE_PERK_HUTANG_BUNGA` char(20) DEFAULT NULL,
                `KODE_PERK_BIAYA_BUNGA` char(20) DEFAULT NULL,
                `KODE_PERK_PAJAK_BUNGA` char(20) DEFAULT NULL,
                `KODE_PERK_KAS` char(20) DEFAULT NULL,
                `KODE_PERK_PEND_ADM` char(20) DEFAULT NULL,
                `KODE_PERK_PEND_PENUTUPAN` char(20) DEFAULT NULL,
                `KODE_PERK_KEWAJIBAN_SEGERA` char(20) DEFAULT NULL,
                `KODE_PERK_INSENTIF` char(20) DEFAULT NULL,
                `KODE_PERK_BUNGA_KS` char(20) DEFAULT NULL,
                `SETORAN_MINIMUM_DEFAULT` decimal(18,2) DEFAULT NULL,
                `SALDO_MINIMUM_DEFAULT` decimal(18,2) DEFAULT NULL,
                `SALDO_MIN_BUNGA` decimal(18,2) DEFAULT NULL,
                `ADM_PER_BULAN` decimal(18,2) DEFAULT NULL,
                `TYPE_BUNGA` char(35) DEFAULT NULL,
                `KODE_KANTOR` char(4) DEFAULT NULL
            ) ENGINE=MyISAM DEFAULT CHARSET=latin1'
        );

        // Tabel produk pembiayaan juga belum ada di DB test minimal.
        $legacy->unprepared('DROP TABLE IF EXISTS `kre_produk`');
        $legacy->unprepared(
            'CREATE TABLE `kre_produk` (
                `kode_produk` char(5) NOT NULL,
                `DESKRIPSI_PRODUK` char(40) DEFAULT NULL,
                `TYPE_KREDIT_DEFAULT` char(3) DEFAULT NULL,
                `KODE_PERK_KREDIT` char(20) DEFAULT NULL,
                `KODE_PERK_PROVISI` char(20) DEFAULT NULL,
                `KODE_PERK_MATERAI` char(20) DEFAULT NULL,
                `KODE_PERK_NOTARIEL` char(20) DEFAULT NULL,
                `KODE_PERK_PREMI` char(20) DEFAULT NULL,
                `KODE_PERK_ADM_LAINNYA` char(20) DEFAULT NULL,
                `KODE_PERK_BUNGA` char(20) DEFAULT NULL,
                `KODE_PERK_DENDA` char(20) DEFAULT NULL,
                `KODE_PERK_BUNGA_YAD` char(20) DEFAULT NULL,
                `KODE_PERK_BIAYA_BUNGA` char(20) DEFAULT NULL,
                `KODE_PERK_TITIPAN_ANGSURAN` char(20) DEFAULT NULL,
                `KODE_PERK_PPAP` char(20) DEFAULT NULL,
                `KODE_PERK_KAS` char(20) DEFAULT NULL
            ) ENGINE=MyISAM DEFAULT CHARSET=latin1'
        );

        // --- COA minimal (beserta akun induk) ---
        $coa = [
            // kode, nama, induk, level, tipe
            ['1', 'AKTIVA', '0', 0, 'HARTA'],
            ['101', 'AKTIVA LANCAR', '1', 1, 'HARTA'],
            ['10101', 'KAS DAN BANK', '101', 2, 'HARTA'],
            ['1010101', 'KAS DITANGAN', '10101', 3, 'HARTA'],
            ['10105', 'PEMBIAYAAN', '101', 2, 'HARTA'],
            ['1010501', 'MUROBAHAH', '10105', 3, 'HARTA'],
            ['2', 'PASSIVA', '0', 0, 'KEWAJIBAN'],
            ['201', 'HUTANG LANCAR', '2', 1, 'KEWAJIBAN'],
            ['20101', 'SIMPANAN MUDHARABAH', '201', 2, 'KEWAJIBAN'],
            ['4', 'PENDAPATAN', '0', 0, 'PENDAPATAN'],
            ['401', 'PENDAPATAN OPERASIONAL', '4', 1, 'PENDAPATAN'],
            ['40101', 'PENDAPATAN MUROBAHAH', '401', 2, 'PENDAPATAN'],
            ['40104', 'PENDAPATAN ADM PEMBIAYAAN', '401', 2, 'PENDAPATAN'],
            ['40105', 'PENDAPATAN FEE MATERAI', '401', 2, 'PENDAPATAN'],
            ['40108', 'PENDAPATAN LAIN-LAIN', '401', 2, 'PENDAPATAN'],
        ];

        foreach ($coa as [$kode, $nama, $induk, $level, $tipe]) {
            $legacy->table('perkiraan')->insert([
                'kode_perk' => $kode,
                'nama_perk' => $nama,
                'kode_induk' => $induk,
                'level_perk' => $level,
                'type_perk' => $tipe,
                'saldo_awal' => 0,
                'saldo_debet' => 0,
                'saldo_kredit' => 0,
                'saldo_akhir' => 0,
                'is_bank' => 'F',
            ]);
        }

        // --- Produk tabungan 100 (MUDHARABAH) ---
        $legacy->table('tab_produk')->insert([
            'kode_produk' => '100',
            'deskripsi_produk' => 'MUDHARABAH',
            'suku_bunga_default' => 2.00,
            'pph_default' => 0,
            'kode_perk_hutang_pokok' => '20101',
            'setoran_minimum_default' => 10000,
            'saldo_minimum_default' => 10000,
            'type_bunga' => 'H',
            'kode_perk_kas' => '1010101',
        ]);

        // --- Integrasi kredit 001 (MUROBAHAH) ---
        $legacy->table('kre_integrasi')->insert([
            'kode_integrasi' => '001',
            'deskripsi_integrasi' => 'MUROBAHAH',
            'type_kredit_default' => '400',
            'kode_perk_kredit' => '1010501',
            'kode_perk_bunga' => '40101',
            'kode_perk_materai' => '40105',
            'kode_perk_adm_lainnya' => '40104',
            'kode_perk_denda' => '40108',
            'kode_perk_kas' => '1010101',
        ]);

        // --- Sequence global (mulai 1000) ---
        $legacy->table('my_id_generator')->insert(['next_id' => 1000]);

        // --- 1 nasabah + 1 rekening tabungan aktif (saldo 100.000) ---
        $legacy->table('nasabah')->insert([
            'nasabah_id' => '000001',
            'nama_nasabah' => 'NASABAH UJI',
            'alamat' => 'Jl. Uji No. 1',
            'jenis_kelamin' => 'L',
            'tgl_register' => '2026-01-01',
            'kode_kantor' => '06',
            'userid' => 1,
        ]);

        $legacy->table('tabung')->insert([
            'no_rekening' => '06-100-000001',
            'nasabah_id' => '000001',
            'kode_produk' => '100',
            'suku_bunga' => 2.00,
            'persen_pph' => 0,
            'tgl_register' => '2026-01-01',
            'saldo_akhir' => 100000,
            'minimum' => 10000,
            'setoran_minimum' => 10000,
            'status' => 1,
            'kode_kantor' => '06',
            'kode_bi_pemilik' => '874',
            'kode_group1' => '001',
            'kode_group2' => '001',
            'kode_group3' => '001',
            'adm_per_bln' => 0,
            'userid' => 1,
        ]);

        // --- 1 rekening kredit aktif (plafon 1.000.000) ---
        $legacy->table('kredit')->insert([
            'no_rekening' => '06-001-000001',
            'nasabah_id' => '000001',
            'jml_pinjaman' => 1000000,
            'kode_integrasi' => '001',
            'type_kredit' => '400',
            'satuan_waktu_angsuran' => 'H',
            'periode_angsuran' => 1,
            'jml_angsuran' => 10,
            'suku_bunga_per_tahun' => 12.00,
            'tgl_realisasi' => '2026-01-01',
            'tgl_jatuh_tempo' => '2026-11-01',
            'pokok_saldo_akhir' => 1000000,
            'status' => 1,
            'kode_kantor' => '06',
            'userid' => 1,
        ]);

        // --- Settings inti (btm_core_test) ---
        DB::table('btm_settings')->insert([
            ['name' => 'kas_perk_tunai', 'value' => '1010101'],
            ['name' => 'kode_kantor', 'value' => '06'],
            ['name' => 'produk_tabungan_default', 'value' => '100'],
            ['name' => 'kredit_kode_integrasi', 'value' => '001'],
            ['name' => 'nama_lembaga', 'value' => 'KOPERASI UJI'],
            ['name' => 'alamat_lembaga', 'value' => 'Jl. Uji No. 1'],
            ['name' => 'kota_lembaga', 'value' => 'Rengat'],
        ]);
    }
}
