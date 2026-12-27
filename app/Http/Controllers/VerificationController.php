<?php

namespace App\Http\Controllers;

use App\Exceptions\BtmException;
use App\Services\VerificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class VerificationController extends Controller
{
    public function __construct(private readonly VerificationService $service) {}

    public function index(Request $request): Response
    {
        $search = trim((string) $request->query('q', ''));

        return Inertia::render('verification/index', [
            'nasabah' => $this->service->pendingNasabah($search),
            'tabungan' => $this->service->pendingTabungan($search),
            'kredit' => $this->service->pendingKredit($search),
            'filters' => ['q' => $search],
        ]);
    }

    public function verifyNasabah(string $nasabah): RedirectResponse
    {
        try {
            $row = $this->service->verifyNasabah($nasabah, $this->legacyUserId());
        } catch (BtmException $e) {
            return $this->failed($e);
        }

        return $this->succeeded("Nasabah {$row->nasabah_id} berhasil diverifikasi.");
    }

    public function verifyTabungan(string $noRekening): RedirectResponse
    {
        try {
            $row = $this->service->verifyTabungan($noRekening, $this->legacyUserId());
        } catch (BtmException $e) {
            return $this->failed($e);
        }

        return $this->succeeded("Rekening tabungan {$row->no_rekening} berhasil diverifikasi.");
    }

    public function verifyKredit(string $noRekening): RedirectResponse
    {
        try {
            $row = $this->service->verifyKredit($noRekening, $this->legacyUserId());
        } catch (BtmException $e) {
            return $this->failed($e);
        }

        return $this->succeeded("Rekening pembiayaan {$row->no_rekening} berhasil diverifikasi.");
    }

    private function legacyUserId(): int
    {
        $legacyId = auth()->user()?->legacy_user_id;

        if ($legacyId === null) {
            abort(403, 'Akun belum dipetakan ke user legacy IBS (legacy_user_id).');
        }

        return (int) $legacyId;
    }

    private function succeeded(string $message): RedirectResponse
    {
        Inertia::flash('toast', ['type' => 'success', 'message' => $message]);

        return back();
    }

    private function failed(BtmException $e): RedirectResponse
    {
        Inertia::flash('toast', ['type' => 'error', 'message' => $e->getMessage()]);

        return back();
    }
}
