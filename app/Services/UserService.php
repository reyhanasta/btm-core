<?php

namespace App\Services;

use App\Exceptions\BtmException;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;

class UserService
{
    /**
     * @return LengthAwarePaginator<int, array{id: int, name: string, email: string, legacy_user_id: int|null, is_active: bool, email_verified_at: string|null, roles: list<string>, created_at: string|null}>
     */
    public function paginate(string $search = '', ?string $role = null): LengthAwarePaginator
    {
        return User::query()
            ->with('roles:id,name')
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($where) use ($search): void {
                    $where->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->when($role !== null && $role !== '', function ($query) use ($role): void {
                $query->whereHas('roles', fn ($roles) => $roles->where('name', $role));
            })
            ->orderBy('name')
            ->select(['id', 'name', 'email', 'legacy_user_id', 'is_active', 'email_verified_at', 'created_at'])
            ->paginate(25)
            ->withQueryString()
            ->through(fn (User $user): array => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'legacy_user_id' => $user->legacy_user_id,
                'is_active' => (bool) $user->is_active,
                'email_verified_at' => $user->email_verified_at?->toISOString(),
                'roles' => array_values($user->getRoleNames()
                    ->map(fn ($name): string => (string) $name)
                    ->all()),
                'created_at' => $user->created_at?->toISOString(),
            ]);
    }

    /**
     * @return list<string>
     */
    public function roleNames(): array
    {
        return array_values(Role::query()
            ->where('guard_name', 'web')
            ->orderBy('name')
            ->pluck('name')
            ->map(fn ($name): string => (string) $name)
            ->all());
    }

    /**
     * @return array<string, mixed>
     */
    public function formData(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'legacy_user_id' => $user->legacy_user_id,
            'is_active' => (bool) $user->is_active,
            'roles' => array_values($user->getRoleNames()
                ->map(fn ($name): string => (string) $name)
                ->all()),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): User
    {
        return DB::transaction(function () use ($data): User {
            $user = User::query()->create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => $data['password'],
                'legacy_user_id' => $data['legacy_user_id'] ?? null,
                'is_active' => (bool) ($data['is_active'] ?? true),
            ]);

            // Akun dibuat administrator internal; email dianggap terverifikasi.
            $user->forceFill(['email_verified_at' => Carbon::now()])->save();
            $user->syncRoles($data['roles']);

            return $user->fresh('roles');
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(User $user, array $data, User $actor): User
    {
        $this->guardUpdate($user, $data, $actor);

        return DB::transaction(function () use ($user, $data): User {
            $payload = [
                'name' => $data['name'],
                'email' => $data['email'],
                'legacy_user_id' => array_key_exists('legacy_user_id', $data)
                    ? $data['legacy_user_id']
                    : $user->legacy_user_id,
                'is_active' => (bool) ($data['is_active'] ?? $user->is_active),
            ];

            if (! empty($data['password'])) {
                $payload['password'] = $data['password'];
            }

            $user->fill($payload);

            if ($user->isDirty('email')) {
                $user->email_verified_at = Carbon::now();
            }

            $user->save();
            $user->syncRoles($data['roles']);

            return $user->fresh('roles');
        });
    }

    public function toggleActive(User $user, User $actor): User
    {
        if ($user->is_active) {
            if ($actor->is($user)) {
                throw new BtmException('Anda tidak dapat menonaktifkan akun sendiri.');
            }

            if ($user->hasRole('admin') && ! $this->otherActiveAdminExists($user)) {
                throw new BtmException('Minimal harus ada satu admin aktif.');
            }
        }

        $user->forceFill(['is_active' => ! $user->is_active])->save();

        return $user;
    }

    public function delete(User $user, User $actor): void
    {
        if ($actor->is($user)) {
            throw new BtmException('Anda tidak dapat menghapus akun sendiri.');
        }

        if ($user->is_active && $user->hasRole('admin') && ! $this->otherActiveAdminExists($user)) {
            throw new BtmException('Minimal harus ada satu admin aktif.');
        }

        DB::transaction(function () use ($user): void {
            $user->syncRoles([]);
            $user->delete();
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function guardUpdate(User $user, array $data, User $actor): void
    {
        $newRoles = $data['roles'] ?? [];
        $newActive = (bool) ($data['is_active'] ?? $user->is_active);

        if ($actor->is($user)) {
            if (! $newActive) {
                throw new BtmException('Anda tidak dapat menonaktifkan akun sendiri.');
            }

            if ($user->hasRole('admin') && ! in_array('admin', $newRoles, true)) {
                throw new BtmException('Anda tidak dapat menghapus peran admin dari akun sendiri.');
            }
        }

        $losesAdminRole = $user->hasRole('admin') && ! in_array('admin', $newRoles, true);

        if ($user->is_active && $user->hasRole('admin') && ($losesAdminRole || ! $newActive) && ! $this->otherActiveAdminExists($user)) {
            throw new BtmException('Minimal harus ada satu admin aktif.');
        }
    }

    private function otherActiveAdminExists(User $user): bool
    {
        return User::query()
            ->whereKeyNot($user->getKey())
            ->where('is_active', true)
            ->whereHas('roles', fn ($roles) => $roles->where('name', 'admin')->where('guard_name', 'web'))
            ->exists();
    }
}
