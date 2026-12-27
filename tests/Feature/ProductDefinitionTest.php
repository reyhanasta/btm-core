<?php

namespace Tests\Feature;

use App\Legacy\IbsSettings;
use App\Models\User;
use App\Services\SavingsService;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Role;
use Tests\LegacyTestCase;

class ProductDefinitionTest extends LegacyTestCase
{
    private const TGL = '2026-12-19';

    private function user(string $role, int $legacyId = 1): User
    {
        $user = User::factory()->create([
            'legacy_user_id' => $legacyId,
            'email_verified_at' => now(),
        ]);

        $user->assignRole(Role::findOrCreate($role, 'web'));

        return $user;
    }

    private function savingsWithSettings(): SavingsService
    {
        $this->app->instance(IbsSettings::class, new IbsSettings([
            'TAB_TRANSAKSI_BACK_DATE' => 'YA',
            'SYS_AKTIF_TUTUP_TRANSAKSI' => 'TIDAK',
            'SYS_AKTIF_TUTUP_TRANSAKSI_BULANAN' => 'TIDAK',
            'TAB_VERIFIKASI_REKENING' => 'OTOMATIS',
        ]));
        $this->app->forgetInstance(SavingsService::class);

        return $this->app->make(SavingsService::class);
    }

    public function test_guest_dan_non_admin_tidak_bisa_mengelola_produk(): void
    {
        $this->get('/master/produk')->assertRedirect(route('login'));

        $teller = $this->user('teller', 20025);
        $this->actingAs($teller)->get('/master/produk')->assertForbidden();
        $this->actingAs($teller)->post('/master/produk/tab-integrasi', [
            'kode_integrasi' => '200',
            'deskripsi_integrasi' => 'BARU',
        ])->assertForbidden();

        $akuntansi = $this->user('akuntansi', -3070);
        $this->actingAs($akuntansi)->get('/master/produk')->assertForbidden();
    }

