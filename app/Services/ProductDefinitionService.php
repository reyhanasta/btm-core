<?php

namespace App\Services;

use App\Exceptions\BtmException;
use App\Legacy\LegacyLock;
use App\Models\KreIntegrasi;
use App\Models\KreProduk;
use App\Models\LegacyModel;
use App\Models\Perkiraan;
use App\Models\TabIntegrasi;
use App\Models\TabProduk;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Definisi produk & integrasi COA (tab_produk, tab_integrasi, kre_produk, kre_integrasi).
 * Hanya kolom inti (default produk + pemetaan akun perkiraan) yang dapat diubah;
 * kolom temp/internal legacy tidak disentuh.
 */
class ProductDefinitionService
{
    /** @var array<string, array{label: string, model: class-string<LegacyModel>, table: string, pk: string, pkLabel: string, pkMax: int, desc: string, lock: list<string>, summary: list<string>, fields: array<string, array{label: string, type: string, max?: int}>}> */
    private const TYPES = [
        'tab-produk' => [
            'label' => 'Produk Tabungan',
            'model' => TabProduk::class,
            'table' => 'tab_produk',
            'pk' => 'kode_produk',
            'pkLabel' => 'Kode Produk',
            'pkMax' => 3,
            'desc' => 'deskripsi_produk',
            'lock' => ['tab_produk', 'tabung'],
            'summary' => ['kode_perk_hutang_pokok', 'kode_perk_kas', 'kode_perk_pend_adm'],
            'fields' => [
                'suku_bunga_default' => ['label' => 'Suku Bunga Default (%)', 'type' => 'number'],
                'pph_default' => ['label' => 'PPH Default (%)', 'type' => 'number'],
                'setoran_minimum_default' => ['label' => 'Setoran Minimum Default', 'type' => 'number'],
                'saldo_minimum_default' => ['label' => 'Saldo Minimum Default', 'type' => 'number'],
                'saldo_min_bunga' => ['label' => 'Saldo Minimal Dapat Bunga', 'type' => 'number'],
                'adm_per_bulan' => ['label' => 'ADM Per Bulan', 'type' => 'number'],
                'type_bunga' => ['label' => 'Type Bunga', 'type' => 'text', 'max' => 35],
                'kode_perk_hutang_pokok' => ['label' => 'Kode Perk Hutang Pokok', 'type' => 'coa'],
                'kode_perk_hutang_bunga' => ['label' => 'Kode Perk Hutang Bunga', 'type' => 'coa'],
                'kode_perk_biaya_bunga' => ['label' => 'Kode Perk Biaya Bunga', 'type' => 'coa'],
                'kode_perk_pajak_bunga' => ['label' => 'Kode Perk Pajak Bunga', 'type' => 'coa'],
                'kode_perk_pend_adm' => ['label' => 'Kode Perk Pendapatan ADM', 'type' => 'coa'],
                'kode_perk_pend_penutupan' => ['label' => 'Kode Perk Pend. Penutupan', 'type' => 'coa'],
                'kode_perk_kas' => ['label' => 'Kode Perk Kas', 'type' => 'coa'],
            ],
        ],
        'tab-integrasi' => [
            'label' => 'Integrasi Tabungan (COA)',
            'model' => TabIntegrasi::class,
            'table' => 'tab_integrasi',
            'pk' => 'kode_integrasi',
            'pkLabel' => 'Kode Integrasi',
            'pkMax' => 3,
            'desc' => 'deskripsi_integrasi',
            'lock' => ['tab_integrasi', 'tabung'],
            'summary' => ['kode_perk_hutang_pokok', 'kode_perk_kas', 'kode_perk_pend_adm'],
            'fields' => [
                'suku_bunga_default' => ['label' => 'Suku Bunga Default (%)', 'type' => 'number'],
                'pph_default' => ['label' => 'PPH Default (%)', 'type' => 'number'],
                'setoran_minimum_default' => ['label' => 'Setoran Minimum Default', 'type' => 'number'],
                'saldo_minimum_default' => ['label' => 'Saldo Minimum Default', 'type' => 'number'],
                'saldo_min_bunga' => ['label' => 'Saldo Minimal Dapat Bunga', 'type' => 'number'],
                'adm_per_bulan' => ['label' => 'ADM Per Bulan', 'type' => 'number'],
                'type_bunga' => ['label' => 'Type Bunga', 'type' => 'text', 'max' => 35],
                'kode_kantor' => ['label' => 'Kode Kantor', 'type' => 'text', 'max' => 4],
                'kode_perk_hutang_pokok' => ['label' => 'Kode Perk Hutang Pokok', 'type' => 'coa'],
                'kode_perk_hutang_bunga' => ['label' => 'Kode Perk Hutang Bunga', 'type' => 'coa'],
                'kode_perk_biaya_bunga' => ['label' => 'Kode Perk Biaya Bunga', 'type' => 'coa'],
                'kode_perk_pajak_bunga' => ['label' => 'Kode Perk Pajak Bunga', 'type' => 'coa'],
                'kode_perk_pend_adm' => ['label' => 'Kode Perk Pendapatan ADM', 'type' => 'coa'],
                'kode_perk_pend_penutupan' => ['label' => 'Kode Perk Pend. Penutupan', 'type' => 'coa'],
                'kode_perk_kas' => ['label' => 'Kode Perk Kas', 'type' => 'coa'],
                'kode_perk_kewajiban_segera' => ['label' => 'Kode Perk Kewajiban Segera', 'type' => 'coa'],
                'kode_perk_insentif' => ['label' => 'Kode Perk Insentif', 'type' => 'coa'],
                'kode_perk_bunga_ks' => ['label' => 'Kode Perk Bunga KS', 'type' => 'coa'],
            ],
        ],
        'kre-produk' => [
            'label' => 'Produk Pembiayaan',
            'model' => KreProduk::class,
            'table' => 'kre_produk',
            'pk' => 'kode_produk',
            'pkLabel' => 'Kode Produk',
            'pkMax' => 5,
            'desc' => 'deskripsi_produk',
            'lock' => ['kre_produk', 'kredit'],
            'summary' => ['kode_perk_kredit', 'kode_perk_bunga', 'kode_perk_kas'],
            'fields' => [
                'type_kredit_default' => ['label' => 'Type Pembiayaan Default', 'type' => 'text', 'max' => 3],
                'kode_perk_kredit' => ['label' => 'Kode Perk Pembiayaan', 'type' => 'coa'],
                'kode_perk_provisi' => ['label' => 'Kode Perk Provisi', 'type' => 'coa'],
                'kode_perk_materai' => ['label' => 'Kode Perk Materai', 'type' => 'coa'],
                'kode_perk_notariel' => ['label' => 'Kode Perk Notariel', 'type' => 'coa'],
                'kode_perk_premi' => ['label' => 'Kode Perk Premi', 'type' => 'coa'],
                'kode_perk_adm_lainnya' => ['label' => 'Kode Perk ADM Lainnya', 'type' => 'coa'],
                'kode_perk_bunga' => ['label' => 'Kode Perk Bunga', 'type' => 'coa'],
                'kode_perk_denda' => ['label' => 'Kode Perk Denda', 'type' => 'coa'],
                'kode_perk_bunga_yad' => ['label' => 'Kode Perk Bunga YAD', 'type' => 'coa'],
                'kode_perk_biaya_bunga' => ['label' => 'Kode Perk Biaya Bunga', 'type' => 'coa'],
                'kode_perk_titipan_angsuran' => ['label' => 'Kode Perk Titipan Angsuran', 'type' => 'coa'],
                'kode_perk_ppap' => ['label' => 'Kode Perk PPAP', 'type' => 'coa'],
                'kode_perk_kas' => ['label' => 'Kode Perk Kas', 'type' => 'coa'],
            ],
        ],
        'kre-integrasi' => [
            'label' => 'Integrasi Pembiayaan (COA)',
            'model' => KreIntegrasi::class,
            'table' => 'kre_integrasi',
            'pk' => 'kode_integrasi',
            'pkLabel' => 'Kode Integrasi',
            'pkMax' => 5,
            'desc' => 'deskripsi_integrasi',
            'lock' => ['kre_integrasi', 'kredit'],
            'summary' => ['kode_perk_kredit', 'kode_perk_bunga', 'kode_perk_kas'],
            'fields' => [
                'type_kredit_default' => ['label' => 'Type Pembiayaan Default', 'type' => 'text', 'max' => 3],
                'kode_perk_kredit' => ['label' => 'Kode Perk Pembiayaan', 'type' => 'coa'],
                'kode_perk_provisi' => ['label' => 'Kode Perk Provisi', 'type' => 'coa'],
                'kode_perk_materai' => ['label' => 'Kode Perk Materai', 'type' => 'coa'],
                'kode_perk_notariel' => ['label' => 'Kode Perk Notariel', 'type' => 'coa'],
                'kode_perk_premi' => ['label' => 'Kode Perk Premi', 'type' => 'coa'],
                'kode_perk_adm_lainnya' => ['label' => 'Kode Perk ADM Lainnya', 'type' => 'coa'],
                'kode_perk_adm_angsuran' => ['label' => 'Kode Perk ADM Angsuran', 'type' => 'coa'],
                'kode_perk_bunga' => ['label' => 'Kode Perk Bunga', 'type' => 'coa'],
                'kode_perk_denda' => ['label' => 'Kode Perk Denda', 'type' => 'coa'],
                'kode_perk_bunga_yad' => ['label' => 'Kode Perk Bunga YAD', 'type' => 'coa'],
                'kode_perk_biaya_bunga' => ['label' => 'Kode Perk Biaya Bunga', 'type' => 'coa'],
                'kode_perk_titipan_angsuran' => ['label' => 'Kode Perk Titipan Angsuran', 'type' => 'coa'],
                'kode_perk_ppap' => ['label' => 'Kode Perk PPAP', 'type' => 'coa'],
                'kode_perk_kas' => ['label' => 'Kode Perk Kas', 'type' => 'coa'],
            ],
        ],
    ];

