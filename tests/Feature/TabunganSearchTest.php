<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Role;
use Tests\LegacyTestCase;

class TabunganSearchTest extends LegacyTestCase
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

        $legacy->table('tabung')->insert([
            'no_rekening' => '06-100-000003',
            'nasabah_id' => '000001',
            'kode_produk' => '100',
            'suku_bunga' => 2.00,
            'persen_pph' => 0,
            'tgl_register' => '2026-01-03',
            'saldo_akhir' => 0,
            'minimum' => 10000,
            'setoran_minimum' => 10000,
            'status' => 2,
            'kode_kantor' => '06',
            'userid' => 1,
        ]);
    }

    public function test_cari_berdasarkan_nama_nasabah(): void
    {
        $this->seedExtraFixtures();

        $this->actingAs($this->user('teller'))
            ->get('/tabungan?q=BUDI')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('tabungan/index')
                ->where('items.total', 1)
                ->where('items.data.0.no_rekening', '06-100-000002')
                ->where('items.data.0.nasabah.nama_nasabah', 'BUDI SANTOSO'));
    }

    public function test_cari_berdasarkan_no_rekening(): void
    {
        $this->seedExtraFixtures();

        $this->actingAs($this->user('teller'))
            ->get('/tabungan?q=000001')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('tabungan/index')
                ->where('items.total', 1)
                ->where('items.data.0.no_rekening', '06-100-000001'));
    }

    public function test_filter_status_tutup(): void
    {
        $this->seedExtraFixtures();

        $this->actingAs($this->user('teller'))
            ->get('/tabungan?status=2')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('tabungan/index')
                ->where('items.total', 1)
                ->where('items.data.0.no_rekening', '06-100-000003'));
    }

    public function test_tanpa_filter_menampilkan_semua_urut_terbaru(): void
    {
        $this->seedExtraFixtures();

        $this->actingAs($this->user('teller'))
            ->get('/tabungan')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('tabungan/index')
                ->where('items.total', 3)
                ->where('items.data.0.no_rekening', '06-100-000003')
                ->where('items.data.1.no_rekening', '06-100-000002')
                ->where('items.data.2.no_rekening', '06-100-000001'));
    }
}
