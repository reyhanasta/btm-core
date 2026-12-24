<?php

namespace App\Http\Controllers;

use App\Models\Spp;
use App\Services\AkadPdf;
use App\Services\BerkasPdf;
use App\Services\CalculationService;
use App\Services\SppPdf;
use App\Services\SppPihakService;
use App\Services\SppService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Inertia\Inertia;
use Inertia\Response;

class SppController extends Controller
{
    public function __construct(
        private readonly SppService $service,
        private readonly CalculationService $calculation,
        private readonly SppPihakService $pihak,
    ) {}

    public function index(Request $request): Response
    {
        $search = trim((string) $request->query('q', ''));

        return Inertia::render('spp/index', [
            'spps' => $this->service->paginate($search),
            'filters' => ['q' => $search],
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('spp/create', [
            'defaultPembuat' => auth()->user()->name,
            'feeDefaults' => $this->calculation->feeDefaults(),
            'defaultNoAkad' => $this->calculation->nextNoAkad(),
            'pihakDefaults' => $this->pihak->defaults(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'nama_pihak_1' => ['required', 'string', 'max:100'],
            'nama_pihak_2' => ['required', 'string', 'max:100'],
            'nama_pihak_3' => ['required', 'string', 'max:100'],
            'nama_pihak_4' => ['required', 'string', 'max:100'],
            'alamat_pihak_1' => ['required', 'string', 'max:255'],
            'ktp_pihak_1' => ['required', 'string', 'max:30'],
            'jaminan' => ['nullable', 'string', 'max:255'],
            'usaha' => ['nullable', 'string', 'max:100'],
            'product' => ['nullable', 'string', 'max:100'],
            'no_akad' => ['required', 'string', 'max:50', 'regex:/^[0-9]+$/'],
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

        $spp = $this->service->create($data, (int) auth()->id());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'SPP tersimpan.']);

        return redirect()->route('spp.show', $spp);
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

    public function akad(Spp $spp): HttpResponse
    {
        $filename = 'AKAD-'.preg_replace('/[^A-Za-z0-9._-]+/', '-', (string) ($spp->no_akad ?: $spp->id)).'.pdf';

        return response(app(AkadPdf::class)->generate($spp), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.$filename.'"',
        ]);
    }

    public function berkas(Spp $spp): HttpResponse
    {
        $filename = 'BERKAS-'.preg_replace('/[^A-Za-z0-9._-]+/', '-', (string) ($spp->no_akad ?: $spp->id)).'.pdf';

        return response(app(BerkasPdf::class)->generate($spp), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.$filename.'"',
        ]);
    }
}
