<?php

namespace App\Services;

use App\Exceptions\BtmException;
use App\Exceptions\RekeningTutupException;
use App\Exceptions\SaldoTidakCukupException;
use App\Legacy\IbsSettings;
use App\Legacy\IdGenerator;
use App\Legacy\LegacyLock;
use App\Models\BtmSetting;
use App\Models\Nasabah;
use App\Models\TabProduk;
use App\Models\Tabtrans;
use App\Models\Tabung;
use App\Support\LegacyText;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Connection;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Operasi tabungan: buka rekening, setor tunai, tarik tunai, transfer antar rekening (OB).
 * Semua penulisan memakai LOCK TABLES (MyISAM) dan jurnal double-entry.
 */
class SavingsService
{
    /** semua tabel yang dibaca/ditulis (termasuk oleh trigger) di dalam lock */
    private const LOCK_TABLES = [
        'tabung', 'tab_produk', 'tab_integrasi', 'tab_kode_trans', 'nasabah', 'tabtrans', 'transaksi_master', 'transaksi_detail',
    ];

    /**
     * Fallback sandi trans mengikuti semantik tab_sandi_trans produksi
     * (100/101/200/201 terverifikasi dari data IBS; 104/204 menunggu uji staging).
     *
     * @var array<int, string>
     */
    private const SANDI_TRANS_FALLBACK = [
        '100' => '01',
        '101' => '03',
        '104' => '11',
        '200' => '02',
        '201' => '05',
        '204' => '10',
    ];

    public function __construct(
        private readonly JournalService $journal,
        private readonly IbsSettings $settings,
    ) {}

