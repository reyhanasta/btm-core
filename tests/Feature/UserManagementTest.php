<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\LegacyTestCase;

class UserManagementTest extends LegacyTestCase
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

    public function test_guest_diarahkan_ke_login(): void
    {
        $this->get('/users')->assertRedirect(route('login'));
        $this->get('/roles')->assertRedirect(route('login'));
    }

    public function test_user_tanpa_permission_tidak_bisa_mengelola_pengguna_dan_role(): void
    {
        $teller = $this->user('teller');

        $this->actingAs($teller)->get('/users')->assertForbidden();
        $this->actingAs($teller)->post('/users', [
            'name' => 'Baru',
            'email' => 'baru@btm.test',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
            'roles' => ['teller'],
        ])->assertForbidden();

        $this->actingAs($teller)->get('/roles')->assertForbidden();
        $this->actingAs($teller)->post('/roles', ['name' => 'pengurus'])->assertForbidden();

        $tellerRole = Role::findByName('teller', 'web');
        $this->actingAs($teller)->put("/roles/{$tellerRole->id}", [
            'name' => 'teller',
            'permissions' => [],
        ])->assertForbidden();
        $this->actingAs($teller)->delete("/roles/{$tellerRole->id}")->assertForbidden();
    }

    public function test_admin_bisa_melihat_daftar_dan_memfilter_pengguna(): void
    {
        $admin = $this->user('admin');
        $teller = $this->user('teller', ['name' => 'Teller Satu']);
        $this->user('akuntansi', ['name' => 'Akuntansi Satu']);

        $this->actingAs($admin)->get('/users')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('users/index')
                ->has('items.data', 3)
                ->where('filters.q', '')
                ->where('filters.role', '')
                ->where('roles', fn (Collection $roles) => $roles->contains('admin')
                    && $roles->contains('teller')
                    && $roles->contains('akuntansi')));

        $this->actingAs($admin)->get('/users?role=teller')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('users/index')
                ->has('items.data', 1)
                ->where('items.data.0.id', $teller->id)
                ->where('filters.role', 'teller'));

        $this->actingAs($admin)->get('/users?q=Teller')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('users/index')
                ->has('items.data', 1)
                ->where('items.data.0.id', $teller->id));
    }

    public function test_admin_bisa_membuat_pengguna_baru(): void
    {
        $admin = $this->user('admin');

        $response = $this->actingAs($admin)->post('/users', [
            'name' => 'Operator Baru',
            'email' => 'Operator.Baru@BTM.test',
            'legacy_user_id' => 20025,
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
            'roles' => ['teller'],
            'is_active' => true,
        ]);

        $created = User::query()->where('email', 'operator.baru@btm.test')->firstOrFail();

        $response->assertRedirect(route('users.edit', $created))
            ->assertToast('success', "Pengguna {$created->name} berhasil dibuat.");

        $this->assertSame('Operator Baru', $created->name);
        $this->assertSame(20025, $created->legacy_user_id);
        $this->assertTrue($created->is_active);
        $this->assertNotNull($created->email_verified_at);
        $this->assertTrue($created->hasRole('teller'));
        $this->assertTrue(Hash::check('rahasia123', $created->password));
    }

    public function test_validasi_pembuatan_pengguna_menolak_input_tidak_valid(): void
    {
        $admin = $this->user('admin');

        $this->actingAs($admin)->from('/users/create')->post('/users', [
            'name' => 'Pengguna Salah',
            'email' => 'salah@btm.test',
            'password' => 'pendek',
            'password_confirmation' => 'beda',
            'roles' => ['role-tidak-ada'],
        ])->assertRedirect('/users/create')
            ->assertSessionHasErrors(['password', 'roles.0']);

        $this->assertSame(0, User::query()->where('email', 'salah@btm.test')->count());
    }

    public function test_admin_bisa_mengubah_pengguna_dan_kata_sandi_opsional(): void
    {
        $admin = $this->user('admin');
        $target = $this->user('teller', [
            'name' => 'Target Lama',
            'email' => 'target@btm.test',
            'password' => Hash::make('password-lama'),
        ]);
        $originalHash = $target->password;

        $this->actingAs($admin)->get("/users/{$target->id}/edit")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('users/edit')
                ->where('managedUser.id', $target->id)
                ->where('managedUser.roles', ['teller'])
                ->where('managedUser.is_active', true));

        $this->actingAs($admin)->put("/users/{$target->id}", [
            'name' => 'Target Baru',
            'email' => 'target.baru@btm.test',
            'legacy_user_id' => 777,
            'password' => '',
            'password_confirmation' => '',
            'roles' => ['akuntansi'],
            'is_active' => true,
        ])->assertRedirect(route('users.edit', $target))
            ->assertToast('success', 'Data pengguna diperbarui.');

        $target->refresh();

        $this->assertSame('Target Baru', $target->name);
        $this->assertSame('target.baru@btm.test', $target->email);
        $this->assertSame(777, $target->legacy_user_id);
        $this->assertTrue($target->hasRole('akuntansi'));
        $this->assertFalse($target->hasRole('teller'));
        $this->assertSame($originalHash, $target->password);

        $this->actingAs($admin)->put("/users/{$target->id}", [
            'name' => $target->name,
            'email' => $target->email,
            'legacy_user_id' => $target->legacy_user_id,
            'password' => 'sandi-baru-123',
            'password_confirmation' => 'sandi-baru-123',
            'roles' => ['akuntansi'],
            'is_active' => true,
        ])->assertRedirect(route('users.edit', $target));

        $target->refresh();
        $this->assertTrue(Hash::check('sandi-baru-123', $target->password));
    }

    public function test_admin_tidak_bisa_menonaktifkan_menghapus_atau_menurunkan_akun_sendiri(): void
    {
        $admin = $this->user('admin');

        $this->actingAs($admin)->from("/users/{$admin->id}/edit")->put("/users/{$admin->id}", [
            'name' => $admin->name,
            'email' => $admin->email,
            'roles' => ['teller'],
            'is_active' => true,
        ])->assertSessionHasErrors('btm');
        $this->assertTrue($admin->fresh()->hasRole('admin'));

        $this->actingAs($admin)->from("/users/{$admin->id}/edit")->put("/users/{$admin->id}", [
            'name' => $admin->name,
            'email' => $admin->email,
            'roles' => ['admin'],
            'is_active' => false,
        ])->assertSessionHasErrors('btm');
        $this->assertTrue($admin->fresh()->is_active);

        $this->actingAs($admin)->from('/users')
            ->patch("/users/{$admin->id}/status")
            ->assertToast('error', 'Anda tidak dapat menonaktifkan akun sendiri.');
        $this->assertTrue($admin->fresh()->is_active);

        $this->actingAs($admin)->from('/users')
            ->delete("/users/{$admin->id}")
            ->assertToast('error', 'Anda tidak dapat menghapus akun sendiri.');
        $this->assertModelExists($admin);
    }

    public function test_admin_terakhir_tidak_bisa_dinonaktifkan_dihapus_atau_diturunkan(): void
    {
        $admin = $this->user('admin');

        $managerRole = Role::findOrCreate('user-manager', 'web');
        $managerRole->givePermissionTo(Permission::findOrCreate('users.manage', 'web'));
        $manager = $this->user('user-manager');

        $this->actingAs($manager)->from('/users')
            ->patch("/users/{$admin->id}/status")
            ->assertToast('error', 'Minimal harus ada satu admin aktif.');
        $this->assertTrue($admin->fresh()->is_active);

        $this->actingAs($manager)->from('/users')
            ->delete("/users/{$admin->id}")
            ->assertToast('error', 'Minimal harus ada satu admin aktif.');
        $this->assertModelExists($admin);

        $this->actingAs($manager)->from("/users/{$admin->id}/edit")->put("/users/{$admin->id}", [
            'name' => $admin->name,
            'email' => $admin->email,
            'roles' => ['teller'],
            'is_active' => true,
        ])->assertSessionHasErrors('btm');
        $this->assertTrue($admin->fresh()->hasRole('admin'));
    }

    public function test_admin_bisa_menonaktifkan_mengaktifkan_dan_menghapus_pengguna_lain(): void
    {
        $admin = $this->user('admin');
        $target = $this->user('teller');

        $this->actingAs($admin)->patch("/users/{$target->id}/status")
            ->assertToast('success', "Pengguna {$target->name} dinonaktifkan.");
        $this->assertFalse($target->fresh()->is_active);

        $this->actingAs($admin)->patch("/users/{$target->id}/status")
            ->assertToast('success', "Pengguna {$target->name} diaktifkan.");
        $this->assertTrue($target->fresh()->is_active);

        $this->actingAs($admin)->delete("/users/{$target->id}")
            ->assertRedirect(route('users.index'))
            ->assertToast('success', "Pengguna {$target->name} dihapus.");

        $this->assertModelMissing($target);
        $this->assertSame(0, DB::table('model_has_roles')->where('model_id', $target->id)->count());
    }

    public function test_pengguna_nonaktif_tidak_bisa_login_dan_sesi_berjalan_dikeluarkan(): void
    {
        $inactive = $this->user('teller', [
            'email' => 'nonaktif@btm.test',
            'is_active' => false,
        ]);

        $this->post('/login', [
            'email' => $inactive->email,
            'password' => 'password',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();

        $active = $this->user('teller', ['email' => 'aktif@btm.test']);

        $this->actingAs($active)->get('/dashboard')->assertOk();

        $active->forceFill(['is_active' => false])->save();

        $this->actingAs($active->fresh())->get('/dashboard')
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }
}
