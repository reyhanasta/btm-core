<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Settings\CalculationController;
use App\Models\Spp;
use App\Services\SppPdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Inertia\Inertia;
use Inertia\Response;

class SppController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('spp/index', [
            'spps' => Spp::query()->latest('id')->paginate(15),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('spp/create', [
            'defaultPembuat' => auth()->user()->name,
            'feeDefaults' => CalculationController::sppFeeDefaults(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'nama_pihak_1' => ['required', 'string', 'max:100'],
            'nama_pihak_2' => ['required', 'string', 'max:100'],
            'nama_pihak_3' => ['required', 'string', 'max:100'],
            'nama_pihak_4' => ['required', 'string', 'max:100'],
            'no_akad' => ['required', 'string', 'max:50'],
            'payment_type' => ['required', 'string', 'max:100'],
            'tanggal_pencairan' => ['required', 'date'],
            'plafon' => ['required', 'numeric', 'min:0'],
            'biaya_profisi' => ['required', 'numeric', 'min:0'],
            'biaya_adm' => ['required', 'numeric', 'min:0'],
            'biaya_materai' => ['required', 'numeric', 'min:0'],
            'fee_materai' => ['required', 'numeric', 'min:0'],
            'pendapatan_murabaah' => ['required', 'numeric', 'min:0'],
            'pembiayaan_murabaah' => ['required', 'numeric', 'min:0'],
        ]);

        $spp = Spp::create([
            ...$data,
            'user_id' => auth()->id(),
        ]);

        return redirect()->route('spp.show', $spp)->with('success', 'SPP tersimpan.');
    }

    public function show(Spp $spp): Response
    {
        return Inertia::render('spp/show', [
            'spp' => $spp,
        ]);
    }

    public function pdf(Spp $spp): HttpResponse
    {
        $filename = 'SPP-'.preg_replace('/[^A-Za-z0-9._-]+/', '-', (string) ($spp->no_akad ?: $spp->id)).'.pdf';

        return response(app(SppPdf::class)->generate($spp), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.$filename.'"',
        ]);
    }
}
