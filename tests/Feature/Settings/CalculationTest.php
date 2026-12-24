<?php

namespace Tests\Feature\Settings;

use App\Models\BtmSetting;
use App\Models\User;
use Spatie\Permission\Models\Role;
use Tests\LegacyTestCase;

class CalculationTest extends LegacyTestCase
{
    private static int $legacyId = 0;

    private function user(?string $role = null): User
    {
        $user = User::factory()->create([
            'legacy_user_id' => ++self::$legacyId,
            'email_verified_at' => now(),
        ]);

        if ($role !== null) {
            $user->assignRole(Role::findOrCreate($role, 'web'));
        }

        return $user;
    }

    public function test_admin_bisa_melihat_pengaturan_perhitungan(): void
    {
        BtmSetting::put('spp_biaya_adm', '500000');
        BtmSetting::put('spp_no_akad', '100');

        $this->actingAs($this->user('admin'))->get('/settings/calculation')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('settings/calculation')
                ->where('values.spp_biaya_adm', '500000')
                ->where('values.spp_biaya_provisi_percent', '0')
                ->where('values.spp_no_akad', '100'));
    }

    public function test_admin_bisa_menyimpan_pengaturan_perhitungan(): void
    {
        $response = $this->actingAs($this->user('admin'))
            ->patch('/settings/calculation', [
                'biaya_adm' => '500000',
                'biaya_provisi_percent' => '1.5',
                'biaya_materai' => '10000',
                'fee_materai' => '25000',
                'no_akad' => '100',
            ]);

        $response->assertRedirect(route('calculation.edit'))
            ->assertToast('success', 'Pengaturan perhitungan tersimpan.');

        $this->assertSame('500000', BtmSetting::get('spp_biaya_adm'));
        $this->assertSame('1.5', BtmSetting::get('spp_biaya_provisi_percent'));
        $this->assertSame('10000', BtmSetting::get('spp_biaya_materai'));
        $this->assertSame('25000', BtmSetting::get('spp_fee_materai'));
        $this->assertSame('100', BtmSetting::get('spp_no_akad'));
    }

    public function test_validasi_menolak_biaya_negatif(): void
    {
        $this->actingAs($this->user('admin'))
            ->patch('/settings/calculation', [
                'biaya_adm' => '-5',
                'biaya_provisi_percent' => '0',
                'biaya_materai' => '0',
                'fee_materai' => '0',
                'no_akad' => '100',
            ])
            ->assertSessionHasErrors('biaya_adm');

        $this->assertSame(null, BtmSetting::get('spp_biaya_adm'));
    }

    public function test_validasi_menolak_no_akad_negatif(): void
    {
        $this->actingAs($this->user('admin'))
            ->patch('/settings/calculation', [
                'biaya_adm' => '0',
                'biaya_provisi_percent' => '0',
                'biaya_materai' => '0',
                'fee_materai' => '0',
                'no_akad' => '-5',
            ])
            ->assertSessionHasErrors('no_akad');

        $this->assertSame(null, BtmSetting::get('spp_no_akad'));
    }

    public function test_user_tanpa_permission_tidak_bisa_akses(): void
    {
        $this->actingAs($this->user('teller'))
            ->get('/settings/calculation')->assertForbidden();

        $this->actingAs($this->user('teller'))
            ->patch('/settings/calculation', [
                'biaya_adm' => '0',
                'biaya_provisi_percent' => '0',
                'biaya_materai' => '0',
                'fee_materai' => '0',
                'no_akad' => '100',
            ])->assertForbidden();
    }

    public function test_form_spp_memakai_pengaturan_sebagai_nilai_awal(): void
    {
        BtmSetting::put('spp_biaya_adm', '500000');
        BtmSetting::put('spp_biaya_provisi_percent', '1.5');
        BtmSetting::put('spp_biaya_materai', '10000');
        BtmSetting::put('spp_fee_materai', '25000');

        $this->actingAs($this->user('admin'))->get('/spp/create')
            ->assertInertia(fn ($page) => $page->component('spp/create')
                ->where('feeDefaults.biayaAdm', 500000)
                ->where('feeDefaults.biayaProvisiPercent', 1.5)
                ->where('feeDefaults.biayaMaterai', 10000)
                ->where('feeDefaults.feeMaterai', 25000));
    }
}
