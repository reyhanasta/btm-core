<?php

namespace App\Services;

use App\Models\BtmSetting;
use App\Models\TabunganAudit;
use App\Models\User;
use App\Support\LegacyText;
use App\Support\Terbilang;
use Illuminate\Support\Facades\DB;

/**
 * Menyusun data cetak kuitansi transaksi tabungan dan kredit.
 */
class ReceiptService
{
    /**
     * @return array<string, mixed>
     */
    public function receipt(string $module, int $id): array
    {
        $connection = DB::connection('legacy');

        if ($module === 'tab') {
            $transaction = $connection->table('tabtrans as t')
                ->join('tabung as r', 'r.no_rekening', '=', 't.no_rekening')
                ->join('nasabah as n', 'n.nasabah_id', '=', 'r.nasabah_id')
                ->where('t.tabtrans_id', $id)
                ->first(['t.*', 'n.nama_nasabah']);

            abort_if(! $transaction, 404);

            $lineItems = [['label' => 'Pokok', 'nilai' => (float) $transaction->pokok]];
            if ((float) $transaction->adm > 0) {
                $lineItems[] = ['label' => 'Biaya administrasi', 'nilai' => (float) $transaction->adm];
            }
            $amount = array_sum(array_column($lineItems, 'nilai'));
            $type = $this->savingsTransactionLabel((string) $transaction->kode_trans);
            $accountNumber = (string) $transaction->no_rekening;
            $customerName = (string) LegacyText::fromLatin($transaction->nama_nasabah);
            $description = (string) LegacyText::fromLatin($transaction->keterangan);
        } elseif ($module === 'kre') {
            $transaction = $connection->table('kretrans as t')
                ->join('kredit as r', 'r.no_rekening', '=', 't.no_rekening')
                ->join('nasabah as n', 'n.nasabah_id', '=', 'r.nasabah_id')
                ->where('t.kretrans_id', $id)
                ->first(['t.*', 'n.nama_nasabah']);

            abort_if(! $transaction, 404);

            $lineItems = [];
            foreach ([
                'pokok' => 'Pokok', 'bunga' => 'Margin/Bunga', 'denda' => 'Denda',
                'provisi' => 'Provisi', 'materai' => 'Materai', 'premi' => 'Premi',
                'notariel' => 'Notariel', 'adm_lainnya' => 'Adm lainnya', 'tabungan' => 'Tabungan',
            ] as $column => $label) {
                if ((float) $transaction->{$column} > 0) {
                    $lineItems[] = ['label' => $label, 'nilai' => (float) $transaction->{$column}];
                }
            }
            $amount = array_sum(array_column($lineItems, 'nilai'));
            $type = $this->loanTransactionLabel((string) $transaction->kode_trans);
            $accountNumber = (string) $transaction->no_rekening;
            $customerName = (string) LegacyText::fromLatin($transaction->nama_nasabah);
            $description = (string) LegacyText::fromLatin($transaction->keterangan);
        } else {
            abort(404);
        }

        $userId = (int) $transaction->userid;
        $teller = $this->tellerName($module, $module === 'tab' ? (int) $transaction->tabtrans_id : null, $userId);

        return [
            'modul' => $module,
            'kuitansi' => [
                'no_kuitansi' => $transaction->kuitansi ?: 'K-'.$id,
                'tgl_trans' => $transaction->tgl_trans,
                'jam' => $transaction->jam,
                'no_rekening' => $accountNumber,
                'nama' => $customerName,
                'jenis' => $type,
                'uraian' => $description,
                'rincian' => $lineItems,
                'nominal' => $amount,
                'terbilang' => Terbilang::make($amount),
            ],
            'teller' => $teller,
            'lembaga' => [
                'nama' => BtmSetting::get('nama_lembaga', 'Koperasi Syariah'),
                'alamat' => BtmSetting::get('alamat_lembaga', ''),
                'kota' => BtmSetting::get('kota_lembaga', ''),
            ],
        ];
    }

    /**
     * Nama teller kuitansi: user aplikasi pelaku transaksi bila terlacak lewat
     * audit tabungan; selain itu (modul kredit / data lama USSI) nama dari sys_daftar_user.
     */
    private function tellerName(string $module, ?int $tabtransId, int $userId): string
    {
        if ($module === 'tab' && $tabtransId !== null) {
            $appUserId = TabunganAudit::query()
                ->where('status', 'success')
                ->where(function ($query) use ($tabtransId): void {
                    $query->where('tabtrans_id', $tabtransId)
                        ->orWhere('tabtrans_id_masuk', $tabtransId);
                })
                ->latest()
                ->value('user_id');

            if ($appUserId !== null) {
                $name = User::query()->whereKey($appUserId)->value('name');

                if ($name !== null) {
                    return (string) $name;
                }
            }
        }

        $legacyName = DB::connection('sys')
            ->table('sys_daftar_user')
            ->where('user_id', $userId)
            ->value('nama_lengkap');

        return $legacyName !== null
            ? (string) LegacyText::fromLatin($legacyName)
            : "USER {$userId}";
    }

    private function savingsTransactionLabel(string $code): string
    {
        return match ($code) {
            '100' => 'Setoran Tabungan Tunai',
            '200' => 'Pengambilan Tabungan Tunai',
            '205' => 'Biaya Administrasi Tabungan',
            '104' => 'Setoran Tabungan OB (Transfer Antar Rekening)',
            '204' => 'Pengambilan Tabungan OB (Transfer Antar Rekening)',
            default => "Transaksi Tabungan Kode {$code}",
        };
    }

    private function loanTransactionLabel(string $code): string
    {
        return match ($code) {
            '100' => 'Pencairan Kredit/Pembiayaan Tunai',
            '300' => 'Angsuran Pembiayaan Tunai',
            default => "Transaksi Pembiayaan Kode {$code}",
        };
    }
}
