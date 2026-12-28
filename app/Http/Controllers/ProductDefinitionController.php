<?php

namespace App\Http\Controllers;

use App\Exceptions\BtmException;
use App\Services\ProductDefinitionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ProductDefinitionController extends Controller
{
    public function __construct(private readonly ProductDefinitionService $service) {}

    public function index(): Response
    {
        $types = collect($this->service->typeKeys())
            ->map(fn (string $key): array => $this->service->definition($key))
            ->values();

        return Inertia::render('master/products', [
            'types' => $types,
            'listings' => $this->service->listings(),
            'coa' => $this->service->coaOptions()
                ->map(fn ($row): array => ['kode_perk' => (string) $row->kode_perk, 'nama_perk' => (string) $row->nama_perk])
                ->values(),
        ]);
    }

    public function create(string $type): Response
    {
        return Inertia::render('master/product-form', [
            'definition' => $this->service->definition($type),
            'values' => null,
            'coa' => $this->coaProps(),
        ]);
    }

    public function store(Request $request, string $type): RedirectResponse
    {
        $definition = $this->service->definition($type);
        $rules = $this->service->validationRules($type) + [
            $definition['pk'] => ['required', 'string', 'max:'.$definition['pkMax'], 'regex:/^[A-Za-z0-9]+$/'],
        ];
        $data = $request->validate($rules, [
            $definition['pk'].'.regex' => "{$definition['pkLabel']} hanya boleh berisi huruf dan angka.",
        ]);

        try {
            $row = $this->service->create(
                $type,
                (string) $data[$definition['pk']],
                (string) $data[$definition['desc']],
                $data,
            );
        } catch (BtmException $e) {
            return back()->withErrors(['btm' => $e->getMessage()])->withInput();
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => "{$definition['label']} {$row->{$definition['pk']}} berhasil dibuat."]);

        return redirect()->route('master.products');
    }

    public function edit(string $type, string $key): Response
    {
        try {
            $row = $this->service->findForEdit($type, $key);
        } catch (BtmException) {
            abort(404);
        }

        return Inertia::render('master/product-form', [
            'definition' => $this->service->definition($type),
            'values' => $row->only(array_merge(
                [$this->service->definition($type)['pk'], $this->service->definition($type)['desc']],
                collect($this->service->definition($type)['fields'])->pluck('name')->all(),
            )),
            'coa' => $this->coaProps(),
        ]);
    }

    public function update(Request $request, string $type, string $key): RedirectResponse
    {
        $definition = $this->service->definition($type);
        $data = $request->validate($this->service->validationRules($type));

        try {
            $this->service->update($type, $key, (string) $data[$definition['desc']], $data);
        } catch (BtmException $e) {
            return back()->withErrors(['btm' => $e->getMessage()])->withInput();
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => "{$definition['label']} {$key} berhasil diperbarui."]);

        return redirect()->route('master.products');
    }

    /** @return list<array{kode_perk: string, nama_perk: string}> */
    private function coaProps(): array
    {
        return array_values($this->service->coaOptions()
            ->map(fn ($row): array => ['kode_perk' => (string) $row->kode_perk, 'nama_perk' => (string) $row->nama_perk])
            ->values()
            ->all());
    }
}
