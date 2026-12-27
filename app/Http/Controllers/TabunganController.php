<?php

namespace App\Http\Controllers;

use App\Exceptions\BtmException;
use App\Services\LedgerService;
use App\Services\SavingsService;
use App\Services\SavingsStatementPdf;
use App\Services\TabunganAuditService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

class TabunganController extends Controller
{
    public function __construct(
        private readonly SavingsService $service,
        private readonly LedgerService $ledger,
        private readonly TabunganAuditService $audit,
    ) {}

    public function index(Request $request): Response
    {
        $search = trim((string) $request->query('q', ''));
        $status = $request->query('status');

        return Inertia::render('tabungan/index', [
            'items' => $this->service->paginate($search, $status),
            'filters' => ['q' => $search, 'status' => $status],
        ]);
    }

    public function transactions(Request $request): Response|RedirectResponse
    {
        $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'dari' => ['nullable', 'date'],
            'sampai' => ['nullable', 'date'],
        ]);

        $search = trim((string) $request->query('q', ''));
        [$from, $to] = $this->ledger->period(
            (string) $request->query('dari', ''),
            (string) $request->query('sampai', ''),
        );

        try {
            $data = $this->service->transactionList($search, $from, $to);
        } catch (BtmException $e) {
            return back()->withErrors(['btm' => $e->getMessage()]);
        }

        return Inertia::render('tabungan/transactions', [
            ...$data,
            'filters' => ['q' => $search, 'dari' => $from, 'sampai' => $to],
        ]);
    }

    public function create(Request $request): Response
    {
        $search = trim((string) $request->query('nasabah_q', ''));
        $customerId = (string) $request->query('nasabah_id', '');

        return Inertia::render('tabungan/create', [
            'nasabahQ' => $search,
            ...$this->service->creationContext($search, $customerId),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'nasabah_id' => ['required', 'string', 'max:10'],
            'kode_produk' => ['nullable', 'string', 'max:5'],
            'kode_integrasi' => ['nullable', 'string', 'max:3'],
            'setoran_awal' => ['nullable', 'numeric', 'min:0'],
            'adm' => ['nullable', 'numeric', 'min:0'],
            'kuitansi' => ['nullable', 'string', 'max:20'],
            'request_id' => ['nullable', 'string', 'max:64'],
        ]);

        $userId = $this->legacyUserId();
        $initialDeposit = round((float) ($data['setoran_awal'] ?? 0), 2);

        try {
            $audit = $this->audit->start('tabungan.buka', $data, $userId);
        } catch (BtmException $e) {
            return back()->withErrors(['btm' => $e->getMessage()])->withInput();
        }

        try {
            $rek = $this->service->open(
                $data['nasabah_id'],
                $initialDeposit,
                date('Y-m-d'),
                $userId,
                $data['kode_produk'] ?? null,
                null,
                $data['kode_integrasi'] ?? null,
                (float) ($data['adm'] ?? 0),
                $data['kuitansi'] ?? null,
            );
        } catch (BtmException $e) {
            $this->audit->fail($audit, $e);

            return back()->withErrors(['btm' => $e->getMessage()])->withInput();
        } catch (Throwable $e) {
            $this->audit->fail($audit, $e);

            throw $e;
        }

        $openingDeposit = $initialDeposit > 0
            ? $this->service->openingDepositTransaction($rek->no_rekening)
            : null;

        $this->audit->success($audit, $rek, $openingDeposit !== null
            ? [
                'tabtrans_id' => $openingDeposit->tabtrans_id,
                'nominal' => $initialDeposit,
                'adm' => round((float) ($openingDeposit->adm_penutupan ?? 0), 2),
                'kuitansi' => $openingDeposit->kuitansi,
            ]
            : [
                'nominal' => 0,
                'adm' => 0,
                'kuitansi' => null,
            ]);

        if ($openingDeposit !== null) {
            $receiptNumber = $this->receiptNumber($openingDeposit->kuitansi, (int) $openingDeposit->tabtrans_id);
            Inertia::flash('toast', ['type' => 'success', 'message' => "Rekening tabungan {$rek->no_rekening} berhasil dibuka. Kuitansi {$receiptNumber}."]);
            Inertia::flash('receipt', [
                'modul' => 'tab',
                'id' => $openingDeposit->tabtrans_id,
                'confirm' => true,
                'confirmMessage' => "Cetak kuitansi {$receiptNumber} untuk rekening {$rek->no_rekening}?",
            ]);
        } else {
            Inertia::flash('toast', ['type' => 'success', 'message' => "Rekening tabungan {$rek->no_rekening} berhasil dibuka."]);
        }

        return redirect()->route('tabungan.show', $rek->no_rekening);
    }

    public function show(Request $request, string $noRekening): Response|RedirectResponse
    {
        $request->validate([
            'dari' => ['nullable', 'date'],
            'sampai' => ['nullable', 'date'],
        ]);

        $dari = trim((string) $request->query('dari', ''));
        $sampai = trim((string) $request->query('sampai', ''));

        try {
            $data = $this->service->detail(
                $noRekening,
                $dari !== '' ? $dari : date('Y-01-01'),
                $sampai !== '' ? $sampai : date('Y-m-d'),
            );
        } catch (BtmException $e) {
            return back()->withErrors(['btm' => $e->getMessage()]);
        }

        return Inertia::render('tabungan/show', $data);
    }

    public function accounts(Request $request, string $noRekening): JsonResponse
    {
        $data = $request->validate([
            'q' => ['required', 'string', 'min:3', 'max:100'],
        ]);

        return response()->json([
            'items' => $this->service->searchActiveAccounts($data['q'], $noRekening),
        ]);
    }

    public function koran(Request $request, string $noRekening): HttpResponse|RedirectResponse
    {
        $request->validate([
            'tgl_awal' => ['nullable', 'date'],
            'tgl_akhir' => ['nullable', 'date'],
        ]);

        try {
            $statement = $this->service->statement(
                $noRekening,
                $request->query('tgl_awal'),
                $request->query('tgl_akhir'),
            );
            $pdf = app(SavingsStatementPdf::class)->generate($statement, (string) auth()->user()?->name);
        } catch (BtmException $e) {
            return back()->withErrors(['btm' => $e->getMessage()]);
        }

        $filename = 'REK-KORAN-'.preg_replace('/[^A-Za-z0-9._-]+/', '-', $noRekening).'.pdf';

        return response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.$filename.'"',
        ]);
    }

    public function deposit(Request $request, string $noRekening): RedirectResponse
    {
        $data = $request->validate($this->transactionRules());

        $userId = $this->legacyUserId();

        try {
            $audit = $this->audit->start(
                'tabungan.setoran',
                [...$data, 'no_rekening' => $noRekening],
                $userId,
                $noRekening,
            );
        } catch (BtmException $e) {
            return back()->withErrors(['btm' => $e->getMessage()])->withInput();
        }

        try {
            $trx = $this->service->depositCash(
                $noRekening,
                (float) $data['nominal'],
                date('Y-m-d'),
                $userId,
                null,
                (float) ($data['adm'] ?? 0),
                $data['kuitansi'] ?? null,
            );
        } catch (BtmException $e) {
            $this->audit->fail($audit, $e);

            return back()->withErrors(['btm' => $e->getMessage()])->withInput();
        } catch (Throwable $e) {
            $this->audit->fail($audit, $e);

            throw $e;
        }

        $this->audit->success($audit, $trx);

        Inertia::flash('toast', ['type' => 'success', 'message' => "Setoran berhasil. Kuitansi {$this->receiptNumber($trx->kuitansi, (int) $trx->tabtrans_id)}."]);
        Inertia::flash('receipt', ['modul' => 'tab', 'id' => $trx->tabtrans_id]);

        return redirect()->route('tabungan.show', $noRekening);
    }

    public function withdrawal(Request $request, string $noRekening): RedirectResponse
    {
        $data = $request->validate($this->transactionRules());

        $userId = $this->legacyUserId();

        try {
            $audit = $this->audit->start(
                'tabungan.tarikan',
                [...$data, 'no_rekening' => $noRekening],
                $userId,
                $noRekening,
            );
        } catch (BtmException $e) {
            return back()->withErrors(['btm' => $e->getMessage()])->withInput();
        }

        try {
            $trx = $this->service->withdrawCash(
                $noRekening,
                (float) $data['nominal'],
                date('Y-m-d'),
                $userId,
                null,
                (float) ($data['adm'] ?? 0),
                $data['kuitansi'] ?? null,
            );
        } catch (BtmException $e) {
            $this->audit->fail($audit, $e);

            return back()->withErrors(['btm' => $e->getMessage()])->withInput();
        } catch (Throwable $e) {
            $this->audit->fail($audit, $e);

            throw $e;
        }

        $this->audit->success($audit, $trx);

        Inertia::flash('toast', ['type' => 'success', 'message' => "Penarikan berhasil. Kuitansi {$this->receiptNumber($trx->kuitansi, (int) $trx->tabtrans_id)}."]);
        Inertia::flash('receipt', ['modul' => 'tab', 'id' => $trx->tabtrans_id]);

        return redirect()->route('tabungan.show', $noRekening);
    }

    public function transfer(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'dari_rekening' => ['required', 'string', 'max:20'],
            'ke_rekening' => ['required', 'string', 'max:20'],
            'nominal' => ['required', 'numeric', 'gt:0'],
            'adm' => ['nullable', 'numeric', 'min:0'],
            'kuitansi_keluar' => ['nullable', 'string', 'max:20'],
            'kuitansi_masuk' => ['nullable', 'string', 'max:20'],
            'request_id' => ['nullable', 'string', 'max:64'],
        ]);

        $userId = $this->legacyUserId();

        try {
            $audit = $this->audit->start(
                'tabungan.transfer',
                $data,
                $userId,
                $data['dari_rekening'],
                $data['ke_rekening'],
            );
        } catch (BtmException $e) {
            return back()->withErrors(['btm' => $e->getMessage()])->withInput();
        }

        try {
            $hasil = $this->service->transfer(
                $data['dari_rekening'],
                $data['ke_rekening'],
                (float) $data['nominal'],
                date('Y-m-d'),
                $userId,
                null,
                (float) ($data['adm'] ?? 0),
                $data['kuitansi_keluar'] ?? null,
                $data['kuitansi_masuk'] ?? null,
            );
        } catch (BtmException $e) {
            $this->audit->fail($audit, $e);

            return back()->withErrors(['btm' => $e->getMessage()])->withInput();
        } catch (Throwable $e) {
            $this->audit->fail($audit, $e);

            throw $e;
        }

        $this->audit->success($audit, $hasil);

        Inertia::flash('toast', ['type' => 'success', 'message' => "Transfer berhasil. Kuitansi keluar {$this->receiptNumber($hasil['keluar']->kuitansi, (int) $hasil['keluar']->tabtrans_id)}, masuk {$this->receiptNumber($hasil['masuk']->kuitansi, (int) $hasil['masuk']->tabtrans_id)}."]);
        Inertia::flash('receipt', ['modul' => 'tab', 'id' => $hasil['keluar']->tabtrans_id]);

        return redirect()->route('tabungan.show', $data['dari_rekening']);
    }

    private function receiptNumber(?string $kuitansi, int $tabtransId): string
    {
        $kuitansi = trim((string) $kuitansi);

        return $kuitansi !== '' ? $kuitansi : 'K-'.$tabtransId;
    }

    /**
     * @return array<string, list<string>>
     */
    private function transactionRules(): array
    {
        return [
            'nominal' => ['required', 'numeric', 'gt:0'],
            'adm' => ['nullable', 'numeric', 'min:0'],
            'kuitansi' => ['nullable', 'string', 'max:20'],
            'request_id' => ['nullable', 'string', 'max:64'],
        ];
    }

    private function legacyUserId(): int
    {
        $legacyId = auth()->user()?->legacy_user_id;

        if ($legacyId === null) {
            abort(403, 'Akun belum dipetakan ke user legacy IBS (legacy_user_id).');
        }

        return (int) $legacyId;
    }
}
