<?php

namespace Tests\Feature;

use App\Legacy\IbsSettings;
use App\Models\User;
use App\Services\LoanService;
use App\Services\SavingsService;
use App\Services\VerificationService;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Role;
use Tests\LegacyTestCase;

class DashboardTest extends LegacyTestCase
{
    private function user(): User
    {
        $user = User::factory()->create([
            'legacy_user_id' => 20025,
            'email_verified_at' => now(),
        ]);
        $user->assignRole(Role::findOrCreate('teller', 'web'));

        return $user;
    }

    public function test_guests_are_redirected_to_the_login_page()
    {
        $this->get(route('dashboard'))->assertRedirect(route('login'));
    }

    public function test_authenticated_users_can_visit_the_dashboard()
    {
        $this->actingAs($this->user());

        $this->get(route('dashboard'))->assertOk();
    }

    public function test_rincian_transaksi_dihitung_per_tanggal(): void
    {
        $this->actingAs($this->user());

        $this->app->instance(IbsSettings::class, new IbsSettings([
            'TAB_TRANSAKSI_BACK_DATE' => 'YA',
            'SYS_AKTIF_TUTUP_TRANSAKSI' => 'TIDAK',
            'SYS_AKTIF_TUTUP_TRANSAKSI_BULANAN' => 'TIDAK',
        ]));
        $this->app->forgetInstance(SavingsService::class);

        $today = '2026-12-19';
        $savings = app(SavingsService::class);
        $savings->depositCash('06-100-000001', 150000, $today, 20025);
        $savings->withdrawCash('06-100-000001', 50000, $today, 20025);
        // Tanggal lain — tidak boleh ikut terhitung.
        $savings->depositCash('06-100-000001', 75000, '2026-12-18', 20025);

        $loans = app(LoanService::class);
        $draft = $loans->createDraft([
            'nasabah_id' => '000001',
            'jml_pinjaman' => 1000000,
            'jml_angsuran' => 100,
            'jml_mark_up' => 100000,
            'kode_integrasi' => '001',
        ], 20025);
        app(VerificationService::class)->verifyKredit($draft->no_rekening, 1);
        $loans->disburseDraft($draft->no_rekening, [
            'tgl' => $today,
            'jam' => '09:00:00',
        ], 20025);
        $loans->payInstallment('06-001-000001', 50000, 5000, 0, $today, 20025);

        $this->get('/dashboard?tanggal='.$today)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('dashboard')
                ->where('hariIni', $today)
                ->where('today', date('Y-m-d'))
                ->where('stats.rincian.setoran.count', 1)
                ->where('stats.rincian.setoran.total', fn ($total) => (float) $total === 150000.0)
                ->where('stats.rincian.penarikan.count', 1)
                ->where('stats.rincian.penarikan.total', fn ($total) => (float) $total === 50000.0)
                ->where('stats.rincian.pembiayaan_realisasi.count', 1)
                ->where('stats.rincian.pembiayaan_realisasi.total', fn ($total) => (float) $total === 1000000.0)
                ->where('stats.rincian.pembiayaan_angsuran.count', 1)
                ->where('stats.rincian.pembiayaan_angsuran.total', fn ($total) => (float) $total === 55000.0)
                ->where('stats.arus_neto_tabungan', fn ($neto) => (float) $neto === 100000.0)
                ->where('stats.pendapatan_hari_ini', fn ($pendapatan) => (float) $pendapatan === 5000.0));
    }

    public function test_param_tanggal_tidak_valid_ditolak(): void
    {
        $this->actingAs($this->user());

        $this->get('/dashboard?tanggal=bukan-tanggal')
            ->assertSessionHasErrors('tanggal');
    }
}
