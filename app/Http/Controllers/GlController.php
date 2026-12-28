<?php

namespace App\Http\Controllers;

use App\Services\LedgerService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class GlController extends Controller
{
    public function __construct(private readonly LedgerService $service) {}

    public function trialBalance(): Response
    {
        return Inertia::render('gl/neraca-percobaan', [
            'rows' => $this->service->trialBalance(),
        ]);
    }

    public function generalLedger(Request $request): Response
    {
        [$from, $to] = $this->service->period(
            (string) $request->query('dari', ''),
            (string) $request->query('sampai', ''),
        );
        $accountCode = trim((string) $request->query('kode_perk', ''));

        return Inertia::render('gl/buku-besar', [
            ...$this->service->generalLedger($from, $to, $accountCode),
            'kode_perk' => $accountCode,
            'dari' => $from,
            'sampai' => $to,
        ]);
    }

    public function balanceSheet(): Response
    {
        return Inertia::render('gl/neraca', $this->service->balanceSheet());
    }

    public function incomeStatement(): Response
    {
        return Inertia::render('gl/laba-rugi', $this->service->incomeStatement());
    }

    public function journal(Request $request): Response
    {
        [$from, $to] = $this->service->period(
            (string) $request->query('dari', ''),
            (string) $request->query('sampai', ''),
        );

        return Inertia::render('gl/jurnal', [
            'masters' => $this->service->journal($from, $to),
            'dari' => $from,
            'sampai' => $to,
        ]);
    }
}
