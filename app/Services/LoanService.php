<?php

namespace App\Services;

use App\Exceptions\AngsuranKelebihanException;
use App\Exceptions\BtmException;
use App\Exceptions\RekeningTutupException;
use App\Legacy\IbsSettings;
use App\Legacy\IdGenerator;
use App\Legacy\LegacyLock;
use App\Models\BtmSetting;
use App\Models\Kredit;
use App\Models\KreIntegrasi;
use App\Models\Kretrans;
use App\Models\Nasabah;
use App\Support\LegacyText;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Connection;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Operasi pembiayaan: draft master kredit (status 0, menunggu verifikasi),
 * realisasi (pencairan tunai), dan pembayaran angsuran.
 * Akun jurnal diambil dari baris kre_integrasi sesuai kredit.kode_integrasi.
 */
class LoanService
{
    private const LOCK_TABLES = [
        'kredit', 'kretrans', 'kre_integrasi', 'nasabah', 'transaksi_master', 'transaksi_detail',
    ];

    public function __construct(
        private readonly JournalService $journal,
        private readonly IbsSettings $settings,
    ) {}

    /** @return LengthAwarePaginator<int, Kredit> */
    public function paginate(string $search = '', mixed $status = null): LengthAwarePaginator
    {
        return Kredit::query()
            ->with('nasabah:nasabah_id,nama_nasabah')
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($where) use ($search) {
                    $where->where('no_rekening', 'like', "%{$search}%")
                        ->orWhere('kode_integrasi', 'like', "%{$search}%")
                        ->orWhereHas('nasabah', function ($customer) use ($search) {
                            $customer->where('nama_nasabah', 'like', "%{$search}%")
                                ->orWhere('nasabah_id', 'like', "%{$search}%");
                        });
                });
            })
            ->when(in_array($status, ['0', '1', '2'], true), fn ($query) => $query->where('status', (int) $status))
            ->orderByDesc('tgl_realisasi')
            ->orderByDesc('no_rekening')
            ->paginate(25)
            ->withQueryString();
    }

    /**
     * @return array{total_pencairan_bulan_ini: float, active_count: int, draft_count: int, avg_margin_per_tahun: float}
     */
    public function summary(): array
    {
        $start = now()->startOfMonth()->toDateString();
        $end = now()->endOfMonth()->toDateString();

        return [
            'total_pencairan_bulan_ini' => (float) Kredit::query()
                ->whereBetween('tgl_realisasi', [$start, $end])
                ->sum('jml_pinjaman'),
            'active_count' => Kredit::query()->where('status', 1)->count(),
            'draft_count' => Kredit::query()->where('status', 0)->count(),
            'avg_margin_per_tahun' => round((float) Kredit::query()
                ->where('status', 1)
                ->avg('suku_bunga_per_tahun'), 2),
        ];
    }

    /**
     * @return Collection<int, Nasabah>
     */
    public function customerOptions(string $search = ''): Collection
    {
        return Nasabah::query()
            ->select(['nasabah_id', 'nama_nasabah', 'alamat'])
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($where) use ($search) {
                    $where->where('nama_nasabah', 'like', "%{$search}%")
                        ->orWhere('nasabah_id', 'like', "%{$search}%")
                        ->orWhere('alamat', 'like', "%{$search}%");
                });
            })
            // NULL = data lama terverifikasi; hanya '0' yang menunggu verifikasi.
            ->where(fn ($query) => $query->whereNull('verifikasi')->orWhere('verifikasi', '!=', '0'))
            ->orderBy('nasabah_id')
            ->limit(20)
            ->get();
    }

    /**
     * @return array{selected: ?Nasabah, results: Collection<int, Nasabah>, integrasi: Collection<int, KreIntegrasi>}
     */
    public function creationContext(string $search = '', string $customerId = ''): array
    {
        $selected = $customerId !== '' ? Nasabah::query()->find($customerId) : null;
        $results = $this->customerOptions($search);

        $integrations = KreIntegrasi::query()
            ->orderBy('kode_integrasi')
            ->get(['kode_integrasi', 'deskripsi_integrasi', 'type_kredit_default']);

        return [
            'selected' => $selected,
            'results' => $results,
            'integrasi' => $integrations,
        ];
    }

    /**
     * @return array{kredit: Kredit, trans: LengthAwarePaginator<int, Kretrans>, jadwal: Collection<int, Kretrans>, integrasi: array<string, mixed>|null, angsuran_terakhir: int}
     */
    public function detail(string $accountNumber): array
    {
        $loan = Kredit::query()
            ->with('nasabah:nasabah_id,nama_nasabah')
            ->where('no_rekening', $accountNumber)
            ->firstOrFail();

        // Baris jadwal (my_kode_trans=200 / kode_trans=201) tidak termasuk riwayat transaksi.
        $transactions = Kretrans::query()
            ->where('no_rekening', $accountNumber)
            ->where(fn ($query) => $query->whereNull('my_kode_trans')->orWhere('my_kode_trans', '!=', 200))
            ->orderByDesc('kretrans_id')
            ->paginate(25)
            ->withQueryString();

        $jadwal = $this->isDailySchedule($loan)
            ? Kretrans::query()
                ->where('no_rekening', $accountNumber)
                ->where('my_kode_trans', 200)
                ->orderBy('angsuran_ke')
                ->get()
            : collect();

        $integration = KreIntegrasi::query()->where('kode_integrasi', $loan->kode_integrasi)->first();
        $lastInstallment = (int) Kretrans::query()
            ->where('no_rekening', $accountNumber)
            ->where('my_kode_trans', 300)
            ->max('angsuran_ke');

        return [
            'kredit' => $loan,
            'trans' => $transactions,
            'jadwal' => $jadwal,
            'integrasi' => $integration?->only(['kode_integrasi', 'deskripsi_integrasi']),
            'angsuran_terakhir' => $lastInstallment,
        ];
    }

    /** Metode pembayaran 100 hari: angsuran harian (satuan H, periode 1). */
    private function isDailySchedule(Kredit $loan): bool
    {
        return strtoupper((string) $loan->satuan_waktu_angsuran) === 'H'
            && (int) $loan->periode_angsuran === 1;
    }

    /**
     * Simpan draft master pembiayaan: status 0, verifikasi 0 (menunggu verifikasi),
     * metode angsuran harian 100 hari tanpa denda keterlambatan.
     *
     * @param  array<string, mixed>  $in
     */
    public function createDraft(array $in, int $userId): Kredit
    {
        $jmlPinjaman = round((float) ($in['jml_pinjaman'] ?? 0), 2);
        $jmlAngsuran = (int) ($in['jml_angsuran'] ?? 100);
        $jmlMarkup = round((float) ($in['jml_mark_up'] ?? 0), 2);
        $kodeIntegrasi = (string) ($in['kode_integrasi'] ?? BtmSetting::get('kredit_kode_integrasi', '001'));
        $nasabahId = (string) ($in['nasabah_id'] ?? '');

        if ($jmlPinjaman <= 0) {
            throw new BtmException('Jumlah pinjaman harus lebih dari 0.');
        }
        if ($jmlAngsuran < 1) {
            throw new BtmException('Jumlah angsuran minimal 1 hari.');
        }
        if ($jmlMarkup < 0) {
            throw new BtmException('Margin/mark-up tidak boleh negatif.');
        }

        return LegacyLock::run(self::LOCK_TABLES, function () use ($nasabahId, $jmlPinjaman, $jmlAngsuran, $jmlMarkup, $kodeIntegrasi, $userId) {
            $conn = DB::connection('legacy');

            $nasabah = Nasabah::query()->where('nasabah_id', $nasabahId)->first();
            if (! $nasabah) {
                throw new BtmException("Nasabah {$nasabahId} tidak ditemukan.");
            }
            if (trim((string) $nasabah->verifikasi) === '0') {
                throw new BtmException("Nasabah {$nasabahId} belum diverifikasi. Verifikasi data nasabah terlebih dahulu.");
            }

            $integrasi = KreIntegrasi::query()->where('kode_integrasi', $kodeIntegrasi)->first();
            if (! $integrasi) {
                throw new BtmException("Kode integrasi {$kodeIntegrasi} tidak ditemukan di kre_integrasi.");
            }

            $kantor = BtmSetting::get('kode_kantor', '06');
            $prefix = $kantor.'-001-';
            $pos = strlen($prefix) + 1;
            $max = (int) $conn->table('kredit')
                ->where('no_rekening', 'like', $prefix.'%')
                ->selectRaw('COALESCE(MAX(CAST(SUBSTRING(no_rekening, ?) AS UNSIGNED)), 0) AS m', [$pos])
                ->value('m');
            $noRek = $prefix.sprintf('%06d', $max + 1);

            $kredit = new Kredit;
            $kredit->no_rekening = $noRek;
            $kredit->no_alternatif = '';
            $kredit->nasabah_id = $nasabah->nasabah_id;
            $kredit->jml_pinjaman = $jmlPinjaman;
            $kredit->jml_mark_up = $jmlMarkup;
            $kredit->kode_integrasi = $integrasi->kode_integrasi;
            $kredit->type_kredit = $integrasi->type_kredit_default ?: '400';
            $kredit->satuan_waktu_angsuran = 'H';
            $kredit->periode_angsuran = 1;
            $kredit->jml_angsuran = $jmlAngsuran;
            // Metode 100 hari memakai margin flat total (jml_mark_up), bukan suku bunga tahunan.
            $kredit->suku_bunga_per_tahun = 0;
            $kredit->is_advance = '0';
            // Tanpa denda keterlambatan: persentase denda dibekukan 0.
            $kredit->perc_denda = 0;
            $kredit->tgl_tagihan = 0;
            $kredit->pokok_saldo_akhir = 0;
            $kredit->status = 0;
            $kredit->verifikasi = '0';
            $kredit->kode_kantor = $kantor;
            $kredit->userid = $userId;
            $kredit->save();

            return $kredit->fresh();
        });
    }

    /**
     * Realisasi (pencairan tunai) draft pembiayaan yang sudah diverifikasi.
     * Membutuhkan verifikasi data master (maker-checker) sebelum dapat direalisasikan.
     *
     * @param  array<string, mixed>  $in
     */
    public function disburseDraft(string $noRekening, array $in, int $userId): Kredit
    {
        $tgl = $in['tgl'] ?? date('Y-m-d');
        $jam = $in['jam'] ?? date('H:i:s');

        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $tgl)) {
            throw new BtmException('Format tanggal harus YYYY-MM-DD.');
        }

        $this->settings->assertPeriodOpen($tgl, 'Realisasi');

        return LegacyLock::run(self::LOCK_TABLES, function () use ($noRekening, $tgl, $jam, $userId) {
            $conn = DB::connection('legacy');

            $kredit = Kredit::query()->where('no_rekening', $noRekening)->first();
            if (! $kredit) {
                throw new BtmException("Rekening kredit {$noRekening} tidak ditemukan.");
            }
            if ((int) $kredit->status !== 0) {
                throw new BtmException("Rekening kredit {$noRekening} tidak dalam status draft (menunggu realisasi).");
            }
            if (trim((string) $kredit->verifikasi) === '0') {
                throw new BtmException("Rekening kredit {$noRekening} belum diverifikasi. Verifikasi data pembiayaan terlebih dahulu.");
            }

            $nasabah = Nasabah::query()->where('nasabah_id', $kredit->nasabah_id)->first();
            $integrasi = KreIntegrasi::query()->where('kode_integrasi', $kredit->kode_integrasi)->first();
            if (! $integrasi) {
                throw new BtmException("Kode integrasi {$kredit->kode_integrasi} tidak ditemukan di kre_integrasi.");
            }

            $jmlPinjaman = (float) $kredit->jml_pinjaman;
            $jmlAngsuran = (int) $kredit->jml_angsuran;
            $jmlMarkup = (float) $kredit->jml_mark_up;
            if ($jmlPinjaman <= 0 || $jmlAngsuran < 1) {
                throw new BtmException("Data pembiayaan {$noRekening} tidak valid untuk direalisasikan.");
            }
            $kantor = BtmSetting::get('kode_kantor', '06');

            $kredit->tgl_realisasi = $tgl;
            $kredit->tgl_jatuh_tempo = $this->maturityDate($tgl, $jmlAngsuran);
            $kredit->pokok_saldo_akhir = $jmlPinjaman;
            $kredit->status = 1;
            $kredit->save();

            $id = IdGenerator::next();
            $nama = (string) ($nasabah->nama_nasabah ?? '-');
            $keterangan = "Kode 100 - Pencairan Kredit Tunai a.n. {$nama}";

            $conn->table('kretrans')->insert([
                'kretrans_id' => $id,
                'tgl_trans' => $tgl,
                'no_rekening' => $noRekening,
                'my_kode_trans' => 100,
                'kuitansi' => 'K-'.$id,
                'angsuran_ke' => 0,
                'pokok' => $jmlPinjaman,
                'provisi' => 0,
                'materai' => 0,
                'premi' => 0,
                'notariel' => 0,
                'adm_lainnya' => 0,
                'tabungan' => 0,
                'keterangan' => LegacyText::cut($keterangan, 100),
                'verifikasi' => '1',
                'userid' => $userId,
                'kode_trans' => '100',
                'tob' => 'T',
                'posted_to_gl' => 1,
                'kode_kantor' => $kantor,
                'suku_bunga' => $kredit->suku_bunga_per_tahun,
                'jkw' => $jmlAngsuran,
                'jam' => $jam,
            ]);

            $this->journal->post($id, 'KRE', $tgl, $keterangan, [
                ['kode_perk' => $integrasi->kode_perk_kredit, 'debet' => $jmlPinjaman, 'kredit' => 0],
                ['kode_perk' => BtmSetting::get('kas_perk_tunai', '1010101'), 'debet' => 0, 'kredit' => $jmlPinjaman],
            ], $userId);

            $this->createSchedule($conn, $noRekening, $tgl, $jmlAngsuran, $jmlPinjaman, $jmlMarkup, $userId);

            return $kredit->fresh();
        });
    }

    /**
     * Jadwal angsuran harian: baris kretrans my_kode_trans=200 / kode_trans=201
     * mengikuti pola produksi IBS (100 baris Tagihan Ke N, tanggal kalender berurutan,
     * tanpa jurnal, kode kantor kosong).
     */
    private function createSchedule(
        Connection $conn,
        string $noRekening,
        string $tglRealisasi,
        int $jmlAngsuran,
        float $jmlPinjaman,
        float $jmlMarkup,
        int $userId,
    ): void {
        $pokokHarian = round($jmlPinjaman / $jmlAngsuran, 2);
        $bungaHarian = round($jmlMarkup / $jmlAngsuran, 2);
        $pokokSisa = $jmlPinjaman;
        $bungaSisa = $jmlMarkup;

        for ($ke = 1; $ke <= $jmlAngsuran; $ke++) {
            $isLast = $ke === $jmlAngsuran;
            $pokok = $isLast ? round($pokokSisa, 2) : $pokokHarian;
            $bunga = $isLast ? round($bungaSisa, 2) : $bungaHarian;
            $pokokSisa = round($pokokSisa - $pokok, 2);
            $bungaSisa = round($bungaSisa - $bunga, 2);

            $conn->table('kretrans')->insert([
                'kretrans_id' => IdGenerator::next(),
                'tgl_trans' => CarbonImmutable::parse($tglRealisasi)->addDays($ke)->toDateString(),
                'no_rekening' => $noRekening,
                'my_kode_trans' => 200,
                'angsuran_ke' => $ke,
                'pokok' => $pokok,
                'bunga' => $bunga,
                'keterangan' => LegacyText::cut("Tagihan Ke {$ke}", 100),
                'verifikasi' => '1',
                'userid' => $userId,
                'kode_trans' => '201',
                // Mengikuti baris jadwal IBS modern: default legacy 1, bukan transaksi GL.
                'posted_to_gl' => 1,
            ]);
        }
    }

    /**
     * Tanggal jatuh tempo = hari kerja ke-N sejak hari setelah realisasi,
     * melewati hari libur mingguan dari parameter IBS
     * APP_HARI_LIBUR_UNTUK_ANGSURAN_HARIAN (default Minggu).
     */
    private function maturityDate(string $tglRealisasi, int $jmlAngsuran): string
    {
        $libur = strtoupper(trim((string) $this->settings->get('APP_HARI_LIBUR_UNTUK_ANGSURAN_HARIAN', 'Minggu')));
        $skipDow = [];
        if (str_contains($libur, 'MINGGU')) {
            $skipDow[] = Carbon::SUNDAY;
        }
        if (str_contains($libur, 'SABTU')) {
            $skipDow[] = Carbon::SATURDAY;
        }

        $date = CarbonImmutable::parse($tglRealisasi);
        $count = 0;
        while ($count < $jmlAngsuran) {
            $date = $date->addDay();
            if (in_array((int) $date->dayOfWeek, $skipDow, true)) {
                continue;
            }
            $count++;
        }

        return $date->toDateString();
    }

    public function payInstallment(
        string $noRekening,
        float $pokok,
        float $bunga,
        float $denda,
        string $tgl,
        int $userId,
        ?string $jam = null,
    ): Kretrans {
        $pokok = round($pokok, 2);
        $bunga = round($bunga, 2);
        $denda = round($denda, 2);

        if ($pokok < 0 || $bunga < 0 || $denda < 0) {
            throw new BtmException('Komponen angsuran tidak boleh negatif.');
        }
        if ($pokok + $bunga + $denda <= 0) {
            throw new BtmException('Total angsuran harus lebih dari 0.');
        }

        return LegacyLock::run(self::LOCK_TABLES, function () use ($noRekening, $pokok, $bunga, $denda, $tgl, $userId, $jam) {
            $conn = DB::connection('legacy');

            $kredit = Kredit::query()->where('no_rekening', $noRekening)->first();
            if (! $kredit) {
                throw new BtmException("Rekening kredit {$noRekening} tidak ditemukan.");
            }
            if ((int) $kredit->status !== 1) {
                throw RekeningTutupException::make($noRekening, 'kredit');
            }
            if (trim((string) $kredit->verifikasi) === '0') {
                throw new BtmException("Rekening kredit {$noRekening} belum diverifikasi.");
            }

            $this->settings->assertPeriodOpen($tgl, 'Angsuran');

            $sisa = (float) $kredit->pokok_saldo_akhir;
            if ($pokok > $sisa + 0.005) {
                throw AngsuranKelebihanException::make($pokok, $sisa);
            }

            $nasabah = Nasabah::query()->where('nasabah_id', $kredit->nasabah_id)->first();
            $integrasi = KreIntegrasi::query()->where('kode_integrasi', $kredit->kode_integrasi)->first();
            if (! $integrasi) {
                throw new BtmException("Kode integrasi {$kredit->kode_integrasi} tidak ditemukan di kre_integrasi.");
            }

            $kantor = BtmSetting::get('kode_kantor', '06');
            // Baris jadwal (my_kode_trans=200) bukan pembayaran; nomor angsuran dihitung dari transaksi bayar saja.
            $angsuranKe = (int) $conn->table('kretrans')
                ->where('no_rekening', $noRekening)
                ->where('my_kode_trans', 300)
                ->max('angsuran_ke') + 1;
            $id = IdGenerator::next();
            $nama = (string) ($nasabah->nama_nasabah ?? '-');
            $keterangan = "Angsuran Ke {$angsuranKe}, No Rek: {$noRekening}, {$nama}";

            $conn->table('kretrans')->insert([
                'kretrans_id' => $id,
                'tgl_trans' => $tgl,
                'no_rekening' => $noRekening,
                'my_kode_trans' => 300,
                'kuitansi' => 'K-'.$id,
                'angsuran_ke' => $angsuranKe,
                'pokok' => $pokok,
                'bunga' => $bunga,
                'denda' => $denda,
                'provisi' => 0,
                'materai' => 0,
                'premi' => 0,
                'notariel' => 0,
                'adm_lainnya' => 0,
                'tabungan' => 0,
                'keterangan' => LegacyText::cut($keterangan, 100),
                'verifikasi' => '1',
                'userid' => $userId,
                'kode_trans' => '300',
                'tob' => 'T',
                'posted_to_gl' => 1,
                'kode_kantor' => $kantor,
                'suku_bunga' => $kredit->suku_bunga_per_tahun,
                'jkw' => $kredit->jml_angsuran,
                'jam' => $jam ?? date('H:i:s'),
            ]);

            $sisaBaru = round(max(0, $sisa - $pokok), 2);
            $update = ['pokok_saldo_akhir' => $sisaBaru];
            if ($sisaBaru <= 0.005) {
                $update['status'] = 2;
                $update['tgl_lunas'] = $tgl;
            }
            $conn->table('kredit')->where('no_rekening', $noRekening)->update($update);

            $total = round($pokok + $bunga + $denda, 2);
            $rows = [
                ['kode_perk' => BtmSetting::get('kas_perk_tunai', '1010101'), 'debet' => $total, 'kredit' => 0],
            ];
            if ($pokok > 0) {
                $rows[] = ['kode_perk' => $integrasi->kode_perk_kredit, 'debet' => 0, 'kredit' => $pokok];
            }
            if ($bunga > 0) {
                $rows[] = ['kode_perk' => $integrasi->kode_perk_bunga, 'debet' => 0, 'kredit' => $bunga];
            }
            if ($denda > 0) {
                $rows[] = ['kode_perk' => $integrasi->kode_perk_denda, 'debet' => 0, 'kredit' => $denda];
            }

            $this->journal->post($id, 'KRE', $tgl, $keterangan, $rows, $userId);

            return Kretrans::query()->find($id);
        });
    }
}
