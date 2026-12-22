<?php

namespace App\Services;

use App\Models\Perkiraan;
use App\Support\LegacyText;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Query buku besar (GL): neraca percobaan, buku besar per akun, dan jurnal umum.
 */
class LedgerService
{
    /**
     * @return Collection<int, Perkiraan>
     */
    public function trialBalance(): Collection
    {
        return Perkiraan::query()
            ->orderBy('kode_perk')
            ->get([
                'kode_perk', 'nama_perk', 'kode_induk', 'level_perk', 'type_perk',
                'saldo_awal', 'saldo_debet', 'saldo_kredit', 'saldo_akhir',
            ]);
    }

    /**
     * @return array{0: string, 1: string}
     */
    public function period(?string $from, ?string $to): array
    {
        $from = (string) $from;
        $to = (string) $to;

        $isValidDate = fn (string $value): bool => (bool) preg_match('/^\d{4}-\d{2}-\d{2}$/', $value);

        return [
            $isValidDate($from) ? $from : date('Y-m-01'),
            $isValidDate($to) ? $to : date('Y-m-d'),
        ];
    }

    /**
     * @return array{akun: Collection<int, Perkiraan>, perkiraan: array<string, mixed>|null, rows: list<array<string, mixed>>}
     */
    public function generalLedger(string $from, string $to, string $accountCode): array
    {
        $accounts = Perkiraan::query()->orderBy('kode_perk')->get(['kode_perk', 'nama_perk']);
        $account = null;
        $rows = [];

        if ($accountCode !== '') {
            $accountRow = Perkiraan::query()->find($accountCode);

            if ($accountRow) {
                $account = [
                    'kode_perk' => $accountRow->kode_perk,
                    'nama_perk' => $accountRow->nama_perk,
                    'type_perk' => $accountRow->type_perk,
                    'saldo_akhir' => (float) $accountRow->saldo_akhir,
                ];

                $rawRows = DB::connection('legacy')
                    ->table('transaksi_detail as d')
                    ->join('transaksi_master as m', 'm.trans_id', '=', 'd.master_id')
                    ->where('d.kode_perk', $accountCode)
                    ->whereBetween('m.tgl_trans', [$from, $to])
                    ->orderBy('d.trans_id')
                    ->limit(2000)
                    ->get([
                        'd.trans_id', 'd.master_id', 'm.tgl_trans', 'm.kode_jurnal',
                        'm.modul_id_source', 'm.trans_id_source', 'm.uraian', 'd.debet', 'd.kredit',
                    ]);

                $balance = 0.0;
                foreach ($rawRows as $row) {
                    $debit = (float) $row->debet;
                    $credit = (float) $row->kredit;
                    $balance = round($balance + $debit - $credit, 2);

                    $rows[] = [
                        'trans_id' => (int) $row->trans_id,
                        'master_id' => (int) $row->master_id,
                        'tgl_trans' => $row->tgl_trans,
                        'kode_jurnal' => $row->kode_jurnal,
                        'modul' => $row->modul_id_source,
                        'trans_id_source' => (int) $row->trans_id_source,
                        'uraian' => LegacyText::fromLatin($row->uraian),
                        'debet' => $debit,
                        'kredit' => $credit,
                        'saldo' => $balance,
                    ];
                }
            }
        }

        return [
            'akun' => $accounts,
            'perkiraan' => $account,
            'rows' => $rows,
        ];
    }

    public function journal(string $from, string $to): LengthAwarePaginator
    {
        $masters = DB::connection('legacy')
            ->table('transaksi_master')
            ->whereBetween('tgl_trans', [$from, $to])
            ->orderByDesc('trans_id')
            ->paginate(25)
            ->withQueryString();

        $ids = collect($masters->items())->pluck('trans_id')->all();

        $details = DB::connection('legacy')
            ->table('transaksi_detail')
            ->whereIn('master_id', $ids)
            ->orderBy('trans_id')
            ->get()
            ->groupBy('master_id');

        $masters->through(function ($master) use ($details) {
            return [
                'trans_id' => (int) $master->trans_id,
                'tgl_trans' => $master->tgl_trans,
                'kode_jurnal' => $master->kode_jurnal,
                'no_bukti' => $master->no_bukti,
                'uraian' => LegacyText::fromLatin($master->uraian),
                'modul' => $master->modul_id_source,
                'trans_id_source' => (int) $master->trans_id_source,
                'userid' => (int) $master->userid,
                'details' => collect($details[$master->trans_id] ?? [])->map(fn ($detail) => [
                    'trans_id' => (int) $detail->trans_id,
                    'kode_perk' => $detail->kode_perk,
                    'debet' => (float) $detail->debet,
                    'kredit' => (float) $detail->kredit,
                ])->values()->all(),
            ];
        });

        return $masters;
    }
}
