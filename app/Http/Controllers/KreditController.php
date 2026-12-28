<?php

namespace App\Http\Controllers;

use App\Exceptions\BtmException;
use App\Legacy\LegacyUsers;
use App\Models\KreIntegrasi;
use App\Models\Nasabah;
use App\Services\LoanService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;

class KreditController extends Controller
{
    public function __construct(private readonly LoanService $service) {}

    public function index(Request $request): Response
    {
        $search = trim((string) $request->query('q', ''));
        $status = $request->query('status');
        $context = $this->service->creationContext();

        return Inertia::render('kredit/index', [
            'items' => $this->service->paginate($search, $status),
            'filters' => ['q' => $search, 'status' => $status],
            'stats' => $this->service->summary(),
            ...$this->realisationProps($context),
        ]);
    }

    public function create(Request $request): Response
    {
        $search = trim((string) $request->query('nasabah_q', ''));
        $customerId = (string) $request->query('nasabah_id', '');
        $context = $this->service->creationContext($search, $customerId);

        return Inertia::render('kredit/index', [
            'items' => $this->service->paginate(),
            'filters' => ['q' => '', 'status' => null],
            'stats' => $this->service->summary(),
            ...$this->realisationProps($context, true, $search),
        ]);
    }

    public function customers(Request $request): JsonResponse
    {
        $search = trim((string) $request->query('q', ''));

        return response()->json([
            'data' => $this->service->customerOptions($search)->values(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'nasabah_id' => ['required', 'string', 'max:10'],
            'jml_pinjaman' => ['required', 'numeric', 'gt:0'],
            'jml_angsuran' => ['nullable', 'integer', 'min:1', 'max:1000'],
            'jml_mark_up' => ['nullable', 'numeric', 'min:0'],
            'kode_integrasi' => ['nullable', 'string', 'max:5'],
        ]);

        try {
            $kredit = $this->service->createDraft([
                'nasabah_id' => $data['nasabah_id'],
                'jml_pinjaman' => (float) $data['jml_pinjaman'],
                'jml_angsuran' => (int) ($data['jml_angsuran'] ?? 100),
                'jml_mark_up' => (float) ($data['jml_mark_up'] ?? 0),
                'kode_integrasi' => $data['kode_integrasi'] ?? null,
            ], LegacyUsers::TELLER_USER_ID);
        } catch (BtmException $e) {
            return back()->withErrors(['btm' => $e->getMessage()])->withInput();
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => "Draft pembiayaan {$kredit->no_rekening} berhasil disimpan dan menunggu verifikasi."]);

        return redirect()->route('kredit.show', $kredit->no_rekening);
    }

    public function realisasi(Request $request, string $noRekening): RedirectResponse
    {
        $data = $request->validate([
            'tgl' => ['nullable', 'date_format:Y-m-d'],
        ]);

        try {
            $kredit = $this->service->disburseDraft($noRekening, [
                'tgl' => $data['tgl'] ?? date('Y-m-d'),
                'jam' => date('H:i:s'),
            ], LegacyUsers::TELLER_USER_ID);
        } catch (BtmException $e) {
            return back()->withErrors(['btm' => $e->getMessage()])->withInput();
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => "Pembiayaan {$kredit->no_rekening} berhasil direalisasikan."]);

        return redirect()->route('kredit.show', $noRekening);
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
        ]);

        try {
            // Tanpa denda keterlambatan: denda selalu 0 untuk pembiayaan 100 hari.
            $trx = $this->service->payInstallment(
                $noRekening,
                (float) $data['pokok'],
                (float) ($data['bunga'] ?? 0),
                0,
                date('Y-m-d'),
                LegacyUsers::TELLER_USER_ID,
            );
        } catch (BtmException $e) {
            return back()->withErrors(['btm' => $e->getMessage()])->withInput();
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => "Angsuran ke-{$trx->angsuran_ke} berhasil. Kuitansi {$trx->kuitansi}."]);

        return redirect()->route('kredit.show', $noRekening);
    }

    /**
     * @param  array{selected: ?Nasabah, results: Collection<int, Nasabah>, integrasi: Collection<int, KreIntegrasi>}  $context
     * @return array<string, mixed>
     */
    private function realisationProps(array $context, bool $open = false, string $search = ''): array
    {
        $selected = $context['selected'];

        return [
            'integrasi' => $context['integrasi'],
            'initialCustomers' => $context['results'],
            'initialSearch' => $search,
            'selected' => $selected ? [
                'nasabah_id' => $selected->nasabah_id,
                'nama_nasabah' => $selected->nama_nasabah,
                'alamat' => $selected->alamat,
            ] : null,
            'openRealisasi' => $open,
        ];
    }
}
