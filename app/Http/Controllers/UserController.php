<?php

namespace App\Http\Controllers;

use App\Exceptions\BtmException;
use App\Http\Requests\Users\StoreUserRequest;
use App\Http\Requests\Users\UpdateUserRequest;
use App\Models\User;
use App\Services\UserService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class UserController extends Controller
{
    public function __construct(private readonly UserService $service) {}

    public function index(Request $request): Response
    {
        $search = trim((string) $request->query('q', ''));
        $role = trim((string) $request->query('role', ''));

        return Inertia::render('users/index', [
            'items' => $this->service->paginate($search, $role),
            'filters' => ['q' => $search, 'role' => $role],
            'roles' => $this->service->roleNames(),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('users/create', [
            'roles' => $this->service->roleNames(),
        ]);
    }

    public function store(StoreUserRequest $request): RedirectResponse
    {
        $user = $this->service->create($request->validated());

        return redirect()->route('users.edit', $user)
            ->with('success', "Pengguna {$user->name} berhasil dibuat.");
    }

    public function edit(User $user): Response
    {
        return Inertia::render('users/edit', [
            'managedUser' => $this->service->formData($user),
            'roles' => $this->service->roleNames(),
        ]);
    }

    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        try {
            $this->service->update($user, $request->validated(), $this->actor($request));
        } catch (BtmException $e) {
            return back()->withErrors(['btm' => $e->getMessage()])->withInput();
        }

        return redirect()->route('users.edit', $user)->with('success', 'Data pengguna diperbarui.');
    }

    public function toggleActive(Request $request, User $user): RedirectResponse
    {
        try {
            $updated = $this->service->toggleActive($user, $this->actor($request));
        } catch (BtmException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', $updated->is_active
            ? "Pengguna {$updated->name} diaktifkan."
            : "Pengguna {$updated->name} dinonaktifkan.");
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        try {
            $this->service->delete($user, $this->actor($request));
        } catch (BtmException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('users.index')->with('success', "Pengguna {$user->name} dihapus.");
    }

    private function actor(Request $request): User
    {
        /** @var User $actor */
        $actor = $request->user();

        return $actor;
    }
}
