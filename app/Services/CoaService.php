<?php

namespace App\Services;

use App\Exceptions\BtmException;
use App\Legacy\LegacyLock;
use App\Models\Perkiraan;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

/**
 * Manajemen Chart of Accounts legacy (tabel perkiraan).
 * Hierarki mengikuti konvensi IBS: level 0 (1 digit), 1 (3 digit), 2 (5 digit), 3 (7 digit).
 */
class CoaService
{
    /** @var list<string> */
    public const TYPES = [
        'HARTA', 'KEWAJIBAN', 'MODAL', 'PENDAPATAN', 'BIAYA', 'PAJAK', 'LABA RUGI', 'ADMINISTRATIF',
    ];

    /** @var array<int, int> */
    private const CODE_LENGTHS = [0 => 1, 1 => 3, 2 => 5, 3 => 7];

    /** @return Collection<int, Perkiraan> */
    public function list(string $search = ''): Collection
    {
        return Perkiraan::query()
            ->select([
                'kode_perk', 'nama_perk', 'kode_induk', 'level_perk', 'type_perk',
                'g_or_d', 'd_or_k', 'is_bank', 'saldo_awal', 'saldo_debet', 'saldo_kredit', 'saldo_akhir',
            ])
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($where) use ($search) {
                    $where->where('kode_perk', 'like', "%{$search}%")
                        ->orWhere('nama_perk', 'like', "%{$search}%");
                });
            })
            ->orderBy('kode_perk')
            ->get();
    }

    /** @return Collection<int, Perkiraan> */
    public function parentOptions(): Collection
    {
        return Perkiraan::query()
            ->where('level_perk', '<', 3)
            ->orderBy('kode_perk')
            ->get(['kode_perk', 'nama_perk', 'level_perk', 'id_perk']);
    }

    public function find(string $kodePerk): Perkiraan
    {
        $row = Perkiraan::query()->where('kode_perk', $kodePerk)->first();

        if (! $row) {
            throw new BtmException("Akun perkiraan {$kodePerk} tidak ditemukan.");
        }

        return $row;
    }

    /** @return array<string, mixed> */
    public function rules(bool $creating): array
    {
        $rules = [
            'nama_perk' => ['required', 'string', 'max:50'],
            'type_perk' => ['required', 'string', Rule::in(self::TYPES)],
            'g_or_d' => ['required', 'in:G,D'],
            'd_or_k' => ['required', 'in:D,K'],
            'is_bank' => ['nullable', 'boolean'],
        ];

        if ($creating) {
            $rules['kode_perk'] = ['required', 'string', 'max:20', 'regex:/^[A-Za-z0-9]+$/'];
            $rules['kode_induk'] = ['nullable', 'string', 'max:20'];
        }

        return $rules;
    }

    /**
     * @param  array<string, mixed>  $in
     */
    public function create(array $in): Perkiraan
    {
        $kode = trim((string) ($in['kode_perk'] ?? ''));
        $parentCode = trim((string) ($in['kode_induk'] ?? ''));
        $parentCode = $parentCode === '' ? '0' : $parentCode;

        return LegacyLock::run(['perkiraan'], function () use ($kode, $parentCode, $in) {
            if ($kode === '' || $kode === '0') {
                throw new BtmException('Kode perkiraan tidak boleh kosong atau 0.');
            }
            if (Perkiraan::query()->where('kode_perk', $kode)->exists()) {
                throw new BtmException("Kode perkiraan {$kode} sudah ada.");
            }

            $parent = null;
            if ($parentCode !== '0') {
                $parent = Perkiraan::query()->where('kode_perk', $parentCode)->first();
                if (! $parent) {
                    throw new BtmException("Akun induk {$parentCode} tidak ditemukan.");
                }
            }

            $level = $parent ? (int) $parent->level_perk + 1 : 0;
            if (! isset(self::CODE_LENGTHS[$level])) {
                throw new BtmException('Kedalaman akun perkiraan maksimal 4 tingkat (level 0–3).');
            }

            $expectedLength = self::CODE_LENGTHS[$level];
            if (strlen($kode) !== $expectedLength) {
                throw new BtmException("Kode perkiraan level {$level} harus {$expectedLength} karakter.");
            }
            if ($parent && ! str_starts_with($kode, (string) $parent->kode_perk)) {
                throw new BtmException("Kode perkiraan {$kode} harus diawali kode induk {$parent->kode_perk}.");
            }

            $maxId = (int) DB::connection('legacy')->table('perkiraan')->max('id_perk');
            $newId = max($maxId + 1, 1000000);

            $row = new Perkiraan;
            $row->kode_perk = $kode;
            $row->nama_perk = trim((string) $in['nama_perk']);
            $row->kode_induk = $parentCode;
            $row->level_perk = $level;
            $row->type_perk = (string) $in['type_perk'];
            $row->g_or_d = (string) $in['g_or_d'];
            $row->d_or_k = (string) $in['d_or_k'];
            $row->is_bank = ! empty($in['is_bank']) ? 'T' : 'F';
            $row->just_a_trigger = '0';
            $row->saldo_awal = 0;
            $row->saldo_debet = 0;
            $row->saldo_kredit = 0;
            $row->saldo_akhir = 0;
            $row->id_perk = $newId;
            $row->id_induk = $parent ? (int) $parent->id_perk : 0;
            $row->save();

            return $row->fresh();
        });
    }

    /**
     * @param  array<string, mixed>  $in
     */
    public function update(string $kodePerk, array $in): Perkiraan
    {
        return LegacyLock::run(['perkiraan'], function () use ($kodePerk, $in) {
            $row = $this->find($kodePerk);
            $hasChildren = Perkiraan::query()->where('kode_induk', $kodePerk)->exists();
            $hasMutations = abs((float) $row->saldo_awal) > 0.005
                || abs((float) $row->saldo_debet) > 0.005
                || abs((float) $row->saldo_kredit) > 0.005
                || abs((float) $row->saldo_akhir) > 0.005;

            $newType = (string) $in['type_perk'];
            if ($newType !== (string) $row->type_perk && $hasMutations) {
                throw new BtmException("Tipe akun {$kodePerk} tidak dapat diubah karena sudah memiliki mutasi/saldo.");
            }

            $newGroupOrDetail = (string) $in['g_or_d'];
            $oldGroupOrDetail = strtoupper(trim((string) $row->g_or_d));
            if ($newGroupOrDetail === 'D' && $oldGroupOrDetail !== 'D' && $hasChildren) {
                throw new BtmException("Akun {$kodePerk} masih memiliki sub-akun sehingga harus tetap berupa grup.");
            }
            if ($newGroupOrDetail === 'G' && ! $hasChildren) {
                $hasTransactions = DB::connection('legacy')
                    ->table('transaksi_detail')
                    ->where('kode_perk', $kodePerk)
                    ->exists();

                if ($hasTransactions || $hasMutations) {
                    throw new BtmException("Akun {$kodePerk} sudah memiliki mutasi/saldo; tidak dapat dijadikan akun grup.");
                }
            }

            $row->nama_perk = trim((string) $in['nama_perk']);
            $row->type_perk = $newType;
            $row->g_or_d = $newGroupOrDetail;
            $row->d_or_k = (string) $in['d_or_k'];
            $row->is_bank = ! empty($in['is_bank']) ? 'T' : 'F';
            $row->save();

            return $row->fresh();
        });
    }

    public function delete(string $kodePerk): void
    {
        // Trigger perkiraan_before_del_tr membaca transaksi_detail; pengecekan mapping membaca tabel produk/integrasi.
        LegacyLock::run(['perkiraan', 'transaksi_detail', 'tab_produk', 'tab_integrasi', 'kre_produk', 'kre_integrasi'], function () use ($kodePerk) {
            $row = $this->find($kodePerk);
            $conn = DB::connection('legacy');

            if (Perkiraan::query()->where('kode_induk', $kodePerk)->exists()) {
                throw new BtmException("Akun {$kodePerk} masih memiliki sub-akun dan tidak dapat dihapus.");
            }

            if ($conn->table('transaksi_detail')->where('kode_perk', $kodePerk)->exists()) {
                throw new BtmException("Akun {$kodePerk} sudah digunakan transaksi dan tidak dapat dihapus.");
            }

            foreach (['tab_produk', 'tab_integrasi', 'kre_produk', 'kre_integrasi'] as $table) {
                $columns = collect(Schema::connection('legacy')->getColumnListing($table))
                    ->filter(fn (string $column): bool => str_starts_with(strtolower($column), 'kode_perk'))
                    ->values()
                    ->all();

                if ($columns === []) {
                    continue;
                }

                $used = $conn->table($table)
                    ->where(function ($query) use ($columns, $kodePerk) {
                        foreach ($columns as $index => $column) {
                            $index === 0
                                ? $query->where($column, $kodePerk)
                                : $query->orWhere($column, $kodePerk);
                        }
                    })
                    ->exists();

                if ($used) {
                    throw new BtmException("Akun {$kodePerk} masih dipakai pada definisi produk/integrasi ({$table}).");
                }
            }

            if (abs((float) $row->saldo_awal) > 0.005 || abs((float) $row->saldo_akhir) > 0.005) {
                throw new BtmException("Akun {$kodePerk} masih memiliki saldo dan tidak dapat dihapus.");
            }

            $row->delete();
        });
    }
}