    /** @return LengthAwarePaginator<int, Tabung> */
    public function paginate(string $search = '', mixed $status = null): LengthAwarePaginator
    {
        return Tabung::query()
            ->select(['tabung.no_rekening', 'tabung.nasabah_id', 'tabung.kode_produk', 'tabung.saldo_akhir', 'tabung.status', 'tabung.tgl_register'])
            ->leftJoin('nasabah', 'nasabah.nasabah_id', '=', 'tabung.nasabah_id')
            ->with('nasabah:nasabah_id,nama_nasabah')
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($where) use ($search) {
                    $where->where('tabung.no_rekening', 'like', "%{$search}%")
                        ->orWhere('nasabah.nama_nasabah', 'like', "%{$search}%");
                });
            })
            ->when(in_array($status, ['1', '2'], true), fn ($query) => $query->where('tabung.status', (int) $status))
            ->orderByDesc('tabung.tgl_register')
            ->orderByDesc('tabung.no_rekening')
            ->paginate(10)
            ->withQueryString();
    }

    /**
     * Cari rekening tabungan aktif untuk combobox transfer.
     *
     * @return list<array{no_rekening: string, nasabah_id: string, nama_nasabah: string}>
     */
    public function searchActiveAccounts(
        string $search,
        string $excludeNoRekening,
        int $limit = 10,
    ): array {
        $search = trim($search);

        if (mb_strlen($search) < 3) {
            return [];
        }

        return array_values(Tabung::query()
            ->join('nasabah', 'nasabah.nasabah_id', '=', 'tabung.nasabah_id')
            ->where('tabung.status', 1)
            ->where(fn ($query) => $query->whereNull('tabung.verifikasi')->orWhere('tabung.verifikasi', '!=', '0'))
            ->where('tabung.no_rekening', '<>', $excludeNoRekening)
            ->where(function ($query) use ($search) {
                $query->where('tabung.no_rekening', 'like', "%{$search}%")
                    ->orWhere('nasabah.nama_nasabah', 'like', "%{$search}%");
            })
            ->orderBy('tabung.no_rekening')
            ->limit($limit)
            ->get(['tabung.no_rekening', 'tabung.nasabah_id', 'nasabah.nama_nasabah'])
            ->map(fn ($row): array => [
                'no_rekening' => (string) $row->no_rekening,
                'nasabah_id' => (string) $row->nasabah_id,
                'nama_nasabah' => (string) LegacyText::fromLatin($row->nama_nasabah),
            ])
            ->values()
            ->all());
    }

    /**
     * Daftar transaksi tabungan lintas rekening, filter pencarian + periode tanggal (inklusif).
     * Debit = my_kode_trans 200 (penarikan), kredit = sisanya — konsisten dengan detail()/statement().
     *
     * @param  string  $tglAwal  Y-m-d (sudah tervalidasi, <= $tglAkhir)
     * @param  string  $tglAkhir  Y-m-d
     * @return array{items: LengthAwarePaginator<int, array{tabtrans_id: int, no_rekening: string, nama_nasabah: string, tgl_trans: string, jam: string|null, kode_trans: string, keterangan: string, kuitansi: string|null, no_rekening_vs: string|null, debit: float, kredit: float}>, total_debit: float, total_kredit: float, total_net: float}
     */
    public function transactionList(string $search, string $tglAwal, string $tglAkhir): array
    {
        if ($tglAwal > $tglAkhir) {
            throw new BtmException('Tanggal awal periode tidak boleh melebihi tanggal akhir.');
        }

        $base = Tabtrans::query()
            ->join('tabung', 'tabung.no_rekening', '=', 'tabtrans.no_rekening')
            ->join('nasabah', 'nasabah.nasabah_id', '=', 'tabung.nasabah_id')
            ->whereBetween('tabtrans.tgl_trans', [$tglAwal, $tglAkhir])
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($where) use ($search) {
                    $where->where('tabtrans.no_rekening', 'like', "%{$search}%")
                        ->orWhere('nasabah.nama_nasabah', 'like', "%{$search}%")
                        ->orWhere('tabtrans.kuitansi', 'like', "%{$search}%")
                        ->orWhere('tabtrans.keterangan', 'like', "%{$search}%");
                });
            });

        $totals = (clone $base)
            ->selectRaw('SUM(CASE WHEN tabtrans.my_kode_trans = 200 THEN tabtrans.pokok + COALESCE(tabtrans.adm, 0) ELSE 0 END) AS total_debit')
            ->selectRaw('SUM(CASE WHEN tabtrans.my_kode_trans <> 200 THEN tabtrans.pokok ELSE 0 END) AS total_kredit')
            ->first();

        $items = $base
            ->select(
                'tabtrans.tabtrans_id',
                'tabtrans.no_rekening',
                'tabtrans.tgl_trans',
                'tabtrans.jam',
                'tabtrans.kode_trans',
                'tabtrans.my_kode_trans',
                'tabtrans.pokok',
                'tabtrans.adm',
                'tabtrans.kuitansi',
                'tabtrans.keterangan',
                'tabtrans.no_rekening_vs',
                'nasabah.nama_nasabah',
            )
            ->orderByDesc('tabtrans.tgl_trans')
            ->orderByDesc('tabtrans.tabtrans_id')
            ->paginate(25)
            ->withQueryString()
            ->through(function (Tabtrans $row): array {
                $isDebit = (int) $row->my_kode_trans === 200;
                $pokok = (float) $row->pokok;
                $adm = (float) $row->adm;
                $debitAmount = $isDebit ? round($pokok + $adm, 2) : 0.0;

                return [
                    'tabtrans_id' => (int) $row->tabtrans_id,
                    'no_rekening' => (string) $row->no_rekening,
                    'nama_nasabah' => (string) LegacyText::fromLatin($row->nama_nasabah),
                    'tgl_trans' => (string) $row->tgl_trans,
                    'jam' => $row->jam !== null ? substr((string) $row->jam, 0, 8) : null,
                    'kode_trans' => (string) $row->kode_trans,
                    'keterangan' => (string) $row->keterangan,
                    'kuitansi' => $row->kuitansi,
                    'no_rekening_vs' => $row->no_rekening_vs,
                    'debit' => $debitAmount,
                    'kredit' => $isDebit ? 0.0 : $pokok,
                ];
            });

        $totalDebit = round((float) ($totals->total_debit ?? 0), 2);
        $totalKredit = round((float) ($totals->total_kredit ?? 0), 2);

        return [
            'items' => $items,
            'total_debit' => $totalDebit,
            'total_kredit' => $totalKredit,
            'total_net' => round($totalKredit - $totalDebit, 2),
        ];
    }

    /**
     * @return array{selected: ?Nasabah, results: \Illuminate\Database\Eloquent\Collection<int, Nasabah>, produk: \Illuminate\Database\Eloquent\Collection<int, TabProduk>, integrasi: Collection<int, array{kode_integrasi: string, deskripsi_integrasi: string}>}
     */
    public function creationContext(string $search = '', string $customerId = ''): array
    {
        $selected = $customerId !== '' ? Nasabah::query()->find($customerId) : null;

        $results = (new Nasabah)->newCollection();
        if ($search !== '') {
            $results = Nasabah::query()
                ->select(['nasabah_id', 'nama_nasabah', 'alamat', 'jenis_kelamin'])
                ->where(function ($query) use ($search) {
                    $query->where('nama_nasabah', 'like', "%{$search}%")
                        ->orWhere('nasabah_id', 'like', "%{$search}%");
                })
                // NULL = data lama terverifikasi; hanya '0' yang menunggu verifikasi.
                ->where(fn ($query) => $query->whereNull('verifikasi')->orWhere('verifikasi', '!=', '0'))
                ->orderBy('nasabah_id')
                ->limit(20)
                ->get();
        }

        $products = TabProduk::query()
            ->orderBy('kode_produk')
            ->get(['kode_produk', 'deskripsi_produk', 'suku_bunga_default', 'setoran_minimum_default', 'saldo_minimum_default']);

        $integrasi = DB::connection('legacy')
            ->table('tab_integrasi')
            ->orderBy('kode_integrasi')
            ->get(['kode_integrasi', 'deskripsi_integrasi'])
            ->map(fn ($row): array => [
                'kode_integrasi' => (string) $row->kode_integrasi,
                'deskripsi_integrasi' => (string) LegacyText::fromLatin($row->deskripsi_integrasi),
            ]);

        return [
            'selected' => $selected,
            'results' => $results,
            'produk' => $products,
            'integrasi' => $integrasi,
        ];
    }

    /**
     * @return array{tabung: Tabung, mutasi: LengthAwarePaginator<int, Tabtrans>, produk: array<string, mixed>|null, total_debit: float, total_kredit: float, filters: array{dari: ?string, sampai: ?string}}
     */
    public function detail(string $accountNumber, ?string $dari = null, ?string $sampai = null): array
    {
        $dari = $dari !== null && trim($dari) !== '' ? trim($dari) : null;
        $sampai = $sampai !== null && trim($sampai) !== '' ? trim($sampai) : null;
        if ($dari !== null && $sampai !== null && $dari > $sampai) {
            throw new BtmException('Tanggal awal periode tidak boleh melebihi tanggal akhir.');
        }
        $account = Tabung::query()
            ->with('nasabah:nasabah_id,nama_nasabah')
            ->where('no_rekening', $accountNumber)
            ->firstOrFail();

        $all = Tabtrans::query()
            ->where('no_rekening', $accountNumber)
            ->orderBy('tgl_trans')
            ->orderBy('tabtrans_id')
            ->get(['tabtrans_id', 'my_kode_trans', 'pokok', 'adm']);

        $net = 0.0;
        foreach ($all as $row) {
            $net += (int) $row->my_kode_trans === 200
                ? -((float) $row->pokok + (float) $row->adm)
                : (float) $row->pokok;
        }

        $saldo = round((float) $account->saldo_akhir - $net, 2);
        $calculated = [];
        $totalDebit = 0.0;
        $totalKredit = 0.0;

        foreach ($all as $row) {
            $isDebit = (int) $row->my_kode_trans === 200;
            $pokok = (float) $row->pokok;
            $debit = $isDebit ? round($pokok + (float) $row->adm, 2) : 0.0;
            $kredit = $isDebit ? 0.0 : $pokok;
            $totalDebit = round($totalDebit + $debit, 2);
            $totalKredit = round($totalKredit + $kredit, 2);
            $saldo = round($saldo + $kredit - $debit, 2);

            $calculated[(int) $row->tabtrans_id] = [
                'debit' => $debit,
                'kredit' => $kredit,
                'saldo' => $saldo,
            ];
        }

        $transactions = Tabtrans::query()
            ->where('no_rekening', $accountNumber)
            ->when($dari !== null, fn ($query) => $query->where('tgl_trans', '>=', $dari))
            ->when($sampai !== null, fn ($query) => $query->where('tgl_trans', '<=', $sampai))
            ->orderByDesc('tgl_trans')
            ->orderByDesc('tabtrans_id')
            ->paginate(25)
            ->withQueryString();

        $transactions->getCollection()->transform(function (Tabtrans $row) use ($calculated): Tabtrans {
            $calc = $calculated[(int) $row->tabtrans_id] ?? ['debit' => 0.0, 'kredit' => 0.0, 'saldo' => 0.0];
            $row->setAttribute('debit', $calc['debit']);
            $row->setAttribute('kredit', $calc['kredit']);
            $row->setAttribute('saldo', $calc['saldo']);

            return $row;
        });

        $product = TabProduk::query()->where('kode_produk', $account->kode_produk)->first();

        return [
            'tabung' => $account,
            'mutasi' => $transactions,
            'produk' => $product?->only(['kode_produk', 'deskripsi_produk', 'saldo_minimum_default', 'setoran_minimum_default']),
            'total_debit' => $totalDebit,
            'total_kredit' => $totalKredit,
            'filters' => ['dari' => $dari, 'sampai' => $sampai],
        ];
    }

    /**
     * Data rekening koran: mutasi satu rekening pada periode tanggal (inklusif),
     * urut kronologis, lengkap dengan saldo berjalan.
     *
     * Saldo berjalan dihitung mundur dari saldo_akhir tabung sehingga mutasi
     * di luar periode (sebelum tgl awal / sesudah tgl akhir) tidak menggeser
     * saldo di dalam periode.
     *
     * @param  string|null  $tglAwal  Y-m-d; default tgl_register rekening.
     * @param  string|null  $tglAkhir  Y-m-d; default hari ini.
     * @return array{tabung: Tabung, produk: array<string, mixed>|null, periode: array{awal: string, akhir: string}, saldo_awal: float, saldo_akhir_periode: float, total_debit: float, total_kredit: float, rows: list<array<string, mixed>>}
     */
    public function statement(string $noRekening, ?string $tglAwal, ?string $tglAkhir): array
    {
        $account = Tabung::query()
            ->with('nasabah:nasabah_id,nama_nasabah')
            ->where('no_rekening', $noRekening)
            ->firstOrFail();

        $tglAwal ??= (string) $account->tgl_register;
        $tglAkhir ??= date('Y-m-d');

        if ($tglAwal > $tglAkhir) {
            throw new BtmException('Tanggal awal periode tidak boleh melebihi tanggal akhir.');
        }

        $all = Tabtrans::query()
            ->where('no_rekening', $noRekening)
            ->orderBy('tgl_trans')
            ->orderBy('tabtrans_id')
            ->get(['tabtrans_id', 'tgl_trans', 'jam', 'kode_trans', 'my_kode_trans', 'pokok', 'adm', 'kuitansi', 'keterangan', 'tob', 'no_rekening_vs']);

        $netPeriode = 0.0;
        $netSetelahAkhir = 0.0;
        $inPeriod = [];
        foreach ($all as $row) {
            $tgl = (string) $row->tgl_trans;
            $delta = (int) $row->my_kode_trans === 200
                ? -((float) $row->pokok + (float) $row->adm)
                : (float) $row->pokok;

            if ($tgl > $tglAkhir) {
                $netSetelahAkhir = round($netSetelahAkhir + $delta, 2);
            } elseif ($tgl >= $tglAwal) {
                $netPeriode = round($netPeriode + $delta, 2);
                $inPeriod[] = $row;
            }
            // sebelum tgl awal: sudah termasuk dalam saldo awal.
        }

        $saldo = round((float) $account->saldo_akhir - $netSetelahAkhir - $netPeriode, 2);
        $saldoAwal = $saldo;
        $totalDebit = 0.0;
        $totalKredit = 0.0;
        $rows = [];

        foreach ($inPeriod as $row) {
            $isDebit = (int) $row->my_kode_trans === 200;
            $pokok = (float) $row->pokok;
            $debit = $isDebit ? round($pokok + (float) $row->adm, 2) : 0.0;
            $kredit = $isDebit ? 0.0 : $pokok;
            $totalDebit = round($totalDebit + $debit, 2);
            $totalKredit = round($totalKredit + $kredit, 2);
            $saldo = round($saldo + $kredit - $debit, 2);

            $rows[] = [
                'tabtrans_id' => (int) $row->tabtrans_id,
                'tgl_trans' => (string) $row->tgl_trans,
                'jam' => $row->jam !== null ? substr((string) $row->jam, 0, 8) : null,
                'kode_trans' => (string) $row->kode_trans,
                'keterangan' => (string) $row->keterangan,
                'kuitansi' => $row->kuitansi,
                'tob' => $row->tob,
                'no_rekening_vs' => $row->no_rekening_vs,
                'debit' => $debit,
                'kredit' => $kredit,
                'saldo' => $saldo,
            ];
        }

        $product = TabProduk::query()->where('kode_produk', $account->kode_produk)->first();

        return [
            'tabung' => $account,
            'produk' => $product?->only(['kode_produk', 'deskripsi_produk']),
            'periode' => ['awal' => $tglAwal, 'akhir' => $tglAkhir],
            'saldo_awal' => $saldoAwal,
            'saldo_akhir_periode' => $saldo,
            'total_debit' => $totalDebit,
            'total_kredit' => $totalKredit,
            'rows' => $rows,
        ];
    }

    public function open(
        string $customerId,
        float $initialDeposit,
        string $date,
        int $userId,
        ?string $productCode = null,
        ?string $time = null,
        ?string $kodeIntegrasi = null,
        float $adm = 0,
        ?string $kuitansi = null,
    ): Tabung {
        if ($initialDeposit < 0) {
            throw new BtmException('Setoran awal tidak boleh negatif.');
        }

        $adm = round($adm, 2);
        if ($adm < 0) {
            throw new BtmException('Biaya administrasi tidak boleh negatif.');
        }
        if ($adm > 0 && $initialDeposit <= 0) {
            throw new BtmException('Biaya administrasi tidak bisa dipungut tanpa setoran awal.');
        }

        $this->validateKuitansi($kuitansi);
        $this->settings->assertTransactionDate($date, 'Buka rekening');

        $productCode = $productCode ?: BtmSetting::get('produk_tabungan_default', '100');
        $kodeIntegrasi = $kodeIntegrasi !== null ? trim($kodeIntegrasi) : null;
        if ($kodeIntegrasi === '') {
            $kodeIntegrasi = null;
        }
        if ($kodeIntegrasi !== null && mb_strlen($kodeIntegrasi) > 3) {
            throw new BtmException('Kode integrasi tabungan maksimal 3 karakter.');
        }

        return LegacyLock::run(self::LOCK_TABLES, function () use ($customerId, $initialDeposit, $date, $userId, $productCode, $time, $kodeIntegrasi, $adm, $kuitansi) {
            $conn = DB::connection('legacy');

            $customerRow = Nasabah::query()->where('nasabah_id', $customerId)->first();
            if (! $customerRow) {
                throw new BtmException("Nasabah {$customerId} tidak ditemukan.");
            }
            if (trim((string) $customerRow->verifikasi) === '0') {
                throw new BtmException("Nasabah {$customerId} belum diverifikasi. Verifikasi data nasabah terlebih dahulu.");
            }

            $product = TabProduk::query()->where('kode_produk', $productCode)->first();
            if (! $product) {
                throw new BtmException("Produk tabungan {$productCode} tidak ditemukan.");
            }

            $integrasiCodes = $conn->table('tab_integrasi')
                ->orderBy('kode_integrasi')
                ->pluck('kode_integrasi')
                ->map(fn ($code): string => trim((string) $code))
                ->all();

            if ($kodeIntegrasi === null && $integrasiCodes !== []) {
                throw new BtmException('Kode integrasi tabungan wajib dipilih.');
            }
            if ($kodeIntegrasi !== null && ! in_array($kodeIntegrasi, $integrasiCodes, true)) {
                throw new BtmException("Kode integrasi tabungan {$kodeIntegrasi} tidak ditemukan di tab_integrasi.");
            }

            $integrasi = $this->integrationRow($conn, $kodeIntegrasi);

            $verifikasi = $this->settings->tabVerifikasiRekening();
            if ($verifikasi === '0' && $initialDeposit > 0) {
                throw new BtmException('Rekening tabungan baru belum diverifikasi; setoran awal tidak dapat dilakukan sebelum verifikasi.');
            }

            if ($initialDeposit > 0) {
                $this->cashAccount($product, $integrasi);
                $this->liabilityAccount($product, $integrasi);
                if ($adm > 0) {
                    $this->admAccount($product, $integrasi);
                }
            }

            $officeCode = (string) BtmSetting::get('kode_kantor', '06');
            $accountNumber = $this->nextAccountNumber($conn, $officeCode, (string) $product->kode_produk);

            $account = new Tabung;
            $account->no_rekening = $accountNumber;
            $account->nasabah_id = $customerRow->nasabah_id;
            $account->kode_produk = $product->kode_produk;
            $account->kode_integrasi = $kodeIntegrasi;
            $account->suku_bunga = $product->suku_bunga_default ?? 0;
            $account->persen_pph = $product->pph_default ?? 0;
            $account->tgl_register = $date;
            $account->saldo_akhir = 0;
            $account->kode_bi_pemilik = (string) $this->settings->get('SYS_KODE_BI_PEMILIK_DEFAULT', '874');
            $account->kode_group1 = '001';
            $account->kode_group2 = '001';
            $account->kode_group3 = '001';
            $account->adm_per_bln = 0;
            $account->verifikasi = $verifikasi;
            $account->status = 1;
            $account->kode_kantor = $officeCode;
            $account->userid = $userId;
            $account->save();

            if ($initialDeposit > 0) {
                $this->postCashDeposit($account, $customerRow, $product, $integrasi, $initialDeposit, $date, $userId, $time ?? date('H:i:s'), $adm, $kuitansi);
            }

            return $account->fresh();
        });
    }

    /**
     * Transaksi setoran utama yang dibuat saat buka rekening dengan setoran awal.
     */
    public function openingDepositTransaction(string $noRekening): ?Tabtrans
    {
        return Tabtrans::query()
            ->where('no_rekening', $noRekening)
            ->where('kode_trans', '100')
            ->orderByDesc('tabtrans_id')
            ->first();
    }

    public function depositCash(
        string $noRekening,
        float $nominal,
        string $tgl,
        int $userId,
        ?string $jam = null,
        float $adm = 0,
        ?string $kuitansi = null,
    ): Tabtrans {
        if ($nominal <= 0) {
            throw new BtmException('Nominal setoran harus lebih dari 0.');
        }

        $adm = round($adm, 2);
        if ($adm < 0) {
            throw new BtmException('Biaya administrasi tidak boleh negatif.');
        }

        $this->validateKuitansi($kuitansi);
        $this->settings->assertTransactionDate($tgl, 'Setoran');

        return LegacyLock::run(self::LOCK_TABLES, function () use ($noRekening, $nominal, $tgl, $userId, $jam, $adm, $kuitansi) {
            [$rek, $nasabah, $produk, $integrasi] = $this->loadActiveAccount($noRekening);

            return $this->postCashDeposit($rek, $nasabah, $produk, $integrasi, $nominal, $tgl, $userId, $jam ?? date('H:i:s'), $adm, $kuitansi);
        });
    }

    public function withdrawCash(
        string $noRekening,
        float $nominal,
        string $tgl,
        int $userId,
        ?string $jam = null,
        float $adm = 0,
        ?string $kuitansi = null,
    ): Tabtrans {
        if ($nominal <= 0) {
            throw new BtmException('Nominal penarikan harus lebih dari 0.');
        }

        $adm = round($adm, 2);
        if ($adm < 0) {
            throw new BtmException('Biaya administrasi tidak boleh negatif.');
        }

        $this->validateKuitansi($kuitansi);
        $this->settings->assertTransactionDate($tgl, 'Penarikan');

        return LegacyLock::run(self::LOCK_TABLES, function () use ($noRekening, $nominal, $tgl, $userId, $jam, $adm, $kuitansi) {
            $conn = DB::connection('legacy');
            [$rek, $nasabah, $produk, $integrasi] = $this->loadActiveAccount($noRekening);
            $nominal = round($nominal, 2);

            $saldo = (float) $rek->saldo_akhir;
            $minimum = $this->accountMinimum($rek, $produk);
            $totalDebit = round($nominal + $adm, 2);
            if (round($saldo - $totalDebit, 2) < $minimum - 0.001) {
                throw SaldoTidakCukupException::make($saldo, $totalDebit, $minimum);
            }

            $cashAccount = $this->cashAccount($produk, $integrasi);
            $liabilityAccount = $this->liabilityAccount($produk, $integrasi);
            $admAccount = $adm > 0 ? $this->admAccount($produk, $integrasi) : null;

            $kantor = (string) BtmSetting::get('kode_kantor', '06');
            $commonId = IdGenerator::next();
            $jamResolved = $jam ?? date('H:i:s');

            if ($adm > 0) {
                $this->postAdminFee(
                    $conn, $rek, $nasabah, $adm, $tgl, $userId, $jamResolved,
                    $kantor, (string) $liabilityAccount, (string) $admAccount, $commonId,
                    'Adm Penarikan Tabungan Tunai',
                );
            }

            $id = IdGenerator::next();
            $kuitansiResolved = trim((string) $kuitansi);
            $nama = (string) $nasabah->nama_nasabah;
            $keterangan = "Pengambilan Tabungan Tunai an: {$rek->no_rekening} {$nama}";

            $conn->table('tabtrans')->insert([
                'tabtrans_id' => $id,
                'common_id' => $commonId,
                'tgl_trans' => $tgl,
                'no_rekening' => $rek->no_rekening,
                'kode_trans' => '200',
                'my_kode_trans' => 200,
                'sandi_trans' => $this->sandiTrans($conn, '200'),
                'pokok' => $nominal,
                'adm' => 0,
                'kuitansi' => $kuitansiResolved,
                'userid' => $userId,
                'keterangan' => LegacyText::cut($keterangan, 120),
                'verifikasi' => $this->settings->tabVerifikasiTransaksi(),
                'tob' => 'T',
                'kode_perk_ob' => '',
                'no_rekening_vs' => '',
                'posted_to_gl' => 1,
                'kode_kantor' => $kantor,
                'adm_penutupan' => $adm,
                'jam' => $jamResolved,
            ]);

            $conn->table('tabung')->where('no_rekening', $rek->no_rekening)->update([
                'saldo_akhir' => round($saldo - $totalDebit, 2),
            ]);

            $rows = [
                ['kode_perk' => $liabilityAccount, 'debet' => $nominal, 'kredit' => 0],
                ['kode_perk' => $cashAccount, 'debet' => 0, 'kredit' => $nominal],
            ];

            $this->journal->post($id, 'TAB', $tgl, $keterangan, $rows, $userId, $kuitansiResolved);

            return Tabtrans::query()->find($id);
        });
    }

    /**
     * @return array{keluar: Tabtrans, masuk: Tabtrans}
     */
    public function transfer(
        string $dariRekening,
        string $keRekening,
        float $nominal,
        string $tgl,
        int $userId,
        ?string $jam = null,
        float $adm = 0,
        ?string $kuitansiKeluar = null,
        ?string $kuitansiMasuk = null,
    ): array {
        if ($nominal <= 0) {
            throw new BtmException('Nominal transfer harus lebih dari 0.');
        }

        if ($dariRekening === $keRekening) {
            throw new BtmException('Rekening sumber dan tujuan tidak boleh sama.');
        }

        $adm = round($adm, 2);
        if ($adm < 0) {
            throw new BtmException('Biaya administrasi tidak boleh negatif.');
        }

        $this->validateKuitansi($kuitansiKeluar);
        $this->validateKuitansi($kuitansiMasuk);

        $keluarTrim = $kuitansiKeluar !== null ? trim($kuitansiKeluar) : '';
        $masukTrim = $kuitansiMasuk !== null ? trim($kuitansiMasuk) : '';
        if ($keluarTrim !== '' && $masukTrim !== '' && $keluarTrim === $masukTrim) {
            throw new BtmException('No. kuitansi keluar dan masuk tidak boleh sama.');
        }

        $this->settings->assertTransactionDate($tgl, 'Transfer');

        return LegacyLock::run(self::LOCK_TABLES, function () use ($dariRekening, $keRekening, $nominal, $tgl, $userId, $jam, $adm, $kuitansiKeluar, $kuitansiMasuk) {
            $conn = DB::connection('legacy');
            $nominal = round($nominal, 2);
            $jam ??= date('H:i:s');
            $kantor = (string) BtmSetting::get('kode_kantor', '06');

            [$src, $nasabahSrc, $produkSrc, $integrasiSrc] = $this->loadActiveAccount($dariRekening);
            [$dst, $nasabahDst, $produkDst, $integrasiDst] = $this->loadActiveAccount($keRekening);

            $saldoSrc = (float) $src->saldo_akhir;
            $minimum = $this->accountMinimum($src, $produkSrc);
            $totalDebit = round($nominal + $adm, 2);
            if (round($saldoSrc - $totalDebit, 2) < $minimum - 0.001) {
                throw SaldoTidakCukupException::make($saldoSrc, $totalDebit, $minimum);
            }

            $liabilitySrc = $this->liabilityAccount($produkSrc, $integrasiSrc);
            $liabilityDst = $this->liabilityAccount($produkDst, $integrasiDst);
            $admAccount = $adm > 0 ? $this->admAccount($produkSrc, $integrasiSrc) : null;

            $commonId = IdGenerator::next();
            $idKeluar = IdGenerator::next();
            $idMasuk = IdGenerator::next();
            $kuitansiKeluarResolved = trim((string) $kuitansiKeluar);
            $kuitansiMasukResolved = trim((string) $kuitansiMasuk);
            if ($kuitansiKeluarResolved !== '' && $kuitansiKeluarResolved === $kuitansiMasukResolved) {
                throw new BtmException('No. kuitansi keluar dan masuk tidak boleh sama.');
            }
            $ketKeluar = "Pengambilan OB ke Rekening Tabungan {$dst->no_rekening} an: {$nasabahDst->nama_nasabah}";

            $conn->table('tabtrans')->insert([
                'tabtrans_id' => $idKeluar,
                'common_id' => $commonId,
                'tgl_trans' => $tgl,
                'no_rekening' => $src->no_rekening,
                'kode_trans' => '204',
                'my_kode_trans' => 200,
                'sandi_trans' => $this->sandiTrans($conn, '204'),
                'pokok' => $nominal,
                'adm' => $adm,
                'kuitansi' => $kuitansiKeluarResolved,
                'userid' => $userId,
                'keterangan' => LegacyText::cut($ketKeluar, 120),
                'verifikasi' => $this->settings->tabVerifikasiTransaksi(),
                'tob' => 'O',
                'kode_perk_ob' => $liabilityDst,
                'no_rekening_vs' => $dst->no_rekening,
                'posted_to_gl' => 1,
                'kode_kantor' => $kantor,
                'adm_penutupan' => $adm,
                'jam' => $jam,
            ]);

            $ketMasuk = "Setoran OB dari Rekening Tabungan {$src->no_rekening} an: {$nasabahDst->nama_nasabah}";

            $conn->table('tabtrans')->insert([
                'tabtrans_id' => $idMasuk,
                'common_id' => $commonId,
                'tgl_trans' => $tgl,
                'no_rekening' => $dst->no_rekening,
                'kode_trans' => '104',
                'my_kode_trans' => 100,
                'sandi_trans' => $this->sandiTrans($conn, '104'),
                'pokok' => $nominal,
                'adm' => 0,
                'kuitansi' => $kuitansiMasukResolved,
                'userid' => $userId,
                'keterangan' => LegacyText::cut($ketMasuk, 120),
                'verifikasi' => $this->settings->tabVerifikasiTransaksi(),
                'tob' => 'O',
                'kode_perk_ob' => $liabilitySrc,
                'no_rekening_vs' => $src->no_rekening,
                'posted_to_gl' => 1,
                'kode_kantor' => $kantor,
                'adm_penutupan' => 0,
                'jam' => $jam,
            ]);

            $conn->table('tabung')->where('no_rekening', $src->no_rekening)->update([
                'saldo_akhir' => round($saldoSrc - $totalDebit, 2),
            ]);
            $conn->table('tabung')->where('no_rekening', $dst->no_rekening)->update([
                'saldo_akhir' => round((float) $dst->saldo_akhir + $nominal, 2),
            ]);

            $uraian = "Transfer Antar Tabungan OB {$src->no_rekening} -> {$dst->no_rekening} a.n. {$nasabahSrc->nama_nasabah}";
            $rows = [
                ['kode_perk' => $liabilitySrc, 'debet' => $totalDebit, 'kredit' => 0],
                ['kode_perk' => $liabilityDst, 'debet' => 0, 'kredit' => $nominal],
            ];
            if ($adm > 0) {
                $rows[] = ['kode_perk' => $admAccount, 'debet' => 0, 'kredit' => $adm];
            }
            $this->journal->post($idKeluar, 'TAB', $tgl, $uraian, $rows, $userId, $kuitansiKeluarResolved);

            return [
                'keluar' => Tabtrans::query()->find($idKeluar),
                'masuk' => Tabtrans::query()->find($idMasuk),
            ];
        });
    }

    /**
     * @return array{0: Tabung, 1: Nasabah, 2: TabProduk, 3: ?object}
     */
    private function loadActiveAccount(string $noRekening): array
    {
        $rek = Tabung::query()->where('no_rekening', $noRekening)->first();
        if (! $rek) {
            throw new BtmException("Rekening tabungan {$noRekening} tidak ditemukan.");
        }

        if (trim((string) $rek->verifikasi) === '0') {
            throw new BtmException("Rekening tabungan {$noRekening} belum diverifikasi.");
        }

        if ((int) $rek->status !== 1) {
            throw RekeningTutupException::make($noRekening);
        }

        $nasabah = Nasabah::query()->where('nasabah_id', $rek->nasabah_id)->first();
        if (! $nasabah) {
            throw new BtmException("Nasabah {$rek->nasabah_id} untuk rekening {$noRekening} tidak ditemukan.");
        }

        $produk = TabProduk::query()->where('kode_produk', $rek->kode_produk)->first();
        if (! $produk) {
            throw new BtmException("Produk tabungan {$rek->kode_produk} untuk rekening {$noRekening} tidak ditemukan.");
        }

        return [$rek, $nasabah, $produk, $this->integrationRow(DB::connection('legacy'), $rek->kode_integrasi)];
    }

    private function postCashDeposit(
        Tabung $rek,
        Nasabah $nasabah,
        TabProduk $produk,
        ?object $integrasi,
        float $nominal,
        string $tgl,
        int $userId,
        string $jam,
        float $adm = 0,
        ?string $kuitansi = null,
    ): Tabtrans {
        $conn = DB::connection('legacy');
        $nominal = round($nominal, 2);
        $adm = round($adm, 2);
        $cashAccount = $this->cashAccount($produk, $integrasi);
        $liabilityAccount = $this->liabilityAccount($produk, $integrasi);
        $admAccount = $adm > 0 ? $this->admAccount($produk, $integrasi) : null;

        $kantor = (string) BtmSetting::get('kode_kantor', '06');
        $commonId = IdGenerator::next();

        if ($adm > 0) {
            $this->postAdminFee(
                $conn, $rek, $nasabah, $adm, $tgl, $userId, $jam,
                $kantor, (string) $liabilityAccount, (string) $admAccount, $commonId,
                'Adm Setoran Tabungan Tunai',
            );
        }

        $id = IdGenerator::next();
        $kuitansiResolved = trim((string) $kuitansi);
        $nama = (string) $nasabah->nama_nasabah;
        $keterangan = "Setoran Tabungan Tunai an: {$rek->no_rekening} {$nama}";
        $totalPokok = round($nominal + $adm, 2);

        $conn->table('tabtrans')->insert([
            'tabtrans_id' => $id,
            'common_id' => $commonId,
            'tgl_trans' => $tgl,
            'no_rekening' => $rek->no_rekening,
            'kode_trans' => '100',
            'my_kode_trans' => 100,
            'sandi_trans' => $this->sandiTrans($conn, '100'),
            'pokok' => $totalPokok,
            'adm' => 0,
            'kuitansi' => $kuitansiResolved,
            'userid' => $userId,
            'keterangan' => LegacyText::cut($keterangan, 120),
            'verifikasi' => $this->settings->tabVerifikasiTransaksi(),
            'tob' => 'T',
            'kode_perk_ob' => '',
            'no_rekening_vs' => '',
            'posted_to_gl' => 1,
            'kode_kantor' => $kantor,
            'adm_penutupan' => $adm,
            'jam' => $jam,
        ]);

        $conn->table('tabung')->where('no_rekening', $rek->no_rekening)->update([
            'saldo_akhir' => round((float) $rek->saldo_akhir + $nominal, 2),
        ]);

        $rows = [
            ['kode_perk' => $cashAccount, 'debet' => $totalPokok, 'kredit' => 0],
            ['kode_perk' => $liabilityAccount, 'debet' => 0, 'kredit' => $totalPokok],
        ];

        $this->journal->post($id, 'TAB', $tgl, $keterangan, $rows, $userId, $kuitansiResolved);

        return Tabtrans::query()->find($id);
    }

    private function postAdminFee(
        Connection $conn,
        Tabung $rek,
        Nasabah $nasabah,
        float $adm,
        string $tgl,
        int $userId,
        string $jam,
        string $kantor,
        string $liabilityAccount,
        string $admAccount,
        int $commonId,
        string $label,
    ): void {
        $id = IdGenerator::next();
        $keterangan = LegacyText::cut("{$label} an: {$rek->no_rekening} {$nasabah->nama_nasabah}", 120);

        $conn->table('tabtrans')->insert([
            'tabtrans_id' => $id,
            'common_id' => $commonId,
            'tgl_trans' => $tgl,
            'no_rekening' => $rek->no_rekening,
            'kode_trans' => '205',
            'my_kode_trans' => 200,
            'sandi_trans' => '',
            'pokok' => $adm,
            'adm' => 0,
            'kuitansi' => '',
            'userid' => $userId,
            'keterangan' => $keterangan,
            'verifikasi' => $this->settings->tabVerifikasiTransaksi(),
            'tob' => 'O',
            'kode_perk_ob' => '',
            'no_rekening_vs' => '',
            'posted_to_gl' => 1,
            'kode_kantor' => $kantor,
            'adm_penutupan' => 0,
            'jam' => $jam,
        ]);

        $this->journal->post($id, 'TAB', $tgl, $keterangan, [
            ['kode_perk' => $liabilityAccount, 'debet' => $adm, 'kredit' => 0],
            ['kode_perk' => $admAccount, 'debet' => 0, 'kredit' => $adm],
        ], $userId, '');
    }

    private function accountMinimum(Tabung $rek, TabProduk $produk): float
    {
        if ($rek->minimum !== null) {
            return (float) $rek->minimum;
        }

        return (float) ($produk->saldo_minimum_default ?? 0);
    }

    private function cashAccount(TabProduk $produk, ?object $integrasi): string
    {
        $kode = trim((string) ($integrasi->kode_perk_kas ?? ''))
            ?: trim((string) ($produk->kode_perk_kas ?? ''))
            ?: trim((string) BtmSetting::get('kas_perk_tunai', ''));
        if ($kode === '') {
            throw new BtmException("Akun kas tabungan {$produk->kode_produk} belum disetting.");
        }

        return $kode;
    }

    private function liabilityAccount(TabProduk $produk, ?object $integrasi): string
    {
        $kode = trim((string) ($integrasi->kode_perk_hutang_pokok ?? ''))
            ?: trim((string) ($produk->kode_perk_hutang_pokok ?? ''));
        if ($kode === '') {
            throw new BtmException("Akun hutang pokok tabungan {$produk->kode_produk} belum disetting.");
        }

        return $kode;
    }

    private function admAccount(TabProduk $produk, ?object $integrasi): string
    {
        $kode = trim((string) ($integrasi->kode_perk_pend_adm ?? ''))
            ?: trim((string) ($produk->kode_perk_pend_adm ?? ''));
        if ($kode === '') {
            throw new BtmException("Akun pendapatan administrasi tabungan {$produk->kode_produk} belum disetting.");
        }

        return $kode;
    }

    private function integrationRow(Connection $conn, ?string $kodeIntegrasi): ?object
    {
        $kode = trim((string) $kodeIntegrasi);
        if ($kode === '') {
            return null;
        }

        return $conn->table('tab_integrasi')->where('kode_integrasi', $kode)->first();
    }

    private function validateKuitansi(?string $kuitansi): void
    {
        if ($kuitansi !== null && trim($kuitansi) !== '' && mb_strlen(trim($kuitansi)) > 20) {
            throw new BtmException('No. kuitansi maksimal 20 karakter.');
        }
    }

    private function sandiTrans(Connection $conn, string $kodeTrans): string
    {
        $sandi = trim((string) $conn->table('tab_kode_trans')->where('kode_trans', $kodeTrans)->value('sandi_trans_default'));

        return $sandi !== '' ? $sandi : (self::SANDI_TRANS_FALLBACK[$kodeTrans] ?? '');
    }

    private function nextAccountNumber(Connection $conn, string $officeCode, string $productCode): string
    {
        $prefix = $officeCode.'-'.$productCode.'-';
        $width = 6;

        $template = trim((string) BtmSetting::get('tab_template_no_rekening', ''));
        if ($template === '') {
            $template = (string) ($this->settings->templateForBranch($officeCode) ?? '');
        }
        if ($template !== '' && preg_match('/^(.*?)XXX(.*?)\[(\d+)\]$/', $template, $matches)) {
            $prefix = $matches[1].$productCode.$matches[2];
            $width = strlen($matches[3]);
        }

        $position = strlen($prefix) + 1;
        $max = (int) $conn->table('tabung')
            ->where('no_rekening', 'like', $prefix.'%')
            ->selectRaw('COALESCE(MAX(CAST(SUBSTRING(no_rekening, ?) AS UNSIGNED)), 0) AS m', [$position])
            ->value('m');

        $next = $max + 1;
        if (strlen((string) $next) > $width) {
            throw new BtmException("Nomor rekening tabungan untuk prefix {$prefix} sudah habis.");
        }

        return $prefix.str_pad((string) $next, $width, '0', STR_PAD_LEFT);
    }
}
