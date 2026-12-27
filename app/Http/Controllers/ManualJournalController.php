<?php

namespace App\Http\Controllers;

use App\Exceptions\BtmException;
use App\Legacy\IbsSettings;
use App\Services\ManualJournalService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ManualJournalController extends Controller
{
    public function __construct(
        private readonly ManualJournalService $service,
        private readonly IbsSettings $settings,
    ) {}

    public function create(): Response
    {
        return Inertia::render('gl/jurnal-create', [
            'akun' => $this->service->postableAccounts()
                ->map(fn ($row): array => [
                    'kode_perk' => (string) $row->kode_perk,
                    'nama_perk' => (string) $row->nama_perk,
                ])
                ->values(),
            'tanggal' => date('Y-m-d'),
            'lock_date' => $this->settings->transactionCutoffDate(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'tanggal' => ['required', 'date_format:Y-m-d'],
            'no_bukti' => ['nullable', 'string', 'max:20'],
            'uraian' => ['required', 'string', 'max:110'],
            'lines' => ['required', 'array', 'min:2', 'max:100'],
            'lines.*.kode_perk' => ['required', 'string', 'max:20'],
            'lines.*.debet' => ['nullable', 'numeric', 'min:0'],
            'lines.*.kredit' => ['nullable', 'numeric', 'min:0'],
        ]);

        try {
            $masterId = $this->service->post($data, $this->legacyUserId());
        } catch (BtmException $e) {
            return back()->withErrors(['btm' => $e->getMessage()])->withInput();
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => "Jurnal umum #{$masterId} berhasil diposting."]);

        return redirect()->route('gl.jurnal', [
            'dari' => $data['tanggal'],
            'sampai' => $data['tanggal'],
        ]);
    }

    private function legacyUserId(): int
    {
        return (int) (auth()->user()?->legacy_user_id ?? 1);
    }
}
