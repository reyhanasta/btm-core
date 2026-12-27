<?php

namespace App\Http\Controllers;

use App\Services\ActivityLogService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ActivityLogController extends Controller
{
    public function __construct(private readonly ActivityLogService $service) {}

    public function index(Request $request): Response
    {
        /** @var array{q?: string|null, log_name?: string|null, event?: string|null, from?: string|null, to?: string|null} $validated */
        $validated = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'log_name' => ['nullable', 'string', 'max:50'],
            'event' => ['nullable', 'string', 'max:100'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
        ]);

        $filters = [
            'q' => trim((string) ($validated['q'] ?? '')),
            'log_name' => trim((string) ($validated['log_name'] ?? '')),
            'event' => trim((string) ($validated['event'] ?? '')),
            'from' => trim((string) ($validated['from'] ?? '')),
            'to' => trim((string) ($validated['to'] ?? '')),
        ];

        return Inertia::render('activity-logs/index', [
            'items' => $this->service->paginate($filters),
            'filters' => $filters,
            'logNames' => $this->service->logNames(),
            'events' => $this->service->events(),
        ]);
    }
}
