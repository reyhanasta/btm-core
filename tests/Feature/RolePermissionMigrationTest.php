<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\LegacyTestCase;

/**
 * Menguji migration backfill: kolom users.role lama → peran Spatie.
 * Rollback 2 migration terakhir (drop + backfill) lalu insert nilai role bermasalah,
 * jalankan ulang migrate, dan pastikan hasil backfill benar.
 */
class RolePermissionMigrationTest extends LegacyTestCase
{
    public function test_backfill_mengubah_role_lama_menjadi_peran_spatie(): void
    {
        // Roll back semua migration sejak backfill agar kolom users.role ada lagi.
        $steps = DB::table('migrations')
            ->where('migration', '>=', '2026_12_21_113121_backfill_roles_and_permissions')
            ->count();
        $this->artisan('migrate:rollback', ['--step' => $steps, '--force' => true]);
        $this->assertTrue(Schema::hasColumn('users', 'role'));

        DB::table('users')->insert([
            [
                'name' => 'Empty Role',
                'email' => 'empty-role@btm.test',
                'password' => 'x',
                'role' => '',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'Spaced Role',
                'email' => 'spaced-role@btm.test',
                'password' => 'x',
                'role' => '  teller  ',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'Unknown Role',
                'email' => 'unknown-role@btm.test',
                'password' => 'x',
                'role' => 'supervisor',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        $this->artisan('migrate', ['--force' => true]);
        $this->assertFalse(Schema::hasColumn('users', 'role'));

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $empty = User::where('email', 'empty-role@btm.test')->firstOrFail();
        $spaced = User::where('email', 'spaced-role@btm.test')->firstOrFail();
        $unknown = User::where('email', 'unknown-role@btm.test')->firstOrFail();

        // Nilai kosong / berspasi → jatuh ke teller (mengikuti default kolom lama).
        $this->assertTrue($empty->hasRole('teller'));
        $this->assertTrue($spaced->hasRole('teller'));
        $this->assertTrue($spaced->hasAnyPermission(['tabungan.transact']));

        // Role tak dikenal tetap dipertahankan, tanpa permission (baca-saja, seperti sebelumnya).
        $this->assertTrue($unknown->hasRole('supervisor'));
        $this->assertFalse($unknown->hasAnyPermission(['tabungan.transact']));
        $this->assertFalse($unknown->hasAnyPermission(['nasabah.manage']));

        // Admin tetap super-user lewat Gate::before.
        $admin = User::factory()->create([
            'email' => 'admin-mig@btm.test',
            'email_verified_at' => now(),
        ]);
        $admin->assignRole(Role::findOrCreate('admin', 'web'));

        $this->assertTrue($admin->can('nasabah.manage'));
    }
}