    public function test_admin_melihat_definisi_produk_fixture(): void
    {
        $admin = $this->user('admin', 1);

        $this->actingAs($admin)->get('/master/produk')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('master/products')
                ->has('types', 4)
                ->where('listings.tab-produk.0.kode_produk', '100')
                ->where('listings.kre-integrasi.0.kode_integrasi', '001')
                ->has('coa'));
    }

    public function test_admin_membuat_integrasi_tabungan_dengan_pemetaan_coa_dan_dipakai_buka_rekening(): void
    {
        $admin = $this->user('admin', 1);

        $this->actingAs($admin)->post('/master/produk/tab-integrasi', [
            'kode_integrasi' => '200',
            'deskripsi_integrasi' => 'WADIAH BARU',
            'suku_bunga_default' => 1.5,
            'kode_perk_hutang_pokok' => '20101',
            'kode_perk_kas' => '1010101',
            'kode_perk_pend_adm' => '40108',
        ])->assertRedirect(route('master.products'))
            ->assertToast('success', 'Integrasi Tabungan (COA) 200 berhasil dibuat.');

        $row = DB::connection('legacy')->table('tab_integrasi')->where('kode_integrasi', '200')->first();
        $this->assertNotNull($row);
        $this->assertSame('WADIAH BARU', $row->deskripsi_integrasi);
        $this->assertSame('20101', trim((string) $row->kode_perk_hutang_pokok));
        $this->assertEquals(1.5, (float) $row->suku_bunga_default);

        // Pemetaan baru langsung dipakai saat buka rekening.
        $rek = $this->savingsWithSettings()->open('000001', 20000, self::TGL, 20025, '100', '09:30:00', '200');
        $this->assertSame('200', trim((string) $rek->kode_integrasi));
        $this->assertEquals(20000, (float) $rek->saldo_akhir);
    }

    public function test_kode_coa_tidak_terdaftar_ditolak(): void
    {
        $admin = $this->user('admin', 1);

        $this->actingAs($admin)->from('/master/produk/tab-integrasi/create')
            ->post('/master/produk/tab-integrasi', [
                'kode_integrasi' => '201',
                'deskripsi_integrasi' => 'COA SALAH',
                'kode_perk_hutang_pokok' => '9999999',
            ])
            ->assertRedirect('/master/produk/tab-integrasi/create')
            ->assertSessionHasErrors('btm');

        $this->assertDatabaseMissing('tab_integrasi', ['kode_integrasi' => '201'], 'legacy');
    }

    public function test_kode_duplikat_ditolak(): void
    {
        $admin = $this->user('admin', 1);

        $this->actingAs($admin)->from('/master/produk/tab-produk/create')
            ->post('/master/produk/tab-produk', [
                'kode_produk' => '100',
                'deskripsi_produk' => 'DUPLIKAT',
            ])
            ->assertRedirect('/master/produk/tab-produk/create')
            ->assertSessionHasErrors('btm');
    }

    public function test_admin_mengubah_produk_tabungan_dan_pembiayaan(): void
    {
        $admin = $this->user('admin', 1);

        $this->actingAs($admin)->from('/master/produk/tab-produk/100/edit')
            ->put('/master/produk/tab-produk/100', [
                'deskripsi_produk' => 'MUDHARABAH REVISI',
                'suku_bunga_default' => 2.75,
                'kode_perk_hutang_pokok' => '20101',
                'kode_perk_kas' => '1010101',
            ])
            ->assertRedirect(route('master.products'))
            ->assertToast('success', 'Produk Tabungan 100 berhasil diperbarui.');

        $produk = DB::connection('legacy')->table('tab_produk')->where('kode_produk', '100')->first();
        $this->assertSame('MUDHARABAH REVISI', $produk->deskripsi_produk);
        $this->assertEquals(2.75, (float) $produk->suku_bunga_default);

        $this->actingAs($admin)->post('/master/produk/kre-produk', [
            'kode_produk' => '002',
            'deskripsi_produk' => 'MUSYARAKAH',
            'type_kredit_default' => '401',
            'kode_perk_kredit' => '1010501',
            'kode_perk_bunga' => '40101',
            'kode_perk_kas' => '1010101',
        ])->assertRedirect(route('master.products'));

        $kreProduk = DB::connection('legacy')->table('kre_produk')->where('kode_produk', '002')->first();
        $this->assertNotNull($kreProduk);
        $this->assertSame('MUSYARAKAH', $kreProduk->deskripsi_produk);
        $this->assertSame('1010501', trim((string) $kreProduk->kode_perk_kredit));
    }

    public function test_form_edit_tidak_ditemukan_menghasilkan_404(): void
    {
        $admin = $this->user('admin', 1);

        $this->actingAs($admin)->get('/master/produk/tab-produk/999/edit')->assertNotFound();
        $this->actingAs($admin)->get('/master/produk/jenis-aneh')->assertNotFound();
    }

    public function test_product_key_must_be_route_safe(): void
    {
        $admin = $this->user('admin', 1);

        foreach (['A/B', 'A B', 'A.B'] as $key) {
            $this->actingAs($admin)->from('/master/produk/tab-produk/create')
                ->post('/master/produk/tab-produk', [
                    'kode_produk' => $key,
                    'deskripsi_produk' => 'KODE TIDAK AMAN',
                ])
                ->assertRedirect('/master/produk/tab-produk/create')
                ->assertSessionHasErrors(['kode_produk' => 'Kode Produk hanya boleh berisi huruf dan angka.']);
        }

        $this->assertFalse(DB::connection('legacy')->table('tab_produk')->whereIn('kode_produk', ['A/B', 'A B', 'A.B'])->exists());
    }

    public function test_validasi_deskripsi_wajib_dan_angka_tidak_negatif(): void
    {
        $admin = $this->user('admin', 1);

        $this->actingAs($admin)->from('/master/produk/tab-produk/create')
            ->post('/master/produk/tab-produk', [
                'kode_produk' => '300',
                'deskripsi_produk' => '',
                'suku_bunga_default' => -1,
            ])
            ->assertRedirect('/master/produk/tab-produk/create')
            ->assertSessionHasErrors(['deskripsi_produk', 'suku_bunga_default']);
    }
}