    /** @return list<string> */
    public function typeKeys(): array
    {
        return array_keys(self::TYPES);
    }

    /** @return array{key: string, label: string, pk: string, pkLabel: string, pkMax: int, desc: string, summary: list<string>, fields: list<array{name: string, label: string, type: string}>} */
    public function definition(string $type): array
    {
        $def = $this->mustType($type);

        return [
            'key' => $type,
            'label' => $def['label'],
            'pk' => $def['pk'],
            'pkLabel' => $def['pkLabel'],
            'pkMax' => $def['pkMax'],
            'desc' => $def['desc'],
            'summary' => $def['summary'],
            'fields' => array_values(collect($def['fields'])
                ->map(fn (array $field, string $name): array => [
                    'name' => $name,
                    'label' => $field['label'],
                    'type' => $field['type'],
                ])
                ->values()
                ->all()),
        ];
    }

    /** @return array<string, array<int, array<string, mixed>>> */
    public function listings(): array
    {
        $result = [];

        foreach (self::TYPES as $key => $def) {
            /** @var class-string<LegacyModel> $modelClass */
            $modelClass = $def['model'];
            $columns = array_merge([$def['pk'], $def['desc']], $def['summary']);

            $result[$key] = $modelClass::query()
                ->select($columns)
                ->orderBy($def['pk'])
                ->get()
                ->map(fn (LegacyModel $row): array => $row->only($columns))
                ->all();
        }

        return $result;
    }

