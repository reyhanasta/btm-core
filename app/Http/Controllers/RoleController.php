<?php

namespace App\Http\Controllers;

use App\Exceptions\BtmException;
use App\Http\Requests\Roles\StoreRoleRequest;
use App\Http\Requests\Roles\UpdateRoleRequest;
use App\Services\RoleService;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\Permission\Models\Role;

class RoleController extends Controller
{
    public function __construct(private readonly RoleService $service) {}

    public function index(): Response
    {
        return Inertia::render('roles/index', [
            'items' => $this->service->all(),
            'permissions' => $this->service->permissions(),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('roles/create', [
            'permissions' => $this->service->permissions(),
        ]);
    }

    public function store(StoreRoleRequest $request): RedirectResponse
    {
        $role = $this->service->create($request->validated());

        return redirect()->route('roles.index')->with('success', "Role {$role->name} berhasil dibuat.");
    }

    public function edit(Role $role): Response
    {
        return Inertia::render('roles/edit', [
            'role' => $this->service->detail($role),
            'permissions' => $this->service->permissions(),
        ]);
    }

    public function update(UpdateRoleRequest $request, Role $role): RedirectResponse
    {
        try {
            $this->service->update($role, $request->validated());
        } catch (BtmException $e) {
            return back()->withErrors(['btm' => $e->getMessage()])->withInput();
        }

        return redirect()->route('roles.index')->with('success', "Role {$role->name} diperbarui.");
    }

    public function destroy(Role $role): RedirectResponse
    {
        try {
            $this->service->delete($role);
        } catch (BtmException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('roles.index')->with('success', "Role {$role->name} dihapus.");
    }
}
