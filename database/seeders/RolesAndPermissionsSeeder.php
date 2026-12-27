<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolesAndPermissionsSeeder extends Seeder
{
    /** @var array<string, list<string>> */
    public const PERMISSION_ROLES = [
        'nasabah.manage' => ['admin'],
        'tabungan.transact' => ['admin', 'teller', 'akuntansi'],
        'kredit.transact' => ['admin', 'teller', 'akuntansi'],
        'spp.manage' => ['admin', 'teller', 'akuntansi'],
        'settings.manage' => ['admin'],
        'users.manage' => ['admin'],
        'roles.manage' => ['admin'],
        'activity_logs.view' => ['admin'],
        'verification.manage' => ['admin'],
        'accounting.manage' => ['admin', 'akuntansi'],
    ];

    /** @var list<string> */
    public const ROLES = ['admin', 'teller', 'akuntansi'];

    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (array_keys(self::PERMISSION_ROLES) as $permissionName) {
            Permission::findOrCreate($permissionName, 'web');
        }

        foreach (self::ROLES as $roleName) {
            Role::findOrCreate($roleName, 'web');
        }

        foreach (self::PERMISSION_ROLES as $permissionName => $roleNames) {
            foreach ($roleNames as $roleName) {
                Role::findByName($roleName, 'web')->givePermissionTo($permissionName);
            }
        }

        Role::findByName('admin', 'web')->syncPermissions(Permission::query()->get());

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