    /** @return Collection<int, Perkiraan> */
    public function coaOptions(): Collection
    {
        return Perkiraan::query()
            ->orderBy('kode_perk')
            ->get(['kode_perk', 'nama_perk']);
    }

    public function findForEdit(string $type, string $key): LegacyModel
    {
        $def = $this->mustType($type);

        /** @var class-string<LegacyModel> $modelClass */
        $modelClass = $def['model'];
        $row = $modelClass::query()->where($def['pk'], $key)->first();

        if (! $row) {
            throw new BtmException("Data {$def['label']} {$key} tidak ditemukan.");
        }

        return $row;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(string $type, string $key, string $description, array $data): LegacyModel
    {
        $def = $this->mustType($type);
        $key = trim($key);

        return LegacyLock::run($def['lock'], function () use ($def, $key, $description, $data) {
            /** @var class-string<LegacyModel> $modelClass */
            $modelClass = $def['model'];
            $exists = $modelClass::query()->where($def['pk'], $key)->exists();
            if ($exists) {
                throw new BtmException("{$def['pkLabel']} {$key} sudah ada di {$def['label']}.");
            }

            $this->assertCoaExists($def, $data);

            $row = new $modelClass;
            $row->{$def['pk']} = $key;
            $row->{$def['desc']} = trim($description);
            $this->fill($row, $def, $data);
            $row->save();

            return $row->fresh();
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(string $type, string $key, string $description, array $data): LegacyModel
    {
        $def = $this->mustType($type);

        // Trigger *_after_upd_tr memperbarui rekening saat kode berubah; kode kunci tidak diubah di web.
        return LegacyLock::run($def['lock'], function () use ($type, $def, $key, $description, $data) {
            $row = $this->findForEdit($type, $key);

            $this->assertCoaExists($def, $data);

            $row->{$def['desc']} = trim($description);
            $this->fill($row, $def, $data);
            $row->save();

            return $row->fresh();
        });
    }

    /** @return array<string, mixed> */
    public function validationRules(string $type): array
    {
        $def = $this->mustType($type);
        $rules = [
            $def['desc'] => ['required', 'string', 'max:40'],
        ];

        foreach ($def['fields'] as $name => $field) {
            $rules[$name] = match ($field['type']) {
                'number' => ['nullable', 'numeric', 'min:0'],
                'coa' => ['nullable', 'string', 'max:20'],
                default => ['nullable', 'string', 'max:'.($field['max'] ?? 40)],
            };
        }

        return $rules;
    }

    /** @return array{label: string, model: class-string<LegacyModel>, table: string, pk: string, pkLabel: string, pkMax: int, desc: string, lock: list<string>, summary: list<string>, fields: array<string, array{label: string, type: string, max?: int}>} */
    private function mustType(string $type): array
    {
        if (! isset(self::TYPES[$type])) {
            throw new BtmException('Jenis definisi produk tidak dikenal.');
        }

        return self::TYPES[$type];
    }

    /**
     * @param  array{label: string, model: class-string<LegacyModel>, table: string, pk: string, pkLabel: string, pkMax: int, desc: string, lock: list<string>, summary: list<string>, fields: array<string, array{label: string, type: string, max?: int}>}  $def
     * @param  array<string, mixed>  $data
     */
    private function assertCoaExists(array $def, array $data): void
    {
        $codes = collect($def['fields'])
            ->keys()
            ->filter(fn (string $name): bool => $def['fields'][$name]['type'] === 'coa')
            ->map(fn (string $name): ?string => isset($data[$name]) && trim((string) $data[$name]) !== '' ? trim((string) $data[$name]) : null)
            ->filter()
            ->unique()
            ->values();

        if ($codes->isEmpty()) {
            return;
        }

        $existing = DB::connection('legacy')
            ->table('perkiraan')
            ->whereIn('kode_perk', $codes->all())
            ->pluck('kode_perk')
            ->map(fn ($code): string => trim((string) $code))
            ->all();

        $missing = $codes->filter(fn (string $code): bool => ! in_array($code, $existing, true))->values();
        if ($missing->isNotEmpty()) {
            throw new BtmException('Kode perkiraan tidak ditemukan di COA: '.$missing->implode(', ').'.');
        }
    }

    /**
     * @param  array{label: string, model: class-string<LegacyModel>, table: string, pk: string, pkLabel: string, pkMax: int, desc: string, lock: list<string>, summary: list<string>, fields: array<string, array{label: string, type: string, max?: int}>}  $def
     * @param  array<string, mixed>  $data
     */
    private function fill(LegacyModel $row, array $def, array $data): void
    {
        foreach (array_keys($def['fields']) as $name) {
            if (! array_key_exists($name, $data)) {
                continue;
            }

            $value = $data[$name];
            $row->{$name} = ($value === '' || $value === null) ? null : $value;
        }
    }
}
