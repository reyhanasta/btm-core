<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Collection;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\LegacyTestCase;

class RoleManagementTest extends LegacyTestCase
{
    /**
     * @param  array<string, mixed>  $attributes
     */
    private function user(string $role, array $attributes = []): User
    {
        $user = User::factory()->create([
            'email_verified_at' => now(),
            ...$attributes,
        ]);

        $user->assignRole(Role::findOrCreate($role, 'web'));

        return $user;
    }

    public function test_guest_dan_user_tanpa_permission_tidak_bisa_mengelola_role(): void
    {
        $this->get('/roles')->assertRedirect(route('login'));
        $this->post('/roles', ['name' => 'baru'])->assertRedirect(route('login'));

        $teller = $this->user('teller');
        $tellerRole = Role::findByName('teller', 'web');

        $this->actingAs($teller)->get('/roles')->assertForbidden();
        $this->actingAs($teller)->post('/roles', ['name' => 'baru'])->assertForbidden();
        $this->actingAs($teller)->put("/roles/{$tellerRole->id}", [
            'name' => 'teller',
            'permissions' => [],
        ])->assertForbidden();
        $this->actingAs($teller)->delete("/roles/{$tellerRole->id}")->assertForbidden();
    }

    public function test_admin_memiliki_permission_manajemen_pengguna_dan_role(): void
    {
        $admin = $this->user('admin');

        $this->assertTrue($admin->hasPermissionTo('users.manage'));
        $this->assertTrue($admin->hasPermissionTo('roles.manage'));
    }

