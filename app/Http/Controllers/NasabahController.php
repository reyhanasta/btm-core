<?php

namespace App\Http\Controllers;

use App\Exceptions\BtmException;
use App\Models\Nasabah;
use App\Services\NasabahService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class NasabahController extends Controller
{
    public function __construct(private readonly NasabahService $service) {}

    public function index(Request $request): Response
    {
        $q = trim((string) $request->query('q', ''));

        $items = Nasabah::query()
            ->withCount(['tabung', 'kredit'])
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($w) use ($q) {
                    $w->where('nama_nasabah', 'like', "%{$q}%")
                        ->orWhere('nasabah_id', 'like', "%{$q}%");
                });
            })
            ->orderBy('nasabah_id')
            ->select([
                'nasabah_id', 'nama_nasabah', 'alamat', 'telpon', 'jenis_kelamin',
                'kota_kab', 'propinsi', 'tgl_register',
            ])
            ->paginate(25)
            ->withQueryString();

        return Inertia::render('nasabah/index', [
            'items' => $items,
            'q' => $q,
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('nasabah/create', [
            'refs' => $this->refs(),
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

        return redirect()->route('nasabah.show', $nasabah->nasabah_id)
            ->with('success', "Nasabah {$nasabah->nasabah_id} — {$nasabah->nama_nasabah} berhasil dibuat.");
    }

    public function show(string $nasabah): Response
    {
        $item = Nasabah::query()->with(['tabung', 'kredit'])->findOrFail($nasabah);

        return Inertia::render('nasabah/show', [
            'nasabah' => $item,
        ]);
    }

    public function edit(string $nasabah): Response
    {
        $item = Nasabah::query()->findOrFail($nasabah);

        return Inertia::render('nasabah/edit', [
            'nasabah' => $item,
            'refs' => $this->refs(),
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

        return redirect()->route('nasabah.show', $nasabah)->with('success', 'Data nasabah diperbarui.');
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

    /** @return array<string, mixed> */
    private function refs(): array
    {
        $conn = DB::connection('legacy');

        return [
            'agama' => $conn->table('css_kode_agama')->orderBy('deskripsi')->pluck('deskripsi'),
            'identitas' => $conn->table('css_kode_jenis_identitas')->orderBy('jenis_id')->get(['jenis_id', 'nama_identitas']),
            'pekerjaan' => $conn->table('css_kode_pekerjaan')->orderBy('kode_pekerjaan')->get(['kode_pekerjaan', 'deskripsi_pekerjaan']),
            'propinsi' => $conn->table('css_kode_propvinsi')->orderBy('kode_provinsi')->get(['kode_provinsi', 'nama_provinsi']),
        ];
    }

    private function legacyUserId(): int
    {
        return (int) (auth()->user()?->legacy_user_id ?? 1);
    }
}
