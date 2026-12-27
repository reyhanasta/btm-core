<?php

namespace App\Http\Controllers;

use App\Exceptions\BtmException;
use App\Services\AccountingPeriodService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AccountingPeriodController extends Controller
{
    public function __construct(private readonly AccountingPeriodService $service) {}

    public function edit(): Response
    {
        return Inertia::render('gl/tutup-buku', $this->service->status());
    }

    public function close(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'tanggal' => ['required', 'date_format:Y-m-d'],
        ]);

        try {
            $result = $this->service->close($data['tanggal'], $this->legacyUserId());
        } catch (BtmException $e) {
            return back()->withErrors(['btm' => $e->getMessage()])->withInput();
        }

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => "Tutup buku per {$data['tanggal']} berhasil. Jurnal CLS #{$result['master_id']} diposting.",
        ]);

        return redirect()->route('accounting.period.edit');
    }

    public function lock(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'tanggal' => ['required', 'date_format:Y-m-d'],
        ]);

        try {
            $this->service->lock($data['tanggal'], $this->legacyUserId());
        } catch (BtmException $e) {
            return back()->withErrors(['btm' => $e->getMessage()])->withInput();
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => "Periode dikunci sampai {$data['tanggal']}."]);

        return redirect()->route('accounting.period.edit');
    }

    private function legacyUserId(): int
    {
        return (int) (auth()->user()?->legacy_user_id ?? 1);
    }
}