    public function test_admin_bisa_melihat_daftar_role_dan_izin(): void
    {
        $admin = $this->user('admin');
        $this->user('teller');

        $this->actingAs($admin)->get('/roles')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('roles/index')
                ->has('items', 3)
                ->where('items.0.name', 'admin')
                ->where('items.0.is_protected', true)
                ->has('permissions', 10)
                ->where('permissions', fn (Collection $permissions) => $permissions
                    ->pluck('name')
                    ->contains('users.manage')
                    && $permissions->pluck('name')->contains('roles.manage')
                    && $permissions->pluck('name')->contains('verification.manage')
                    && $permissions->pluck('name')->contains('accounting.manage')));
    }

    public function test_label_izin_terbaca_manusia_dan_spp_bernama_akad(): void
    {
        foreach (['kas.transact', 'eod.manage', 'jurnal.manage', 'master.verify', 'transaksi.reverse', 'contoh.model'] as $permissionName) {
            Permission::findOrCreate($permissionName, 'web');
        }
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $admin = $this->user('admin');

        $this->actingAs($admin)->get('/roles')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('roles/index')
                ->where('permissions', function (Collection $permissions): bool {
                    $labels = $permissions->pluck('label', 'name');

                    return $labels->get('spp.manage') === 'Buat Akad'
                        && $labels->get('kas.transact') === 'Transaksi kas (terima dan bayar tunai)'
                        && $labels->get('eod.manage') === 'Jalankan proses akhir hari (EOD)'
                        && $labels->get('jurnal.manage') === 'Kelola jurnal'
                        && $labels->get('master.verify') === 'Verifikasi data master (maker-checker)'
                        && $labels->get('transaksi.reverse') === 'Batalkan transaksi yang sudah diposting (reverse)'
                        && $labels->get('contoh.model') === 'Contoh model';
                }));
    }

    public function test_admin_bisa_membuat_role_dengan_izin(): void
    {
        $admin = $this->user('admin');

        $response = $this->actingAs($admin)->post('/roles', [
            'name' => '  Pengurus  ',
            'permissions' => ['nasabah.manage', 'spp.manage'],
        ]);

        $role = Role::findByName('pengurus', 'web');

        $response->assertRedirect(route('roles.index'))
            ->assertToast('success', "Role {$role->name} berhasil dibuat.");

        $this->assertSame('web', $role->guard_name);
        $this->assertTrue($role->hasPermissionTo('nasabah.manage'));
        $this->assertTrue($role->hasPermissionTo('spp.manage'));
        $this->assertFalse($role->hasPermissionTo('tabungan.transact'));
    }

    public function test_validasi_role_menolak_nama_dan_izin_tidak_valid(): void
    {
        $admin = $this->user('admin');

        $this->actingAs($admin)->from('/roles/create')->post('/roles', [
            'name' => 'Bad Name!',
            'permissions' => ['tidak.ada'],
        ])->assertRedirect('/roles/create')
            ->assertSessionHasErrors(['name', 'permissions.0']);

        $this->actingAs($admin)->from('/roles/create')->post('/roles', [
            'name' => 'admin',
            'permissions' => [],
        ])->assertSessionHasErrors('name');
    }

    public function test_admin_bisa_mengubah_nama_dan_izin_role(): void
    {
        $admin = $this->user('admin');
        $role = Role::query()->create(['name' => 'pengurus', 'guard_name' => 'web']);
        $role->givePermissionTo('nasabah.manage');

        $this->actingAs($admin)->put("/roles/{$role->id}", [
            'name' => 'supervisor',
            'permissions' => ['tabungan.transact', 'kredit.transact'],
        ])->assertRedirect(route('roles.index'))
            ->assertToast('success', 'Role supervisor diperbarui.');

        $role->refresh();

        $this->assertSame('supervisor', $role->name);
        $this->assertFalse($role->hasPermissionTo('nasabah.manage'));
        $this->assertTrue($role->hasPermissionTo('tabungan.transact'));
        $this->assertTrue($role->hasPermissionTo('kredit.transact'));
    }

    public function test_admin_bisa_menghapus_role_tidak_terpakai_tetapi_tidak_role_terpakai(): void
    {
        $admin = $this->user('admin');
        $unused = Role::query()->create(['name' => 'pengurus', 'guard_name' => 'web']);

        $this->actingAs($admin)->delete("/roles/{$unused->id}")
            ->assertRedirect(route('roles.index'))
            ->assertToast('success', "Role {$unused->name} dihapus.");
        $this->assertDatabaseMissing('roles', ['id' => $unused->id]);

        $this->user('teller');
        $inUse = Role::findByName('teller', 'web');

        $this->actingAs($admin)->from('/roles')
            ->delete("/roles/{$inUse->id}")
            ->assertToast('error', 'Role masih dipakai oleh pengguna. Lepaskan role dari pengguna terlebih dahulu.');
        $this->assertDatabaseHas('roles', ['id' => $inUse->id]);
    }

    public function test_role_admin_dilindungi_dari_perubahan_dan_penghapusan(): void
    {
        $admin = $this->user('admin');
        $adminRole = Role::findByName('admin', 'web');

        $this->actingAs($admin)->get("/roles/{$adminRole->id}/edit")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('roles/edit')
                ->where('role.is_protected', true));

        $this->actingAs($admin)->from("/roles/{$adminRole->id}/edit")
            ->put("/roles/{$adminRole->id}", [
                'name' => 'superadmin',
                'permissions' => [],
            ])->assertSessionHasErrors('btm');

        $this->assertSame('admin', $adminRole->fresh()->name);
        $this->assertTrue($adminRole->fresh()->hasPermissionTo('roles.manage'));

        $this->actingAs($admin)->from('/roles')
            ->delete("/roles/{$adminRole->id}")
            ->assertToast('error', 'Peran admin dilindungi dan tidak dapat dihapus.');
        $this->assertDatabaseHas('roles', ['id' => $adminRole->id]);
    }

    public function test_role_tanpa_izin_hanya_bisa_membaca_data(): void
    {
        $admin = $this->user('admin');

        $this->actingAs($admin)->post('/roles', [
            'name' => 'pengurus',
            'permissions' => [],
        ])->assertRedirect(route('roles.index'));

        $pengurus = $this->user('pengurus');

        $this->actingAs($pengurus)->get('/nasabah')->assertOk();
        $this->actingAs($pengurus)->get('/nasabah/create')->assertForbidden();
        $this->actingAs($pengurus)->get('/spp/create')->assertForbidden();
        $this->actingAs($pengurus)->get('/users')->assertForbidden();
        $this->actingAs($pengurus)->get('/roles')->assertForbidden();
    }
}
