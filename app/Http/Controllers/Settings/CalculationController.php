<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Services\CalculationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Pengaturan perhitungan (master biaya) yang dipakai ulang, mis. oleh form SPP.
 */
class CalculationController extends Controller
{
    public function __construct(private readonly CalculationService $service) {}

    public function edit(): Response
    {
        return Inertia::render('settings/calculation', [
            'values' => $this->service->currentValues(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'biaya_adm' => ['required', 'numeric', 'min:0'],
            'biaya_provisi_percent' => ['required', 'numeric', 'min:0', 'max:100'],
            'biaya_materai' => ['required', 'numeric', 'min:0'],
            'fee_materai' => ['required', 'numeric', 'min:0'],
            'no_akad' => ['required', 'integer', 'min:0'],
        ]);

        $this->service->update([
            'biaya_adm' => (float) $data['biaya_adm'],
            'biaya_provisi_percent' => (float) $data['biaya_provisi_percent'],
            'biaya_materai' => (float) $data['biaya_materai'],
            'fee_materai' => (float) $data['fee_materai'],
            'no_akad' => (int) $data['no_akad'],
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Pengaturan perhitungan tersimpan.']);

        return redirect()->route('calculation.edit');
    }
}
