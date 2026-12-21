<?php

use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Backfill peran & permission Spatie dari kolom lama users.role.
 * Idempotent: aman dijalankan ulang; peran tak dikenal tetap dibuat (tanpa permission)
 * sehingga hak akses baca tetap sama seperti sebelumnya.
 */
return new class extends Migration
{
    /** @var array<string, list<string>> */
    private array $defaultPermissions = [
        'nasabah.manage' => ['admin'],
        'tabungan.transact' => ['admin', 'teller', 'akuntansi'],
        'kredit.transact' => ['admin', 'teller', 'akuntansi'],
    ];

    /** @var list<string> */
    private array $defaultRoles = ['admin', 'teller', 'akuntansi'];

    public function up(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (array_keys($this->defaultPermissions) as $permissionName) {
            Permission::findOrCreate($permissionName, 'web');
        }

        foreach ($this->defaultRoles as $roleName) {
            Role::findOrCreate($roleName, 'web');
        }

        foreach ($this->defaultPermissions as $permissionName => $roleNames) {
            foreach ($roleNames as $roleName) {
                Role::findByName($roleName, 'web')->givePermissionTo($permissionName);
            }
        }

        if (Schema::hasColumn('users', 'role')) {
            $roleIdsByName = Role::query()->pluck('id', 'name')->all();

            DB::table('users')
                ->select(['id', 'role'])
                ->chunkById(500, function ($users) use (&$roleIdsByName): void {
                    foreach ($users as $userRow) {
                        $roleName = is_string($userRow->role) && trim($userRow->role) !== ''
                            ? trim($userRow->role)
                            : 'teller';

                        if (! isset($roleIdsByName[$roleName])) {
                            $roleIdsByName[$roleName] = Role::findOrCreate($roleName, 'web')->id;
                        }

                        DB::table('model_has_roles')
                            ->where('model_id', $userRow->id)
                            ->where('model_type', User::class)
                            ->delete();

                        DB::table('model_has_roles')->insert([
                            'role_id' => $roleIdsByName[$roleName],
                            'model_type' => User::class,
                            'model_id' => $userRow->id,
                        ]);
                    }
                });
        }

        Role::findByName('admin', 'web')->syncPermissions(Permission::query()->get());

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    /**
     * Tidak menghapus data peran/pengguna; tabel permission dihapus oleh migration create_permission_tables.
     */
    public function down(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
