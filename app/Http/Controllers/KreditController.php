<?php

namespace App\Http\Controllers;

use App\Exceptions\BtmException;
use App\Models\Kredit;
use App\Models\KreIntegrasi;
use App\Models\Kretrans;
use App\Models\Nasabah;
use App\Services\KreditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class KreditController extends Controller
{
    public function __construct(private readonly KreditService $service) {}

    public function index(Request $request): Response
    {
        $q = trim((string) $request->query('q', ''));
        $status = $request->query('status');

        $items = Kredit::query()
            ->with('nasabah:nasabah_id,nama_nasabah')
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($w) use ($q) {
                    $w->where('no_rekening', 'like', "%{$q}%")
                        ->orWhereHas('nasabah', fn ($n) => $n->where('nama_nasabah', 'like', "%{$q}%"));
                });
            })
            ->when(in_array($status, ['1', '2'], true), fn ($query) => $query->where('status', (int) $status))
            ->orderByDesc('tgl_realisasi')
            ->orderByDesc('no_rekening')
            ->paginate(25)
            ->withQueryString();

        return Inertia::render('kredit/index', [
            'items' => $items,
            'filters' => ['q' => $q, 'status' => $status],
        ]);
    }

    public function create(Request $request): Response
    {
        $nasabahQ = trim((string) $request->query('nasabah_q', ''));
        $nasabahId = (string) $request->query('nasabah_id', '');

        $selected = $nasabahId !== '' ? Nasabah::query()->find($nasabahId) : null;

        $results = [];
        if ($nasabahQ !== '') {
            $results = Nasabah::query()
                ->select(['nasabah_id', 'nama_nasabah', 'alamat', 'jenis_kelamin'])
                ->where(function ($w) use ($nasabahQ) {
                    $w->where('nama_nasabah', 'like', "%{$nasabahQ}%")
                        ->orWhere('nasabah_id', 'like', "%{$nasabahQ}%");
                })
                ->orderBy('nasabah_id')
                ->limit(20)
                ->get();
        }

        $integrasi = KreIntegrasi::query()
            ->orderBy('kode_integrasi')
            ->get(['kode_integrasi', 'deskripsi_integrasi', 'type_kredit_default']);

        return Inertia::render('kredit/create', [
            'nasabahQ' => $nasabahQ,
            'selected' => $selected,
            'results' => $results,
            'integrasi' => $integrasi,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'nasabah_id' => ['required', 'string', 'max:10'],
            'jml_pinjaman' => ['required', 'numeric', 'gt:0'],
            'jml_angsuran' => ['required', 'integer', 'min:1'],
            'suku_bunga' => ['nullable', 'numeric', 'min:0'],
            'kode_integrasi' => ['nullable', 'string', 'max:5'],
        ]);

        try {
            $kredit = $this->service->realisasi([
                'nasabah_id' => $data['nasabah_id'],
                'jml_pinjaman' => (float) $data['jml_pinjaman'],
                'jml_angsuran' => (int) $data['jml_angsuran'],
                'suku_bunga' => (float) ($data['suku_bunga'] ?? 0),
                'kode_integrasi' => $data['kode_integrasi'] ?? null,
                'tgl' => date('Y-m-d'),
            ], $this->legacyUserId());
        } catch (BtmException $e) {
            return back()->withErrors(['btm' => $e->getMessage()])->withInput();
        }

        return redirect()->route('kredit.show', $kredit->no_rekening)
            ->with('success', "Pembiayaan {$kredit->no_rekening} berhasil direalisasikan.");
    }

    public function show(string $noRekening): Response
    {
        $kredit = Kredit::query()
            ->with('nasabah:nasabah_id,nama_nasabah')
            ->where('no_rekening', $noRekening)
            ->firstOrFail();

        $trans = Kretrans::query()
            ->where('no_rekening', $noRekening)
            ->orderByDesc('kretrans_id')
            ->paginate(25)
            ->withQueryString();

        $integrasi = KreIntegrasi::query()->where('kode_integrasi', $kredit->kode_integrasi)->first();
        $angsuranTerakhir = (int) Kretrans::query()->where('no_rekening', $noRekening)->max('angsuran_ke');

        return Inertia::render('kredit/show', [
            'kredit' => $kredit,
            'trans' => $trans,
            'integrasi' => $integrasi?->only(['kode_integrasi', 'deskripsi_integrasi']),
            'angsuran_terakhir' => $angsuranTerakhir,
        ]);
    }

    public function angsuran(Request $request, string $noRekening): RedirectResponse
    {
        $data = $request->validate([
            'pokok' => ['required', 'numeric', 'min:0'],
            'bunga' => ['nullable', 'numeric', 'min:0'],
            'denda' => ['nullable', 'numeric', 'min:0'],
        ]);

        try {
            $trx = $this->service->angsuran(
                $noRekening,
                (float) $data['pokok'],
                (float) ($data['bunga'] ?? 0),
                (float) ($data['denda'] ?? 0),
                date('Y-m-d'),
                $this->legacyUserId(),
            );
        } catch (BtmException $e) {
            return back()->withErrors(['btm' => $e->getMessage()])->withInput();
        }

        return redirect()->route('kredit.show', $noRekening)
            ->with('success', "Angsuran ke-{$trx->angsuran_ke} berhasil. Kuitansi {$trx->kuitansi}.");
    }

    private function legacyUserId(): int
    {
        return (int) (auth()->user()?->legacy_user_id ?? 1);
    }
}
