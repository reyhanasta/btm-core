<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Role;
use Tests\LegacyTestCase;

class TabunganTransactionsTest extends LegacyTestCase
{
    private function user(string $role, int $legacyId = 1): User
    {
        $user = User::factory()->create([
            'legacy_user_id' => $legacyId,
            'email_verified_at' => now(),
        ]);

        $user->assignRole(Role::findOrCreate($role, 'web'));

        return $user;
    }

    private function seedExtraFixtures(): void
    {
        $legacy = DB::connection('legacy');

        $legacy->table('nasabah')->insert([
            'nasabah_id' => '000002',
            'nama_nasabah' => 'BUDI SANTOSO',
            'alamat' => 'Jl. Uji No. 2',
            'jenis_kelamin' => 'L',
            'tgl_register' => '2026-01-02',
            'kode_kantor' => '06',
            'userid' => 1,
        ]);

        $legacy->table('tabung')->insert([
            'no_rekening' => '06-100-000002',
            'nasabah_id' => '000002',
            'kode_produk' => '100',
            'suku_bunga' => 2.00,
            'persen_pph' => 0,
            'tgl_register' => '2026-01-02',
            'saldo_akhir' => 50000,
            'minimum' => 10000,
            'setoran_minimum' => 10000,
            'status' => 1,
            'kode_kantor' => '06',
            'userid' => 1,
        ]);
    }

    /**
     * 5 baris transaksi uji lintas dua rekening.
     */
    private function seedTransactions(): void
    {
        $legacy = DB::connection('legacy');

        $rows = [
            [9001, '2026-02-01', '100', 100, 50000, '06-100-000001', 'K-9001', 'SETORAN AWAL UJI'],
            [9002, '2026-02-10', '200', 200, 20000, '06-100-000002', 'K-9002', 'TARIKAN UJI'],
            [9003, '2026-03-05', '100', 100, 5000, '06-100-000001', 'K-9003', 'SETORAN UJI'],
            [9004, date('Y-m-01'), '100', 100, 7000, '06-100-000002', 'K-9004', 'SETORAN BULAN INI'],
            [9005, '2026-01-15', '100', 100, 3000, '06-100-000001', 'K-9005', 'LAMA UJI'],
        ];

        foreach ($rows as [$id, $tgl, $kode, $myKode, $pokok, $rekening, $kuitansi, $keterangan]) {
            $legacy->table('tabtrans')->insert([
                'tabtrans_id' => $id,
                'tgl_trans' => $tgl,
                'no_rekening' => $rekening,
                'kode_trans' => $kode,
                'my_kode_trans' => $myKode,
                'pokok' => $pokok,
                'adm' => 0,
                'kuitansi' => $kuitansi,
                'userid' => 1,
                'keterangan' => $keterangan,
                'verifikasi' => '1',
                'tob' => 'T',
                'posted_to_gl' => 1,
                'kode_kantor' => '06',
                'jam' => '10:00:00',
            ]);
        }
    }

    private function seedAll(): void
    {
        $this->seedExtraFixtures();
        $this->seedTransactions();
    }

    public function test_daftar_urut_terbaru_dalam_periode(): void
    {
        $this->seedAll();

        $this->actingAs($this->user('teller'))
            ->get('/tabungan/transactions?dari=2026-02-01&sampai=2026-03-31')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('tabungan/transactions')
                ->where('items.total', 3)
                ->where('items.data.0.tabtrans_id', 9003)
                ->where('items.data.1.tabtrans_id', 9002)
                ->where('items.data.2.tabtrans_id', 9001)
                ->where('items.data.0.nama_nasabah', 'NASABAH UJI')
                ->where('filters.dari', '2026-02-01')
                ->where('filters.sampai', '2026-03-31'));
    }

    public function test_transaksi_di_luar_periode_tidak_tampil(): void
    {
        $this->seedAll();

        $this->actingAs($this->user('teller'))
            ->get('/tabungan/transactions?dari=2026-02-01&sampai=2026-02-28')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('tabungan/transactions')
                ->where('items.total', 2));
    }

    public function test_default_periode_bulan_berjalan(): void
    {
        $this->seedAll();

        $this->actingAs($this->user('teller'))
            ->get('/tabungan/transactions')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('tabungan/transactions')
                ->where('items.total', 1)
                ->where('items.data.0.tabtrans_id', 9004)
                ->where('filters.dari', date('Y-m-01'))
                ->where('filters.sampai', date('Y-m-d')));
    }

    public function test_cari_berdasarkan_no_rekening(): void
    {
        $this->seedAll();

        $this->actingAs($this->user('teller'))
            ->get('/tabungan/transactions?q=000002&dari=2026-01-01&sampai=2099-12-31')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('tabungan/transactions')
                ->where('items.total', 2)
                ->where('items.data.0.no_rekening', '06-100-000002')
                ->where('items.data.1.no_rekening', '06-100-000002'));
    }

    public function test_cari_berdasarkan_kuitansi(): void
    {
        $this->seedAll();

        $this->actingAs($this->user('teller'))
            ->get('/tabungan/transactions?q=K-9003&dari=2026-01-01&sampai=2099-12-31')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('tabungan/transactions')
                ->where('items.total', 1)
                ->where('items.data.0.kuitansi', 'K-9003'));
    }

    public function test_total_debit_kredit_net(): void
    {
        $this->seedAll();

        $this->actingAs($this->user('teller'))
            ->get('/tabungan/transactions?dari=2026-02-01&sampai=2026-02-28')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('tabungan/transactions')
                ->where('total_debit', fn ($value) => (float) $value === 20000.0)
                ->where('total_kredit', fn ($value) => (float) $value === 50000.0)
                ->where('total_net', fn ($value) => (float) $value === 30000.0));
    }

    public function test_periode_terbalik_ditolak(): void
    {
        $this->seedAll();

        $this->actingAs($this->user('teller'))
            ->from('/tabungan/transactions')
            ->get('/tabungan/transactions?dari=2026-03-01&sampai=2026-02-01')
            ->assertRedirect('/tabungan/transactions')
            ->assertSessionHasErrors('btm');
    }
}
