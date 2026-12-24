<?php

namespace App\Services;

use App\Exceptions\BtmException;
use App\Exceptions\RekeningTutupException;
use App\Exceptions\SaldoTidakCukupException;
use App\Legacy\IdGenerator;
use App\Legacy\LegacyLock;
use App\Models\BtmSetting;
use App\Models\Nasabah;
use App\Models\TabProduk;
use App\Models\Tabtrans;
use App\Models\Tabung;
use App\Support\LegacyText;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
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
        'tabung', 'tab_produk', 'nasabah', 'tabtrans', 'transaksi_master', 'transaksi_detail',
    ];

    public function __construct(private readonly JournalService $journal) {}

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
     * @return array{selected: ?Nasabah, results: Collection<int, Nasabah>, produk: Collection<int, TabProduk>}
     */
    public function creationContext(string $search = '', string $customerId = ''): array
    {
        $selected = $customerId !== '' ? Nasabah::query()->find($customerId) : null;

        $results = collect();
        if ($search !== '') {
            $results = Nasabah::query()
                ->select(['nasabah_id', 'nama_nasabah', 'alamat', 'jenis_kelamin'])
                ->where(function ($query) use ($search) {
                    $query->where('nama_nasabah', 'like', "%{$search}%")
                        ->orWhere('nasabah_id', 'like', "%{$search}%");
                })
                ->orderBy('nasabah_id')
                ->limit(20)
                ->get();
        }

        $products = TabProduk::query()
            ->orderBy('kode_produk')
            ->get(['kode_produk', 'deskripsi_produk', 'suku_bunga_default', 'setoran_minimum_default', 'saldo_minimum_default']);

        return [
            'selected' => $selected,
            'results' => $results,
            'produk' => $products,
        ];
    }

    /**
     * @return array{tabung: Tabung, mutasi: LengthAwarePaginator, produk: array<string, mixed>|null}
     */
    public function detail(string $accountNumber): array
    {
        $account = Tabung::query()
            ->with('nasabah:nasabah_id,nama_nasabah')
            ->where('no_rekening', $accountNumber)
            ->firstOrFail();

        $transactions = Tabtrans::query()
            ->where('no_rekening', $accountNumber)
            ->orderByDesc('tabtrans_id')
            ->paginate(25)
            ->withQueryString();

        $product = TabProduk::query()->where('kode_produk', $account->kode_produk)->first();

        return [
            'tabung' => $account,
            'mutasi' => $transactions,
            'produk' => $product?->only(['kode_produk', 'deskripsi_produk', 'saldo_minimum_default', 'setoran_minimum_default']),
        ];
    }

    public function open(
        string $customerId,
        float $initialDeposit,
        string $date,
        int $userId,
        ?string $productCode = null,
        ?string $time = null,
    ): Tabung {
        if ($initialDeposit < 0) {
            throw new BtmException('Setoran awal tidak boleh negatif.');
        }

        $productCode = $productCode ?: BtmSetting::get('produk_tabungan_default', '100');

        return LegacyLock::run(self::LOCK_TABLES, function () use ($customerId, $initialDeposit, $date, $userId, $productCode, $time) {
            $conn = DB::connection('legacy');

            $customerRow = Nasabah::query()->where('nasabah_id', $customerId)->first();
            if (! $customerRow) {
                throw new BtmException("Nasabah {$customerId} tidak ditemukan.");
            }

            $product = TabProduk::query()->where('kode_produk', $productCode)->first();
            if (! $product) {
                throw new BtmException("Produk tabungan {$productCode} tidak ditemukan.");
            }

            $officeCode = BtmSetting::get('kode_kantor', '06');
            $prefix = $officeCode.'-'.$productCode.'-';
            $position = strlen($prefix) + 1;
            $max = (int) $conn->table('tabung')
                ->where('no_rekening', 'like', $prefix.'%')
                ->selectRaw("COALESCE(MAX(CAST(SUBSTRING(no_rekening, {$position}) AS UNSIGNED)), 0) AS m")
                ->value('m');
            $accountNumber = $prefix.sprintf('%06d', $max + 1);

            $account = new Tabung;
            $account->no_rekening = $accountNumber;
            $account->no_alternatif = '';
            $account->nasabah_id = $customerRow->nasabah_id;
            $account->kode_produk = $product->kode_produk;
            $account->suku_bunga = $product->suku_bunga_default ?? 0;
            $account->persen_pph = $product->pph_default ?? 0;
            $account->tgl_register = $date;
            $account->saldo_akhir = 0;
            $account->minimum = $product->saldo_minimum_default ?? 0;
            $account->setoran_minimum = $product->setoran_minimum_default ?? 0;
            $account->status = 1;
            $account->kode_kantor = $officeCode;
            $account->userid = $userId;
            $account->save();

            if ($initialDeposit > 0) {
                $this->postCashDeposit($account, $customerRow, $product, $initialDeposit, $date, $userId, $time ?? date('H:i:s'));
            }

            return $account->fresh();
        });
    }

    public function depositCash(string $noRekening, float $nominal, string $tgl, int $userId, ?string $jam = null): Tabtrans
    {
        if ($nominal <= 0) {
            throw new BtmException('Nominal setoran harus lebih dari 0.');
        }

        return LegacyLock::run(self::LOCK_TABLES, function () use ($noRekening, $nominal, $tgl, $userId, $jam) {
            [$rek, $nasabah, $produk] = $this->loadActiveAccount($noRekening);

            return $this->postCashDeposit($rek, $nasabah, $produk, $nominal, $tgl, $userId, $jam ?? date('H:i:s'));
        });
    }

    public function withdrawCash(string $noRekening, float $nominal, string $tgl, int $userId, ?string $jam = null): Tabtrans
    {
        if ($nominal <= 0) {
            throw new BtmException('Nominal penarikan harus lebih dari 0.');
        }

        return LegacyLock::run(self::LOCK_TABLES, function () use ($noRekening, $nominal, $tgl, $userId, $jam) {
            $conn = DB::connection('legacy');
            [$rek, $nasabah, $produk] = $this->loadActiveAccount($noRekening);
            $nominal = round($nominal, 2);

            $saldo = (float) $rek->saldo_akhir;
            $minimum = (float) ($produk->saldo_minimum_default ?? 0);
            if (round($saldo - $nominal, 2) < $minimum - 0.001) {
                throw SaldoTidakCukupException::make($saldo, $nominal, $minimum);
            }

            $kantor = BtmSetting::get('kode_kantor', '06');
            $id = IdGenerator::next();
            $nama = (string) $nasabah->nama_nasabah;
            $keterangan = "Pengambilan Tabungan Tunai an: {$rek->no_rekening} {$nama}";

            $conn->table('tabtrans')->insert([
                'tabtrans_id' => $id,
                'tgl_trans' => $tgl,
                'no_rekening' => $rek->no_rekening,
                'kode_trans' => '200',
                'my_kode_trans' => 200,
                'pokok' => $nominal,
                'adm' => 0,
                'kuitansi' => 'K-'.$id,
                'userid' => $userId,
                'keterangan' => LegacyText::cut($keterangan, 120),
                'verifikasi' => '1',
                'tob' => 'T',
                'posted_to_gl' => 1,
                'kode_kantor' => $kantor,
                'jam' => $jam ?? date('H:i:s'),
            ]);

            $conn->table('tabung')->where('no_rekening', $rek->no_rekening)->update([
                'saldo_akhir' => round($saldo - $nominal, 2),
                'last_tgl_trans' => $tgl,
            ]);

            $this->journal->post($id, 'TAB', $tgl, $keterangan, [
                ['kode_perk' => $produk->kode_perk_hutang_pokok, 'debet' => $nominal, 'kredit' => 0],
                ['kode_perk' => BtmSetting::get('kas_perk_tunai', '1010101'), 'debet' => 0, 'kredit' => $nominal],
            ], $userId);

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
    ): array {
        if ($nominal <= 0) {
            throw new BtmException('Nominal transfer harus lebih dari 0.');
        }

        if ($dariRekening === $keRekening) {
            throw new BtmException('Rekening sumber dan tujuan tidak boleh sama.');
        }

        return LegacyLock::run(self::LOCK_TABLES, function () use ($dariRekening, $keRekening, $nominal, $tgl, $userId, $jam) {
            $conn = DB::connection('legacy');
            $nominal = round($nominal, 2);
            $jam ??= date('H:i:s');
            $kantor = BtmSetting::get('kode_kantor', '06');

            [$src, $nasabahSrc, $produkSrc] = $this->loadActiveAccount($dariRekening);
            [$dst, $nasabahDst, $produkDst] = $this->loadActiveAccount($keRekening);

            $saldoSrc = (float) $src->saldo_akhir;
            $minimum = (float) ($produkSrc->saldo_minimum_default ?? 0);
            if (round($saldoSrc - $nominal, 2) < $minimum - 0.001) {
                throw SaldoTidakCukupException::make($saldoSrc, $nominal, $minimum);
            }

            $idKeluar = IdGenerator::next();
            $ketKeluar = "Pengambilan OB ke Rekening Tabungan {$dst->no_rekening} an: {$nasabahDst->nama_nasabah}";

            $conn->table('tabtrans')->insert([
                'tabtrans_id' => $idKeluar,
                'tgl_trans' => $tgl,
                'no_rekening' => $src->no_rekening,
                'kode_trans' => '204',
                'my_kode_trans' => 200,
                'pokok' => $nominal,
                'adm' => 0,
                'kuitansi' => 'K-'.$idKeluar,
                'userid' => $userId,
                'keterangan' => LegacyText::cut($ketKeluar, 120),
                'verifikasi' => '1',
                'tob' => 'O',
                'kode_perk_ob' => $produkDst->kode_perk_hutang_pokok,
                'no_rekening_vs' => $dst->no_rekening,
                'posted_to_gl' => 1,
                'kode_kantor' => $kantor,
                'jam' => $jam,
            ]);

            $idMasuk = IdGenerator::next();
            $ketMasuk = "Setoran OB dari Rekening Tabungan {$src->no_rekening} an: {$nasabahDst->nama_nasabah}";

            $conn->table('tabtrans')->insert([
                'tabtrans_id' => $idMasuk,
                'tgl_trans' => $tgl,
                'no_rekening' => $dst->no_rekening,
                'kode_trans' => '104',
                'my_kode_trans' => 100,
                'pokok' => $nominal,
                'adm' => 0,
                'kuitansi' => 'K-'.$idMasuk,
                'userid' => $userId,
                'keterangan' => LegacyText::cut($ketMasuk, 120),
                'verifikasi' => '1',
                'tob' => 'O',
                'kode_perk_ob' => $produkSrc->kode_perk_hutang_pokok,
                'no_rekening_vs' => $src->no_rekening,
                'posted_to_gl' => 1,
                'kode_kantor' => $kantor,
                'jam' => $jam,
            ]);

            $conn->table('tabung')->where('no_rekening', $src->no_rekening)->update([
                'saldo_akhir' => round($saldoSrc - $nominal, 2),
                'last_tgl_trans' => $tgl,
            ]);
            $conn->table('tabung')->where('no_rekening', $dst->no_rekening)->update([
                'saldo_akhir' => round((float) $dst->saldo_akhir + $nominal, 2),
                'last_tgl_trans' => $tgl,
            ]);

            $uraian = "Transfer Antar Tabungan OB {$src->no_rekening} -> {$dst->no_rekening} a.n. {$nasabahSrc->nama_nasabah}";
            $this->journal->post($idKeluar, 'TAB', $tgl, $uraian, [
                ['kode_perk' => $produkSrc->kode_perk_hutang_pokok, 'debet' => $nominal, 'kredit' => 0],
                ['kode_perk' => $produkDst->kode_perk_hutang_pokok, 'debet' => 0, 'kredit' => $nominal],
            ], $userId);

            return [
                'keluar' => Tabtrans::query()->find($idKeluar),
                'masuk' => Tabtrans::query()->find($idMasuk),
            ];
        });
    }

    /**
     * @return array{0: Tabung, 1: Nasabah, 2: TabProduk}
     */
    private function loadActiveAccount(string $noRekening): array
    {
        $rek = Tabung::query()->where('no_rekening', $noRekening)->first();
        if (! $rek) {
            throw new BtmException("Rekening tabungan {$noRekening} tidak ditemukan.");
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

        return [$rek, $nasabah, $produk];
    }

    private function postCashDeposit(
        Tabung $rek,
        Nasabah $nasabah,
        TabProduk $produk,
        float $nominal,
        string $tgl,
        int $userId,
        string $jam,
    ): Tabtrans {
        $conn = DB::connection('legacy');
        $nominal = round($nominal, 2);
        $kantor = BtmSetting::get('kode_kantor', '06');
        $id = IdGenerator::next();
        $nama = (string) $nasabah->nama_nasabah;
        $keterangan = "Setoran Tabungan Tunai an: {$rek->no_rekening} {$nama}";

        $conn->table('tabtrans')->insert([
            'tabtrans_id' => $id,
            'tgl_trans' => $tgl,
            'no_rekening' => $rek->no_rekening,
            'kode_trans' => '100',
            'my_kode_trans' => 100,
            'pokok' => $nominal,
            'adm' => 0,
            'kuitansi' => 'K-'.$id,
            'userid' => $userId,
            'keterangan' => LegacyText::cut($keterangan, 120),
            'verifikasi' => '1',
            'tob' => 'T',
            'posted_to_gl' => 1,
            'kode_kantor' => $kantor,
            'jam' => $jam,
        ]);

        $conn->table('tabung')->where('no_rekening', $rek->no_rekening)->update([
            'saldo_akhir' => round((float) $rek->saldo_akhir + $nominal, 2),
            'last_tgl_trans' => $tgl,
        ]);

        $this->journal->post($id, 'TAB', $tgl, $keterangan, [
            ['kode_perk' => BtmSetting::get('kas_perk_tunai', '1010101'), 'debet' => $nominal, 'kredit' => 0],
            ['kode_perk' => $produk->kode_perk_hutang_pokok, 'debet' => 0, 'kredit' => $nominal],
        ], $userId);

        return Tabtrans::query()->find($id);
    }
}
