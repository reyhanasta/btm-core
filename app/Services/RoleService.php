<?php

namespace App\Services;

use App\Exceptions\BtmException;
use App\Support\PermissionCatalog;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RoleService
{
    private const PROTECTED_ROLE = 'admin';

    public function __construct(private readonly PermissionCatalog $catalog) {}

    /**
     * @return Collection<int, array{id: int, name: string, permissions: list<string>, users_count: int, is_protected: bool}>
     */
    public function all(): Collection
    {
        return Role::query()
            ->where('guard_name', 'web')
            ->with('permissions:id,name')
            ->withCount('users')
            ->orderBy('name')
            ->get()
            ->map(fn (Role $role): array => [
                'id' => (int) $role->id,
                'name' => (string) $role->name,
                'permissions' => array_values($role->permissions
                    ->map(fn ($permission): string => (string) $permission->name)
                    ->sort()
                    ->all()),
                'users_count' => (int) $role->users_count,
                'is_protected' => $role->name === self::PROTECTED_ROLE,
            ])
            ->values();
    }

    /**
     * @return array<string, mixed>
     */
    public function detail(Role $role): array
    {
        return [
            'id' => $role->id,
            'name' => $role->name,
            'permissions' => $role->permissions()->pluck('name')->sort()->values()->all(),
            'is_protected' => $role->name === self::PROTECTED_ROLE,
        ];
    }

    /**
     * @return list<array{name: string, label: string}>
     */
    public function permissions(): array
    {
        return $this->catalog->all();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): Role
    {
        return DB::transaction(function () use ($data): Role {
            $role = Role::query()->create([
                'name' => $data['name'],
                'guard_name' => 'web',
            ]);

            $role->syncPermissions($data['permissions'] ?? []);

            return $role;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Role $role, array $data): Role
    {
        if ($role->name === self::PROTECTED_ROLE) {
            throw new BtmException('Peran admin dilindungi dan tidak dapat diubah.');
        }

        return DB::transaction(function () use ($role, $data): Role {
            $role->update(['name' => $data['name']]);
            $role->syncPermissions($data['permissions'] ?? []);

            app(PermissionRegistrar::class)->forgetCachedPermissions();

            return $role->fresh('permissions');
        });
    }

    public function delete(Role $role): void
    {
        if ($role->name === self::PROTECTED_ROLE) {
            throw new BtmException('Peran admin dilindungi dan tidak dapat dihapus.');
        }

        if ($role->users()->exists()) {
            throw new BtmException('Role masih dipakai oleh pengguna. Lepaskan role dari pengguna terlebih dahulu.');
        }

        $role->delete();

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
