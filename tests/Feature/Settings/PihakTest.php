<?php

namespace Tests\Feature\Settings;

use App\Models\BtmSetting;
use App\Models\User;
use Spatie\Permission\Models\Role;
use Tests\LegacyTestCase;

class PihakTest extends LegacyTestCase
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

    public function test_admin_bisa_melihat_pengaturan_pihak(): void
    {
        BtmSetting::put('spp_pihak_pemberi_biaya', 'BTM WM RENGAT');
        BtmSetting::put('spp_pihak_dibuat_oleh', 'RUDI HARTONO');

        $this->actingAs($this->user('admin'))->get('/settings/pihak')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('settings/pihak')
                ->where('values.spp_pihak_pemberi_biaya', 'BTM WM RENGAT')
                ->where('values.spp_pihak_dibayarkan_oleh', '')
                ->where('values.spp_pihak_dibuat_oleh', 'RUDI HARTONO'));
    }

    public function test_admin_bisa_menyimpan_pengaturan_pihak(): void
    {
        $this->actingAs($this->user('admin'))
            ->patch('/settings/pihak', [
                'pemberi_biaya' => 'BTM WM RENGAT',
                'dibayarkan_oleh' => 'SITI AMINAH',
                'dibuat_oleh' => 'RUDI HARTONO',
            ])
            ->assertRedirect(route('pihak.edit'))
            ->assertToast('success', 'Pengaturan pihak SPP tersimpan.');

        $this->assertSame('BTM WM RENGAT', BtmSetting::get('spp_pihak_pemberi_biaya'));
        $this->assertSame('SITI AMINAH', BtmSetting::get('spp_pihak_dibayarkan_oleh'));
        $this->assertSame('RUDI HARTONO', BtmSetting::get('spp_pihak_dibuat_oleh'));
    }

    public function test_validasi_menolak_nama_pihak_terlalu_panjang(): void
    {
        $this->actingAs($this->user('admin'))
            ->patch('/settings/pihak', [
                'pemberi_biaya' => str_repeat('A', 101),
                'dibayarkan_oleh' => '',
                'dibuat_oleh' => '',
            ])
            ->assertSessionHasErrors('pemberi_biaya');

        $this->assertSame(null, BtmSetting::get('spp_pihak_pemberi_biaya'));
    }

    public function test_user_tanpa_permission_tidak_bisa_akses(): void
    {
        $this->actingAs($this->user('teller'))
            ->get('/settings/pihak')->assertForbidden();

        $this->actingAs($this->user('teller'))
            ->patch('/settings/pihak', [
                'pemberi_biaya' => 'BTM WM RENGAT',
                'dibayarkan_oleh' => '',
                'dibuat_oleh' => '',
            ])->assertForbidden();
    }

    public function test_form_spp_memakai_pengaturan_pihak_sebagai_nilai_awal(): void
    {
        BtmSetting::put('spp_pihak_pemberi_biaya', 'BTM WM RENGAT');
        BtmSetting::put('spp_pihak_dibayarkan_oleh', 'SITI AMINAH');
        BtmSetting::put('spp_pihak_dibuat_oleh', 'RUDI HARTONO');

        $this->actingAs($this->user('admin'))->get('/spp/create')
            ->assertInertia(fn ($page) => $page->component('spp/create')
                ->where('pihakDefaults.pemberiBiaya', 'BTM WM RENGAT')
                ->where('pihakDefaults.dibayarkanOleh', 'SITI AMINAH')
                ->where('pihakDefaults.dibuatOleh', 'RUDI HARTONO'));
    }
}
