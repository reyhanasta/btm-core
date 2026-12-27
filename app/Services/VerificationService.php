<?php

namespace App\Services;

use App\Exceptions\BtmException;
use App\Legacy\LegacyLock;
use App\Models\Kredit;
use App\Models\Nasabah;
use App\Models\Tabung;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/**
 * Verifikasi data master (maker-checker) untuk nasabah, rekening tabungan, dan pembiayaan.
 * Status legacy: '0' = menunggu verifikasi, '1' = terverifikasi; NULL dianggap data lama terverifikasi.
 */
class VerificationService
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function pendingNasabah(string $search = '', int $perPage = 10): LengthAwarePaginator
    {
        return Nasabah::query()
            ->select(['nasabah_id', 'nama_nasabah', 'alamat', 'telpon', 'tgl_register', 'verifikasi'])
            ->where('verifikasi', '0')
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($where) use ($search) {
                    $where->where('nama_nasabah', 'like', "%{$search}%")
                        ->orWhere('nasabah_id', 'like', "%{$search}%");
                });
            })
            ->orderBy('tgl_register')
            ->orderBy('nasabah_id')
            ->paginate($perPage, ['*'], 'nasabah_page')
            ->withQueryString();
    }

    public function pendingTabungan(string $search = '', int $perPage = 10): LengthAwarePaginator
    {
        return Tabung::query()
            ->select(['no_rekening', 'nasabah_id', 'kode_produk', 'saldo_akhir', 'tgl_register', 'verifikasi'])
            ->with('nasabah:nasabah_id,nama_nasabah')
            ->where('verifikasi', '0')
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($where) use ($search) {
                    $where->where('no_rekening', 'like', "%{$search}%")
                        ->orWhere('nasabah_id', 'like', "%{$search}%")
                        ->orWhereHas('nasabah', fn ($customer) => $customer->where('nama_nasabah', 'like', "%{$search}%"));
                });
            })
            ->orderByDesc('tgl_register')
            ->orderByDesc('no_rekening')
            ->paginate($perPage, ['*'], 'tabungan_page')
            ->withQueryString();
    }

    public function pendingKredit(string $search = '', int $perPage = 10): LengthAwarePaginator
    {
        return Kredit::query()
            ->select(['no_rekening', 'nasabah_id', 'jml_pinjaman', 'jml_angsuran', 'tgl_realisasi', 'verifikasi'])
            ->with('nasabah:nasabah_id,nama_nasabah')
            ->where('verifikasi', '0')
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($where) use ($search) {
                    $where->where('no_rekening', 'like', "%{$search}%")
                        ->orWhere('nasabah_id', 'like', "%{$search}%")
                        ->orWhereHas('nasabah', fn ($customer) => $customer->where('nama_nasabah', 'like', "%{$search}%"));
                });
            })
            ->orderByDesc('tgl_realisasi')
            ->orderByDesc('no_rekening')
            ->paginate($perPage, ['*'], 'kredit_page')
            ->withQueryString();
    }

    public function verifyNasabah(string $nasabahId, int $checkerUserId): Nasabah
    {
        // Trigger nasabah_after_upd_tr menyentuh tabung/kredit/deposito saat nasabah_id berubah.
        return LegacyLock::run(['nasabah', 'tabung', 'kredit', 'deposito'], function () use ($nasabahId, $checkerUserId) {
            $nasabah = Nasabah::query()->where('nasabah_id', $nasabahId)->first();
            if (! $nasabah) {
                throw new BtmException("Nasabah {$nasabahId} tidak ditemukan.");
            }

            $this->assertPending((string) $nasabah->verifikasi, "Nasabah {$nasabahId}");
            $this->assertDifferentMaker($nasabah->userid, $checkerUserId, "Nasabah {$nasabahId}");

            $nasabah->verifikasi = '1';
            $nasabah->save();

            $this->audit->record(
                event: 'verification.nasabah',
                description: "Verifikasi nasabah {$nasabahId}",
                subject: $nasabah,
                properties: ['nasabah_id' => $nasabahId, 'verifikasi_awal' => '0', 'verifikasi_akhir' => '1'],
                logName: 'verification',
            );

            return $nasabah->fresh();
        });
    }

    public function verifyTabungan(string $noRekening, int $checkerUserId): Tabung
    {
        // Trigger tabung_after_upd_tr menyentuh tabtrans/kredit/kretrans/deposito saat no_rekening berubah.
        return LegacyLock::run(['tabung', 'tabtrans', 'kredit', 'kretrans', 'deposito'], function () use ($noRekening, $checkerUserId) {
            $rekening = Tabung::query()->where('no_rekening', $noRekening)->first();
            if (! $rekening) {
                throw new BtmException("Rekening tabungan {$noRekening} tidak ditemukan.");
            }

            $this->assertPending((string) $rekening->verifikasi, "Rekening tabungan {$noRekening}");
            $this->assertDifferentMaker($rekening->userid, $checkerUserId, "Rekening tabungan {$noRekening}");

            $rekening->verifikasi = '1';
            $rekening->save();

            $this->audit->record(
                event: 'verification.tabungan',
                description: "Verifikasi rekening tabungan {$noRekening}",
                subject: $rekening,
                properties: ['no_rekening' => $noRekening, 'verifikasi_awal' => '0', 'verifikasi_akhir' => '1'],
                logName: 'verification',
            );

            return $rekening->fresh();
        });
    }

    public function verifyKredit(string $noRekening, int $checkerUserId): Kredit
    {
        // Trigger kredit_after_upd_tr menyentuh kretrans saat no_rekening berubah.
        return LegacyLock::run(['kredit', 'kretrans'], function () use ($noRekening, $checkerUserId) {
            $kredit = Kredit::query()->where('no_rekening', $noRekening)->first();
            if (! $kredit) {
                throw new BtmException("Rekening pembiayaan {$noRekening} tidak ditemukan.");
            }

            $this->assertPending((string) $kredit->verifikasi, "Rekening pembiayaan {$noRekening}");
            $this->assertDifferentMaker($kredit->userid, $checkerUserId, "Rekening pembiayaan {$noRekening}");

            $kredit->verifikasi = '1';
            $kredit->save();

            $this->audit->record(
                event: 'verification.kredit',
                description: "Verifikasi rekening pembiayaan {$noRekening}",
                subject: $kredit,
                properties: ['no_rekening' => $noRekening, 'verifikasi_awal' => '0', 'verifikasi_akhir' => '1'],
                logName: 'verification',
            );

            return $kredit->fresh();
        });
    }

    private function assertDifferentMaker(mixed $makerUserId, int $checkerUserId, string $label): void
    {
        $maker = trim((string) $makerUserId);

        if ($maker !== '' && $maker === (string) $checkerUserId) {
            throw new BtmException("{$label} tidak dapat diverifikasi oleh akun pembuatnya (maker-checker).");
        }
    }

    private function assertPending(string $status, string $label): void
    {
        $status = trim($status);

        if ($status === '1') {
            throw new BtmException("{$label} sudah diverifikasi.");
        }

        if ($status !== '0') {
            throw new BtmException("{$label} tidak dalam status menunggu verifikasi.");
        }
    }
}
