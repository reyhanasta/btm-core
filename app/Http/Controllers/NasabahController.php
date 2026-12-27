<?php

namespace App\Http\Controllers;

use App\Exceptions\BtmException;
use App\Services\CustomerService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class NasabahController extends Controller
{
    public function __construct(private readonly CustomerService $service) {}

    public function index(Request $request): Response
    {
        $search = trim((string) $request->query('q', ''));

        return Inertia::render('nasabah/index', [
            'items' => $this->service->paginate($search),
            'q' => $search,
            'refs' => $this->service->references(),
            'openCreateSheet' => false,
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('nasabah/index', [
            'items' => $this->service->paginate(),
            'q' => '',
            'refs' => $this->service->references(),
            'openCreateSheet' => true,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        try {
            $nasabah = $this->service->create($data, $this->legacyUserId());
        } catch (BtmException $e) {
            return back()->withErrors(['btm' => $e->getMessage()])->withInput();
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => "Nasabah {$nasabah->nasabah_id} — {$nasabah->nama_nasabah} berhasil dibuat."]);

        if ($request->input('redirect_to') === 'index') {
            return redirect()->route('nasabah.index');
        }

        return redirect()->route('nasabah.show', $nasabah->nasabah_id);
    }

    public function show(string $nasabah): Response
    {
        return Inertia::render('nasabah/show', [
            'nasabah' => $this->service->detail($nasabah),
        ]);
    }

    public function edit(string $nasabah): Response
    {
        return Inertia::render('nasabah/edit', [
            'nasabah' => $this->service->find($nasabah),
            'refs' => $this->service->references(),
        ]);
    }

    public function update(Request $request, string $nasabah): RedirectResponse
    {
        $data = $this->validated($request);

        try {
            $this->service->update($nasabah, $data);
        } catch (BtmException $e) {
            return back()->withErrors(['btm' => $e->getMessage()])->withInput();
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Data nasabah diperbarui.']);

        return redirect()->route('nasabah.show', $nasabah);
    }

    /** @return array<string, mixed> */
    private function validated(Request $request): array
    {
        return $request->validate([
            'nama_nasabah' => ['required', 'string', 'max:100'],
            'jenis_kelamin' => ['nullable', 'in:L,P'],
            'tempatlahir' => ['nullable', 'string', 'max:50'],
            'tgllahir' => ['nullable', 'date_format:Y-m-d'],
            'jenis_id' => ['nullable', 'string', 'max:1'],
            'no_id' => ['nullable', 'string', 'max:30'],
            'kode_agama' => ['nullable', 'string', 'max:30'],
            'alamat' => ['nullable', 'string', 'max:100'],
            'desa' => ['nullable', 'string', 'max:50'],
            'kecamatan' => ['nullable', 'string', 'max:50'],
            'kota_kab' => ['nullable', 'string', 'max:50'],
            'propinsi' => ['nullable', 'string', 'max:50'],
            'kodepos' => ['nullable', 'string', 'max:10'],
            'telpon' => ['nullable', 'string', 'max:50'],
            'hp' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:50'],
            'sandi_pekerjaan' => ['nullable', 'string', 'max:10'],
            'tempat_bekerja' => ['nullable', 'string', 'max:100'],
            'nama_kantor' => ['nullable', 'string', 'max:100'],
            'keterangan' => ['nullable', 'string', 'max:100'],
        ]);
    }

    private function legacyUserId(): int
    {
        return (int) (auth()->user()?->legacy_user_id ?? 1);
    }
}
