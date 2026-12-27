<?php

namespace Tests\Feature;

use App\Exceptions\BtmException;
use App\Legacy\IbsSettings;
use App\Models\Activity;
use App\Models\User;
use App\Services\CustomerService;
use App\Services\LoanService;
use App\Services\SavingsService;
use App\Services\VerificationService;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Role;
use Tests\LegacyTestCase;

class VerificationTest extends LegacyTestCase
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

    private function savingsWithSettings(array $overrides = []): SavingsService
    {
        $overrides += [
            'TAB_TRANSAKSI_BACK_DATE' => 'YA',
            'SYS_AKTIF_TUTUP_TRANSAKSI' => 'TIDAK',
            'SYS_AKTIF_TUTUP_TRANSAKSI_BULANAN' => 'TIDAK',
        ];

        $this->app->instance(IbsSettings::class, new IbsSettings($overrides));
        $this->app->forgetInstance(SavingsService::class);
        $this->app->forgetInstance(CustomerService::class);

        return $this->app->make(SavingsService::class);
    }

    private function customerWithSettings(array $overrides): CustomerService
    {
        $this->app->instance(IbsSettings::class, new IbsSettings($overrides));
        $this->app->forgetInstance(CustomerService::class);

        return $this->app->make(CustomerService::class);
    }

    private function setPendingFixtures(): void
    {
        DB::connection('legacy')->table('nasabah')->where('nasabah_id', '000001')->update(['verifikasi' => '0', 'userid' => 20025]);
        DB::connection('legacy')->table('tabung')->where('no_rekening', '06-100-000001')->update(['verifikasi' => '0', 'userid' => 20025]);
        DB::connection('legacy')->table('kredit')->where('no_rekening', '06-001-000001')->update(['verifikasi' => '0', 'userid' => 20025]);
    }

    public function test_guest_dan_tanpa_permission_tidak_bisa_mengakses_verifikasi(): void
    {
        $this->get('/verifikasi')->assertRedirect(route('login'));
        $this->post('/verifikasi/nasabah/000001')->assertRedirect(route('login'));

        $teller = $this->user('teller', 20025);
        $this->actingAs($teller)->get('/verifikasi')->assertForbidden();
        $this->actingAs($teller)->post('/verifikasi/nasabah/000001')->assertForbidden();
        $this->actingAs($teller)->post('/verifikasi/tabungan/06-100-000001')->assertForbidden();
        $this->actingAs($teller)->post('/verifikasi/kredit/06-001-000001')->assertForbidden();
    }

    public function test_admin_melihat_dan_memverifikasi_data_menunggu(): void
    {
        $this->setPendingFixtures();
        $admin = $this->user('admin', 1);

        $this->actingAs($admin)->get('/verifikasi')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('verification/index')
                ->where('filters.q', '')
                ->has('nasabah.data', 1)
                ->where('nasabah.data.0.nasabah_id', '000001')
                ->has('tabungan.data', 1)
                ->where('tabungan.data.0.no_rekening', '06-100-000001')
                ->has('kredit.data', 1)
                ->where('kredit.data.0.no_rekening', '06-001-000001'));

        $this->actingAs($admin)->from('/verifikasi')
            ->post('/verifikasi/nasabah/000001')
            ->assertRedirect('/verifikasi')
            ->assertToast('success', 'Nasabah 000001 berhasil diverifikasi.');
        $this->assertSame('1', (string) DB::connection('legacy')->table('nasabah')->where('nasabah_id', '000001')->value('verifikasi'));

        $this->actingAs($admin)->from('/verifikasi')
            ->post('/verifikasi/tabungan/06-100-000001')
            ->assertRedirect('/verifikasi')
            ->assertToast('success', 'Rekening tabungan 06-100-000001 berhasil diverifikasi.');
        $this->assertSame('1', (string) DB::connection('legacy')->table('tabung')->where('no_rekening', '06-100-000001')->value('verifikasi'));

        $this->actingAs($admin)->from('/verifikasi')
            ->post('/verifikasi/kredit/06-001-000001')
            ->assertRedirect('/verifikasi')
            ->assertToast('success', 'Rekening pembiayaan 06-001-000001 berhasil diverifikasi.');
        $this->assertSame('1', (string) DB::connection('legacy')->table('kredit')->where('no_rekening', '06-001-000001')->value('verifikasi'));

        $this->assertTrue(Activity::query()->where('log_name', 'verification')->where('event', 'verification.nasabah')->exists());
        $this->assertTrue(Activity::query()->where('log_name', 'verification')->where('event', 'verification.tabungan')->exists());
        $this->assertTrue(Activity::query()->where('log_name', 'verification')->where('event', 'verification.kredit')->exists());

        $this->actingAs($admin)->get('/verifikasi')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('verification/index')
                ->has('nasabah.data', 0)
                ->has('tabungan.data', 0)
                ->has('kredit.data', 0));
    }

    public function test_verifikasi_ganda_ditolak_tanpa_mengubah_status(): void
    {
        $this->setPendingFixtures();
        $admin = $this->user('admin', 1);

        $this->actingAs($admin)->from('/verifikasi')
            ->post('/verifikasi/nasabah/000001')
            ->assertRedirect('/verifikasi');

        $this->actingAs($admin)->from('/verifikasi')
            ->post('/verifikasi/nasabah/000001')
            ->assertRedirect('/verifikasi')
            ->assertToast('error', 'Nasabah 000001 sudah diverifikasi.');

        $this->assertSame('1', (string) DB::connection('legacy')->table('nasabah')->where('nasabah_id', '000001')->value('verifikasi'));
        $this->assertSame(1, Activity::query()->where('log_name', 'verification')->where('event', 'verification.nasabah')->count());
    }

    public function test_data_terverifikasi_dan_legacy_null_tidak_masuk_daftar_menunggu(): void
    {
        $admin = $this->user('admin', 1);

        // Fixture TestSeeder: verifikasi NULL (data lama) — diperlakukan terverifikasi.
        $this->actingAs($admin)->get('/verifikasi')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('verification/index')
                ->has('nasabah.data', 0)
                ->has('tabungan.data', 0)
                ->has('kredit.data', 0));

        DB::connection('legacy')->table('nasabah')->insert([
            'nasabah_id' => '000002',
            'nama_nasabah' => 'PENDING LAIN',
            'verifikasi' => '0',
            'kode_kantor' => '06',
        ]);
        DB::connection('legacy')->table('nasabah')->insert([
            'nasabah_id' => '000003',
            'nama_nasabah' => 'SUDAH VERIFIKASI',
            'verifikasi' => '1',
            'kode_kantor' => '06',
        ]);

        $this->actingAs($admin)->get('/verifikasi?q=PENDING')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('verification/index')
                ->where('filters.q', 'PENDING')
                ->has('nasabah.data', 1)
                ->where('nasabah.data.0.nasabah_id', '000002'));
    }

    public function test_record_tidak_ditemukan_menghasilkan_error_toast(): void
    {
        $admin = $this->user('admin', 1);

        $this->actingAs($admin)->from('/verifikasi')
            ->post('/verifikasi/nasabah/999999')
            ->assertRedirect('/verifikasi')
            ->assertToast('error', 'Nasabah 999999 tidak ditemukan.');
    }

    public function test_nasabah_baru_mengikuti_setting_verifikasi_data_ibs(): void
    {
        $manual = $this->customerWithSettings(['CSS_VERIFIKASI_DATA' => 'MANUAL'])
            ->create(['nama_nasabah' => 'MENUNGGU VERIFIKASI'], 1);
        $this->assertSame('0', (string) $manual->verifikasi);

        $otomatis = $this->customerWithSettings(['CSS_VERIFIKASI_DATA' => 'OTOMATIS'])
            ->create(['nama_nasabah' => 'LANGSUNG AKTIF'], 1);
        $this->assertSame('1', (string) $otomatis->verifikasi);
    }

    public function test_nasabah_belum_verifikasi_diblokir_dari_buka_rekening_dan_realisasi(): void
    {
        DB::connection('legacy')->table('nasabah')->where('nasabah_id', '000001')->update(['verifikasi' => '0', 'userid' => 20025]);

        try {
            $this->savingsWithSettings()->open('000001', 0, self::TGL, 20025, '100');
            $this->fail('Seharusnya ditolak karena nasabah belum diverifikasi.');
        } catch (BtmException $e) {
            $this->assertStringContainsString('belum diverifikasi', $e->getMessage());
        }

        try {
            app(LoanService::class)->createDraft([
                'nasabah_id' => '000001',
                'jml_pinjaman' => 500000,
                'jml_angsuran' => 100,
                'jml_mark_up' => 50000,
                'kode_integrasi' => '001',
            ], 20025);
            $this->fail('Seharusnya ditolak karena nasabah belum diverifikasi.');
        } catch (BtmException $e) {
            $this->assertStringContainsString('belum diverifikasi', $e->getMessage());
        }

        // Form pencarian nasabah untuk buka rekening tidak menawarkan nasabah pending.
        $context = $this->savingsWithSettings()->creationContext('NASABAH UJI');
        $this->assertCount(0, $context['results']);

        $this->actingAs($this->user('admin', 1));
        app(VerificationService::class)->verifyNasabah('000001', 1);

        $rek = $this->savingsWithSettings()->open('000001', 0, self::TGL, 20025, '100');
        $this->assertSame('06-100-000002', $rek->no_rekening);

        $draft = app(LoanService::class)->createDraft([
            'nasabah_id' => '000001',
            'jml_pinjaman' => 500000,
            'jml_angsuran' => 100,
            'jml_mark_up' => 50000,
            'kode_integrasi' => '001',
        ], 20025);
        $this->assertSame('06-001-000002', $draft->no_rekening);
        $this->assertSame('0', (string) $draft->verifikasi);

        app(VerificationService::class)->verifyKredit($draft->no_rekening, 1);
        $kredit = app(LoanService::class)->disburseDraft($draft->no_rekening, ['tgl' => self::TGL], 20025);
        $this->assertSame('06-001-000002', $kredit->no_rekening);
        $this->assertSame('1', (string) $kredit->verifikasi);
        $this->assertSame(1, (int) $kredit->status);
    }

    public function test_verifier_cannot_verify_record_created_by_same_user(): void
    {
        $this->setPendingFixtures();
        DB::connection('legacy')->table('nasabah')->where('nasabah_id', '000001')->update(['userid' => 1]);
        DB::connection('legacy')->table('tabung')->where('no_rekening', '06-100-000001')->update(['userid' => 1]);
        DB::connection('legacy')->table('kredit')->where('no_rekening', '06-001-000001')->update(['userid' => 1]);

        $maker = $this->user('admin', 1);

        $this->actingAs($maker)->from('/verifikasi')
            ->post('/verifikasi/nasabah/000001')
            ->assertRedirect('/verifikasi')
            ->assertToast('error', 'Nasabah 000001 tidak dapat diverifikasi oleh akun pembuatnya (maker-checker).');
        $this->assertSame('0', (string) DB::connection('legacy')->table('nasabah')->where('nasabah_id', '000001')->value('verifikasi'));

        $this->actingAs($maker)->from('/verifikasi')
            ->post('/verifikasi/tabungan/06-100-000001')
            ->assertRedirect('/verifikasi')
            ->assertToast('error', 'Rekening tabungan 06-100-000001 tidak dapat diverifikasi oleh akun pembuatnya (maker-checker).');
        $this->assertSame('0', (string) DB::connection('legacy')->table('tabung')->where('no_rekening', '06-100-000001')->value('verifikasi'));

        $this->actingAs($maker)->from('/verifikasi')
            ->post('/verifikasi/kredit/06-001-000001')
            ->assertRedirect('/verifikasi')
            ->assertToast('error', 'Rekening pembiayaan 06-001-000001 tidak dapat diverifikasi oleh akun pembuatnya (maker-checker).');
        $this->assertSame('0', (string) DB::connection('legacy')->table('kredit')->where('no_rekening', '06-001-000001')->value('verifikasi'));

        $this->assertSame(0, Activity::query()->where('log_name', 'verification')->count());

        $checker = $this->user('admin', 2);
        $this->actingAs($checker)->from('/verifikasi')
            ->post('/verifikasi/nasabah/000001')
            ->assertRedirect('/verifikasi')
            ->assertToast('success', 'Nasabah 000001 berhasil diverifikasi.');
        $this->assertSame('1', (string) DB::connection('legacy')->table('nasabah')->where('nasabah_id', '000001')->value('verifikasi'));
    }

    public function test_pending_savings_account_rejects_initial_deposit_and_stores_maker_userid(): void
    {
        $savings = $this->savingsWithSettings(['TAB_VERIFIKASI_REKENING' => 'MANUAL']);

        try {
            $savings->open('000001', 20000, self::TGL, 20025, '100');
            $this->fail('Seharusnya ditolak karena rekening baru belum diverifikasi.');
        } catch (BtmException $e) {
            $this->assertStringContainsString('belum diverifikasi', $e->getMessage());
        }

        $this->assertSame(1, DB::connection('legacy')->table('tabung')->count());
        $this->assertSame(0, DB::connection('legacy')->table('tabtrans')->count());

        $rek = $savings->open('000001', 0, self::TGL, 20025, '100');
        $this->assertSame('0', (string) $rek->verifikasi);
        $this->assertSame(20025, (int) $rek->userid);
        $this->assertSame('06-100-000002', $rek->no_rekening);
        $this->assertSame(0, DB::connection('legacy')->table('tabtrans')->count());
    }

    public function test_tabungan_dan_kredit_belum_verifikasi_diblokir_dari_transaksi(): void
    {
        $this->setPendingFixtures();
        $this->actingAs($this->user('admin', 1));
        $verification = app(VerificationService::class);

        // Tabungan 06-100-000001 pending → setoran ditolak; setelah verifikasi berhasil.
        try {
            $this->savingsWithSettings()->depositCash('06-100-000001', 10000, self::TGL, 20025);
            $this->fail('Seharusnya ditolak karena rekening belum diverifikasi.');
        } catch (BtmException $e) {
            $this->assertStringContainsString('belum diverifikasi', $e->getMessage());
        }

        $verification->verifyTabungan('06-100-000001', 1);
        $trx = $this->savingsWithSettings()->depositCash('06-100-000001', 10000, self::TGL, 20025);
        $this->assertNotNull($trx);

        // Kredit 06-001-000001 pending → angsuran ditolak; setelah verifikasi berhasil.
        try {
            app(LoanService::class)->payInstallment('06-001-000001', 100000, 0, 0, self::TGL, 20025);
            $this->fail('Seharusnya ditolak karena kredit belum diverifikasi.');
        } catch (BtmException $e) {
            $this->assertStringContainsString('belum diverifikasi', $e->getMessage());
        }

        $verification->verifyKredit('06-001-000001', 1);
        $angsuran = app(LoanService::class)->payInstallment('06-001-000001', 100000, 0, 0, self::TGL, 20025);
        $this->assertSame(1, (int) $angsuran->angsuran_ke);
    }
}
