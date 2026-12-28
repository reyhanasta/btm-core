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
        'spp.manage' => 'Buat Surat Perintah Pembayaran (SPP)',
        'settings.manage' => 'Ubah pengaturan aplikasi dan perhitungan',
        'users.manage' => 'Kelola pengguna (tambah, ubah, nonaktifkan, hapus)',
        'roles.manage' => 'Kelola role dan penetapan izin',
        'activity_logs.view' => 'Lihat log aktivitas pengguna (audit)',
        'verification.manage' => 'Verifikasi data nasabah, tabungan, dan pembiayaan (maker-checker)',
        'accounting.manage' => 'Kelola COA, jurnal manual, dan tutup buku',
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
                'label' => self::LABELS[$name] ?? $name,
            ])
            ->all());
    }
}
