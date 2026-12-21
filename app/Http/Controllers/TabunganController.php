<?php

namespace App\Http\Controllers;

use App\Exceptions\BtmException;
use App\Models\Nasabah;
use App\Models\TabProduk;
use App\Models\Tabtrans;
use App\Models\Tabung;
use App\Services\TabunganService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class TabunganController extends Controller
{
    public function __construct(private readonly TabunganService $service) {}

    public function index(Request $request): Response
    {
        $q = trim((string) $request->query('q', ''));
        $status = $request->query('status');

        $items = Tabung::query()
            ->with('nasabah:nasabah_id,nama_nasabah')
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($w) use ($q) {
                    $w->where('no_rekening', 'like', "%{$q}%")
                        ->orWhereHas('nasabah', fn ($n) => $n->where('nama_nasabah', 'like', "%{$q}%"));
                });
            })
            ->when(in_array($status, ['1', '2'], true), fn ($query) => $query->where('status', (int) $status))
            ->orderByDesc('tgl_register')
            ->orderByDesc('no_rekening')
            ->paginate(25)
            ->withQueryString();

        return Inertia::render('tabungan/index', [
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

        $produk = TabProduk::query()
            ->orderBy('kode_produk')
            ->get(['kode_produk', 'deskripsi_produk', 'suku_bunga_default', 'setoran_minimum_default', 'saldo_minimum_default']);

        return Inertia::render('tabungan/create', [
            'nasabahQ' => $nasabahQ,
            'selected' => $selected,
            'results' => $results,
            'produk' => $produk,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'nasabah_id' => ['required', 'string', 'max:10'],
            'kode_produk' => ['nullable', 'string', 'max:5'],
            'setoran_awal' => ['nullable', 'numeric', 'min:0'],
        ]);

        $nasabah = Nasabah::query()->find($data['nasabah_id']);
        if (! $nasabah) {
            return back()->withErrors(['btm' => "Nasabah {$data['nasabah_id']} tidak ditemukan."])->withInput();
        }

        try {
            $rek = $this->service->buka(
                $nasabah,
                (float) ($data['setoran_awal'] ?? 0),
                date('Y-m-d'),
                $this->legacyUserId(),
                $data['kode_produk'] ?? null,
            );
        } catch (BtmException $e) {
            return back()->withErrors(['btm' => $e->getMessage()])->withInput();
        }

        return redirect()->route('tabungan.show', $rek->no_rekening)
            ->with('success', "Rekening tabungan {$rek->no_rekening} berhasil dibuka.");
    }

    public function show(string $noRekening): Response
    {
        $tabung = Tabung::query()
            ->with('nasabah:nasabah_id,nama_nasabah')
            ->where('no_rekening', $noRekening)
            ->firstOrFail();

        $mutasi = Tabtrans::query()
            ->where('no_rekening', $noRekening)
            ->orderByDesc('tabtrans_id')
            ->paginate(25)
            ->withQueryString();

        $produk = TabProduk::query()->where('kode_produk', $tabung->kode_produk)->first();

        return Inertia::render('tabungan/show', [
            'tabung' => $tabung,
            'mutasi' => $mutasi,
            'produk' => $produk?->only(['kode_produk', 'deskripsi_produk', 'saldo_minimum_default', 'setoran_minimum_default']),
        ]);
    }

    public function setoran(Request $request, string $noRekening): RedirectResponse
    {
        $data = $request->validate(['nominal' => ['required', 'numeric', 'gt:0']]);

        try {
            $trx = $this->service->setorTunai($noRekening, (float) $data['nominal'], date('Y-m-d'), $this->legacyUserId());
        } catch (BtmException $e) {
            return back()->withErrors(['btm' => $e->getMessage()])->withInput();
        }

        return redirect()->route('tabungan.show', $noRekening)
            ->with('success', "Setoran berhasil. Kuitansi {$trx->kuitansi}.");
    }

    public function tarikan(Request $request, string $noRekening): RedirectResponse
    {
        $data = $request->validate(['nominal' => ['required', 'numeric', 'gt:0']]);

        try {
            $trx = $this->service->tarikTunai($noRekening, (float) $data['nominal'], date('Y-m-d'), $this->legacyUserId());
        } catch (BtmException $e) {
            return back()->withErrors(['btm' => $e->getMessage()])->withInput();
        }

        return redirect()->route('tabungan.show', $noRekening)
            ->with('success', "Penarikan berhasil. Kuitansi {$trx->kuitansi}.");
    }

    public function transfer(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'dari_rekening' => ['required', 'string', 'max:20'],
            'ke_rekening' => ['required', 'string', 'max:20'],
            'nominal' => ['required', 'numeric', 'gt:0'],
        ]);

        try {
            $hasil = $this->service->transfer(
                $data['dari_rekening'],
                $data['ke_rekening'],
                (float) $data['nominal'],
                date('Y-m-d'),
                $this->legacyUserId(),
            );
        } catch (BtmException $e) {
            return back()->withErrors(['btm' => $e->getMessage()])->withInput();
        }

        return redirect()->route('tabungan.show', $data['dari_rekening'])
            ->with('success', "Transfer berhasil. Kuitansi keluar {$hasil['keluar']->kuitansi}, masuk {$hasil['masuk']->kuitansi}.");
    }

    private function legacyUserId(): int
    {
        return (int) (auth()->user()?->legacy_user_id ?? 1);
    }
}
