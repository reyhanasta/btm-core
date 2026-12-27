<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Jejak audit transaksi tabungan yang dibuat lewat aplikasi (DB btm_core).
 *
 * @property int $id
 * @property string|null $request_id
 * @property int|null $user_id
 * @property int|null $legacy_user_id
 * @property string $action
 * @property string|null $no_rekening
 * @property string|null $no_rekening_tujuan
 * @property string|null $kuitansi
 * @property int|null $tabtrans_id
 * @property int|null $tabtrans_id_masuk
 * @property string $status
 * @property array<string, mixed>|null $payload
 */
class TabunganAudit extends Model
{
    protected $table = 'tabungan_audits';

    protected $fillable = [
        'request_id', 'user_id', 'legacy_user_id', 'action', 'no_rekening',
        'no_rekening_tujuan', 'nominal', 'adm', 'kuitansi', 'tabtrans_id',
        'tabtrans_id_masuk', 'status', 'error', 'payload',
    ];

    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'nominal' => 'decimal:2',
            'adm' => 'decimal:2',
        ];
    }
}
