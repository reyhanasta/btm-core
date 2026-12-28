<?php

namespace App\Services;

use App\Exceptions\BtmException;
use App\Models\Tabtrans;
use App\Models\Tabung;
use App\Models\TabunganAudit;
use Illuminate\Database\UniqueConstraintViolationException;
use Throwable;

/**
 * Audit + idempotensi aksi tabungan (DB btm_core). Tabel legacy tetap MyISAM,
 * jadi penanda request ini yang mencegah klik ganda memproses transaksi dua kali.
 */
class TabunganAuditService
{
    /**
     * @param  array<string, mixed>  $payload
     */
    public function start(
        string $action,
        array $payload,
        int $legacyUserId,
        ?string $noRekening = null,
        ?string $noRekeningTujuan = null,
    ): TabunganAudit {
        $requestId = isset($payload['request_id']) && is_string($payload['request_id'])
            ? trim($payload['request_id'])
            : '';
        $nominal = $payload['nominal'] ?? $payload['setoran_awal'] ?? null;

        try {
            return TabunganAudit::query()->create([
                'request_id' => $requestId !== '' ? $requestId : null,
                'user_id' => auth()->id(),
                'legacy_user_id' => $legacyUserId,
                'action' => $action,
                'no_rekening' => $noRekening,
                'no_rekening_tujuan' => $noRekeningTujuan,
                'nominal' => $nominal !== null && $nominal !== '' ? round((float) $nominal, 2) : null,
                'adm' => isset($payload['adm']) ? round((float) $payload['adm'], 2) : null,
                'status' => 'pending',
                'payload' => $payload,
            ]);
        } catch (UniqueConstraintViolationException) {
            throw new BtmException('Permintaan transaksi ini sudah diproses atau sedang diproses.');
        }
    }

    /** @param array<string, mixed> $extra */
    public function success(TabunganAudit $audit, mixed $result, array $extra = []): void
    {
        $data = ['status' => 'success', ...$extra];

        if ($result instanceof Tabtrans) {
            $data['tabtrans_id'] = $result->tabtrans_id;
            $data['kuitansi'] = $result->kuitansi;
        } elseif (is_array($result) && isset($result['keluar'], $result['masuk'])
            && $result['keluar'] instanceof Tabtrans && $result['masuk'] instanceof Tabtrans) {
            $data['tabtrans_id'] = $result['keluar']->tabtrans_id;
            $data['tabtrans_id_masuk'] = $result['masuk']->tabtrans_id;
            $data['kuitansi'] = $result['keluar']->kuitansi;
        } elseif ($result instanceof Tabung) {
            $data['no_rekening'] = $result->no_rekening;
        }

        $audit->update($data);
    }

    public function fail(TabunganAudit $audit, Throwable $e): void
    {
        $audit->update([
            'request_id' => null,
            'status' => 'failed',
            'error' => mb_substr($e->getMessage(), 0, 2000),
        ]);
    }
}
