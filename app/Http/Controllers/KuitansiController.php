<?php

namespace App\Http\Controllers;

use App\Services\ReceiptService;
use Inertia\Inertia;
use Inertia\Response;

class KuitansiController extends Controller
{
    public function __construct(private readonly ReceiptService $service) {}

    public function show(string $modul, int $id): Response
    {
        return Inertia::render('kuitansi/show', $this->service->receipt($modul, $id));
    }
}
