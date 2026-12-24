<?php

namespace App\Http\Controllers;

use App\Exceptions\BtmException;
use App\Services\LoanService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class KreditController extends Controller
{
    public function __construct(private readonly LoanService $service) {}

    public function index(Request $request): Response
    {
        $search = trim((string) $request->query('q', ''));
        $status = $request->query('status');

        return Inertia::render('kredit/index', [
            'items' => $this->service->paginate($search, $status),
            'filters' => ['q' => $search, 'status' => $status],
        ]);
    }

    public function create(Request $request): Response
    {
        $search = trim((string) $request->query('nasabah_q', ''));
        $customerId = (string) $request->query('nasabah_id', '');

        return Inertia::render('kredit/create', [
            'nasabahQ' => $search,
            ...$this->service->creationContext($search, $customerId),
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
            $kredit = $this->service->disburse([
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

        Inertia::flash('toast', ['type' => 'success', 'message' => "Pembiayaan {$kredit->no_rekening} berhasil direalisasikan."]);

        return redirect()->route('kredit.show', $kredit->no_rekening);
    }

    public function show(string $noRekening): Response
    {
        return Inertia::render('kredit/show', $this->service->detail($noRekening));
    }

    public function installment(Request $request, string $noRekening): RedirectResponse
    {
        $data = $request->validate([
            'pokok' => ['required', 'numeric', 'min:0'],
            'bunga' => ['nullable', 'numeric', 'min:0'],
            'denda' => ['nullable', 'numeric', 'min:0'],
        ]);

        try {
            $trx = $this->service->payInstallment(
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

        Inertia::flash('toast', ['type' => 'success', 'message' => "Angsuran ke-{$trx->angsuran_ke} berhasil. Kuitansi {$trx->kuitansi}."]);

        return redirect()->route('kredit.show', $noRekening);
    }

    private function legacyUserId(): int
    {
        return (int) (auth()->user()?->legacy_user_id ?? 1);
    }
}
