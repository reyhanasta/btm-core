<?php

namespace App\Http\Controllers;

use App\Exceptions\BtmException;
use App\Services\CoaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CoaController extends Controller
{
    public function __construct(private readonly CoaService $service) {}

    public function index(Request $request): Response
    {
        $search = trim((string) $request->query('q', ''));

        return Inertia::render('gl/perkiraan', [
            'rows' => $this->service->list($search),
            'filters' => ['q' => $search],
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('gl/perkiraan-form', [
            'perkiraan' => null,
            'parents' => $this->service->parentOptions(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate($this->service->rules(true));

        try {
            $row = $this->service->create($data);
        } catch (BtmException $e) {
            return back()->withErrors(['btm' => $e->getMessage()])->withInput();
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => "Akun perkiraan {$row->kode_perk} berhasil dibuat."]);

        return redirect()->route('coa.index');
    }

    public function edit(string $kodePerk): Response
    {
        try {
            $row = $this->service->find($kodePerk);
        } catch (BtmException) {
            abort(404);
        }

        return Inertia::render('gl/perkiraan-form', [
            'perkiraan' => $row->only([
                'kode_perk', 'nama_perk', 'kode_induk', 'level_perk',
                'type_perk', 'g_or_d', 'd_or_k', 'is_bank',
            ]),
            'parents' => $this->service->parentOptions(),
        ]);
    }

    public function update(Request $request, string $kodePerk): RedirectResponse
    {
        $data = $request->validate($this->service->rules(false));

        try {
            $row = $this->service->update($kodePerk, $data);
        } catch (BtmException $e) {
            return back()->withErrors(['btm' => $e->getMessage()])->withInput();
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => "Akun perkiraan {$row->kode_perk} berhasil diperbarui."]);

        return redirect()->route('coa.index');
    }

    public function destroy(string $kodePerk): RedirectResponse
    {
        try {
            $this->service->delete($kodePerk);
        } catch (BtmException $e) {
            Inertia::flash('toast', ['type' => 'error', 'message' => $e->getMessage()]);

            return back();
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => "Akun perkiraan {$kodePerk} berhasil dihapus."]);

        return back();
    }
}
