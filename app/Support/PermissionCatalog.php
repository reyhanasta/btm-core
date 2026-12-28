<?php

namespace App\Support;

use Spatie\Permission\Models\Permission;

final class PermissionCatalog
{
    /** @var array<string, string> */
    public const LABELS = [
        'nasabah.manage' => 'Kelola nasabah (tambah, ubah)',
        'tabungan.transact' => 'Transaksi tabungan (buka rekening, setoran, tarikan, transfer)',
        'kredit.transact' => 'Transaksi pembiayaan (realisasi, angsuran)',
        'spp.manage' => 'Buat Akad',
        'settings.manage' => 'Ubah pengaturan aplikasi dan perhitungan',
        'users.manage' => 'Kelola pengguna (tambah, ubah, nonaktifkan, hapus)',
        'roles.manage' => 'Kelola role dan penetapan izin',
        'activity_logs.view' => 'Lihat log aktivitas pengguna (audit)',
        'verification.manage' => 'Verifikasi data nasabah, tabungan, dan pembiayaan (maker-checker)',
        'accounting.manage' => 'Kelola COA, jurnal manual, dan tutup buku',
        'kas.transact' => 'Transaksi kas (terima dan bayar tunai)',
        'eod.manage' => 'Jalankan proses akhir hari (EOD)',
        'jurnal.manage' => 'Kelola jurnal',
        'master.verify' => 'Verifikasi data master (maker-checker)',
        'transaksi.reverse' => 'Batalkan transaksi yang sudah diposting (reverse)',
    ];

    /**
     * @return list<array{name: string, label: string}>
     */
    public function all(): array
    {
        return array_values(Permission::query()
            ->where('guard_name', 'web')
            ->orderBy('name')
            ->pluck('name')
            ->map(fn (string $name): array => [
                'name' => $name,
                'label' => self::LABELS[$name]
                    ?? ucfirst(str_replace(['.', '_'], ' ', $name)),
            ])
            ->all());
    }
}
