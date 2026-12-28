<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Services\SppPihakService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Pengaturan data pihak SPP (pemberi biaya, debitur, dibayarkan oleh)
 * yang dipakai sebagai nilai awal pada form SPP.
 */
class SppPihakController extends Controller
{
    public function __construct(private readonly SppPihakService $service) {}

    public function edit(): Response
    {
        return Inertia::render('settings/pihak', [
            'values' => $this->service->currentValues(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'pemberi_biaya' => ['nullable', 'string', 'max:100'],
            'dibayarkan_oleh' => ['nullable', 'string', 'max:100'],
            'dibuat_oleh' => ['nullable', 'string', 'max:100'],
        ]);

        $this->service->update([
            'pemberi_biaya' => (string) ($data['pemberi_biaya'] ?? ''),
            'dibayarkan_oleh' => (string) ($data['dibayarkan_oleh'] ?? ''),
            'dibuat_oleh' => (string) ($data['dibuat_oleh'] ?? ''),
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Pengaturan pihak SPP tersimpan.']);

        return redirect()->route('pihak.edit');
    }
}
