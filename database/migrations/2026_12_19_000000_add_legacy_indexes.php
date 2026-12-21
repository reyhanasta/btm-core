<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * SATU-SATUNYA perubahan pada skema database lama (koneksi "legacy"):
 * 3 index tambahan, additive, guarded (idempotent — aman dijalankan ulang di prod).
 * Tidak ada kolom/engine/tabel legacy yang diubah.
 *
 * Catatan ukuran: transaksi_detail 7,2 jt baris (MyISAM) → build index ±1-2 menit.
 */
return new class extends Migration
{
    /** @var array<string, array<string, string>> table => [index name => column] */
    private array $indexes = [
        'transaksi_detail' => [
            'transaksi_detail_master_id_index' => 'master_id',
            'transaksi_detail_kode_perk_index' => 'kode_perk',
        ],
        'transaksi_master' => [
            'transaksi_master_tgl_trans_index' => 'tgl_trans',
        ],
    ];

    public function up(): void
    {
        $schema = Schema::connection('legacy');

        foreach ($this->indexes as $table => $indexes) {
            foreach ($indexes as $index => $column) {
                if (! $this->indexExists($table, $index)) {
                    $schema->table($table, fn (Blueprint $t) => $t->index($column, $index));
                }
            }
        }
    }

    public function down(): void
    {
        $schema = Schema::connection('legacy');

        foreach ($this->indexes as $table => $indexes) {
            foreach ($indexes as $index => $column) {
                if ($this->indexExists($table, $index)) {
                    $schema->table($table, fn (Blueprint $t) => $t->dropIndex($index));
                }
            }
        }
    }

    private function indexExists(string $table, string $index): bool
    {
        return DB::connection('legacy')
            ->select("SHOW INDEX FROM `{$table}` WHERE Key_name = ?", [$index]) !== [];
    }
};
