<?php

namespace Tests\Feature;

use App\Exceptions\AngsuranKelebihanException;
use App\Exceptions\BtmException;
use App\Exceptions\RekeningTutupException;
use App\Models\Kredit;
use App\Models\Perkiraan;
use App\Services\LoanService;
use App\Services\VerificationService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Tests\LegacyTestCase;

class LoanServiceTest extends LegacyTestCase
{
    private const REK = '06-001-000001';

    private function service(): LoanService
    {
        return app(LoanService::class);
    }

    private function createVerifiedDraft(): Kredit
    {
        $draft = $this->service()->createDraft([
            'nasabah_id' => '000001',
            'jml_pinjaman' => 1000000,
            'jml_angsuran' => 100,
            'jml_mark_up' => 100000,
            'kode_integrasi' => '001',
        ], 20025);

        app(VerificationService::class)->verifyKredit($draft->no_rekening, 1);

        return $draft->fresh();
    }

    public function test_draft_pembiayaan_100_hari_menunggu_verifikasi_dan_belum_membuat_jurnal(): void
    {
        $draft = $this->service()->createDraft([
            'nasabah_id' => '000001',
            'jml_pinjaman' => 1000000,
            'jml_angsuran' => 100,
            'jml_mark_up' => 100000,
            'kode_integrasi' => '001',
        ], 20025);

        $this->assertSame('06-001-000002', $draft->no_rekening);
        $this->assertSame('000001', $draft->nasabah_id);
        $this->assertSame(0, (int) $draft->status);
        $this->assertSame('0', $draft->verifikasi);
        $this->assertSame('400', $draft->type_kredit);
        $this->assertSame('001', $draft->kode_integrasi);
        $this->assertSame('H', $draft->satuan_waktu_angsuran);
        $this->assertSame(1, (int) $draft->periode_angsuran);
        $this->assertSame(100, (int) $draft->jml_angsuran);
        $this->assertEquals(1000000, (float) $draft->jml_pinjaman);
        $this->assertEquals(100000, (float) $draft->jml_mark_up);
        $this->assertEquals(0, (float) $draft->suku_bunga_per_tahun);
        $this->assertEquals(0, (float) $draft->perc_denda);
        $this->assertEquals(0, (float) $draft->pokok_saldo_akhir);
        $this->assertNull($draft->tgl_realisasi);
        $this->assertNull($draft->tgl_jatuh_tempo);
        $this->assertSame('06', $draft->kode_kantor);
        $this->assertSame(20025, (int) $draft->userid);

        $this->assertSame(0, DB::connection('legacy')->table('kretrans')->count());
        $this->assertSame(0, DB::connection('legacy')->table('transaksi_master')->count());
        $this->assertEquals(0, (float) Perkiraan::find('1010501')->saldo_akhir);
    }

    public function test_draft_belum_diverifikasi_tidak_dapat_direalisasikan(): void
    {
        $draft = $this->service()->createDraft([
            'nasabah_id' => '000001',
            'jml_pinjaman' => 1000000,
            'jml_angsuran' => 100,
            'jml_mark_up' => 100000,
            'kode_integrasi' => '001',
        ], 20025);

        try {
            $this->service()->disburseDraft($draft->no_rekening, ['tgl' => '2026-12-22'], 20025);
            $this->fail('Seharusnya ditolak karena draft belum diverifikasi.');
        } catch (BtmException $e) {
            $this->assertStringContainsString('belum diverifikasi', $e->getMessage());
        }

        $this->assertSame(0, (int) $draft->fresh()->status);
        $this->assertSame(0, DB::connection('legacy')->table('kretrans')->count());
        $this->assertSame(0, DB::connection('legacy')->table('transaksi_master')->count());
    }

    public function test_realisasi_draft_terverifikasi_membuat_kretrans_jadwal_100_hari_dan_jurnal(): void
    {
        $draft = $this->createVerifiedDraft();

        $kredit = $this->service()->disburseDraft($draft->no_rekening, [
            'tgl' => '2026-12-22',
            'jam' => '09:00:00',
        ], 20025);

        $this->assertSame('06-001-000002', $kredit->no_rekening);
        $this->assertEquals(1000000, (float) $kredit->pokok_saldo_akhir);
        $this->assertSame('2026-12-22', $kredit->tgl_realisasi);
        $this->assertSame('2027-04-17', $kredit->tgl_jatuh_tempo);
        $this->assertSame(1, (int) $kredit->status);
        $this->assertSame('1', $kredit->verifikasi);
        $this->assertSame('06', $kredit->kode_kantor);
        $this->assertSame(20025, (int) $kredit->userid);

        $trx = DB::connection('legacy')->table('kretrans')->where('kretrans_id', 1001)->first();
        $this->assertNotNull($trx);
        $this->assertSame('06-001-000002', $trx->no_rekening);
        $this->assertSame('100', $trx->kode_trans);
        $this->assertSame(100, (int) $trx->my_kode_trans);
        $this->assertEquals(1000000, (float) $trx->pokok);
        $this->assertSame('K-1001', $trx->kuitansi);
        $this->assertSame('Kode 100 - Pencairan Kredit Tunai a.n. NASABAH UJI', $trx->keterangan);
        $this->assertSame('1', $trx->verifikasi);
        $this->assertSame('T', $trx->tob);
        $this->assertSame(1, (int) $trx->posted_to_gl);
        $this->assertSame('06', $trx->kode_kantor);
        $this->assertSame('09:00:00', $trx->jam);
        $this->assertSame(100, (int) $trx->jkw);
        $this->assertEquals(0, (float) $trx->suku_bunga);

        // Jadwal angsuran harian 100 baris (pola IBS: my_kode_trans 200 / kode_trans 201).
        $jadwal = DB::connection('legacy')->table('kretrans')
            ->where('no_rekening', $draft->no_rekening)
            ->where('my_kode_trans', 200)
            ->orderBy('angsuran_ke')
            ->get();
        $this->assertCount(100, $jadwal);

        $first = $jadwal->first();
        $this->assertSame(1005, (int) $first->kretrans_id);
        $this->assertSame('2026-12-23', $first->tgl_trans);
        $this->assertSame(1, (int) $first->angsuran_ke);
        $this->assertEquals(10000, (float) $first->pokok);
        $this->assertEquals(1000, (float) $first->bunga);
        $this->assertNull($first->denda);
        $this->assertSame('Tagihan Ke 1', $first->keterangan);
        $this->assertSame('201', $first->kode_trans);
        $this->assertSame('1', $first->verifikasi);
        $this->assertSame(20025, (int) $first->userid);
        $this->assertNull($first->kode_kantor);
        $this->assertSame(1, (int) $first->posted_to_gl);
        $this->assertNull($first->kuitansi);

        $last = $jadwal->last();
        $this->assertSame(1104, (int) $last->kretrans_id);
        $this->assertSame('2027-04-01', $last->tgl_trans);
        $this->assertSame(100, (int) $last->angsuran_ke);
        $this->assertEquals(10000, (float) $last->pokok);
        $this->assertEquals(1000, (float) $last->bunga);
        $this->assertSame('Tagihan Ke 100', $last->keterangan);

        // Jurnal: D 1010501 (kre_integrasi 001) 1.000.000 · K kas 1.000.000
        $master = DB::connection('legacy')->table('transaksi_master')->where('trans_id', 1002)->first();
        $this->assertNotNull($master);
        $this->assertSame('KRE', $master->kode_jurnal);
        $this->assertSame('KRE', $master->modul_id_source);
        $this->assertSame(1001, (int) $master->trans_id_source);
        $this->assertSame('Kode 100 - Pencairan Kredit Tunai a.n. NASABAH UJI', $master->uraian);

        $details = DB::connection('legacy')->table('transaksi_detail')->where('master_id', 1002)->orderBy('trans_id')->get();
        $this->assertCount(2, $details);
        $this->assertSame('1010501', $details[0]->kode_perk);
        $this->assertEquals(1000000, (float) $details[0]->debet);
        $this->assertSame('1010101', $details[1]->kode_perk);
        $this->assertEquals(1000000, (float) $details[1]->kredit);

        $this->assertEquals(1000000, (float) Perkiraan::find('1010501')->saldo_akhir);
        $this->assertEquals(-1000000, (float) Perkiraan::find('1010101')->saldo_akhir);

        // Realisasi hanya boleh sekali.
        try {
            $this->service()->disburseDraft($draft->no_rekening, ['tgl' => '2026-12-23'], 20025);
            $this->fail('Seharusnya ditolak karena sudah direalisasikan.');
        } catch (BtmException $e) {
            $this->assertStringContainsString('status draft', $e->getMessage());
        }
        $this->assertSame(101, DB::connection('legacy')->table('kretrans')->count());
    }

    public function test_ringkasan_dan_pilihan_nasabah_terverifikasi(): void
    {
        Carbon::setTestNow('2026-01-15 10:00:00');

        try {
            $summary = $this->service()->summary();
        } finally {
            Carbon::setTestNow();
        }

        $this->assertSame(1, $summary['active_count']);
        $this->assertSame(0, $summary['draft_count']);
        $this->assertEquals(1000000, $summary['total_pencairan_bulan_ini']);
        $this->assertEquals(12.0, $summary['avg_margin_per_tahun']);

        DB::connection('legacy')->table('nasabah')->insert([
            'nasabah_id' => '000002',
            'nama_nasabah' => 'NASABAH BELUM VERIFIKASI',
            'alamat' => 'Jl. Uji No. 2',
            'jenis_kelamin' => 'P',
            'verifikasi' => '0',
            'kode_kantor' => '06',
            'userid' => 1,
        ]);

        $this->assertCount(1, $this->service()->customerOptions());
        $this->assertSame('000001', $this->service()->customerOptions('Jl. Uji')[0]->nasabah_id);
        $this->assertSame('000001', $this->service()->customerOptions('UJI')[0]->nasabah_id);
    }

    public function test_draft_tanpa_data_valid_ditolak(): void
    {
        foreach ([
            ['nasabah_id' => '000999', 'jml_pinjaman' => 1000, 'jml_angsuran' => 100, 'jml_mark_up' => 100],
            ['nasabah_id' => '000001', 'jml_pinjaman' => 0, 'jml_angsuran' => 100, 'jml_mark_up' => 100],
            ['nasabah_id' => '000001', 'jml_pinjaman' => 1000, 'jml_angsuran' => 0, 'jml_mark_up' => 100],
            ['nasabah_id' => '000001', 'jml_pinjaman' => 1000, 'jml_angsuran' => 100, 'jml_mark_up' => -1],
        ] as $in) {
            try {
                $this->service()->createDraft($in, 1);
                $this->fail('Seharusnya ditolak');
            } catch (BtmException) {
                $this->addToAssertionCount(1);
            }
        }

        $this->assertSame(1, DB::connection('legacy')->table('kredit')->count()); // hanya fixture
        $this->assertSame(0, DB::connection('legacy')->table('kretrans')->count());
        $this->assertSame(0, DB::connection('legacy')->table('transaksi_master')->count());
    }

    public function test_pembayaran_setelah_jadwal_100_hari_menomori_angsuran_dari_transaksi_bayar(): void
    {
        $draft = $this->createVerifiedDraft();
        $noRekening = $draft->no_rekening;
        $this->service()->disburseDraft($noRekening, ['tgl' => '2026-12-22'], 20025);

        $first = $this->service()->payInstallment($noRekening, 10000, 1000, 0, '2026-12-23', 20025);
        $second = $this->service()->payInstallment($noRekening, 10000, 1000, 0, '2026-12-24', 20025);

        $this->assertSame(1, (int) $first->angsuran_ke);
        $this->assertSame(2, (int) $second->angsuran_ke);
        $this->assertEquals(980000, (float) Kredit::find($noRekening)->pokok_saldo_akhir);

        $detail = $this->service()->detail($noRekening);
        $this->assertSame(2, $detail['angsuran_terakhir']);
        $this->assertCount(100, $detail['jadwal']);
        $this->assertSame(3, $detail['trans']->total()); // realisasi + 2 angsuran, tanpa baris jadwal
        $this->assertFalse($detail['trans']->getCollection()->contains('my_kode_trans', 200));
    }

    public function test_angsuran_menulis_kretrans_mengurangi_saldo_dan_membuat_jurnal_tiga_baris(): void
    {
        $trx = $this->service()->payInstallment(self::REK, 50000, 5000, 0, '2026-12-19', 20025, '10:00:00');

        $row = DB::connection('legacy')->table('kretrans')->where('kretrans_id', $trx->kretrans_id)->first();
        $this->assertSame(1001, (int) $row->kretrans_id);
        $this->assertSame('300', $row->kode_trans);
        $this->assertSame(300, (int) $row->my_kode_trans);
        $this->assertSame(1, (int) $row->angsuran_ke);
        $this->assertEquals(50000, (float) $row->pokok);
        $this->assertEquals(5000, (float) $row->bunga);
        $this->assertEquals(0, (float) $row->denda);
        $this->assertSame('K-1001', $row->kuitansi);
        $this->assertSame('Angsuran Ke 1, No Rek: 06-001-000001, NASABAH UJI', $row->keterangan);
        $this->assertSame('1', $row->verifikasi);
        $this->assertSame('T', $row->tob);
        $this->assertSame(1, (int) $row->posted_to_gl);
        $this->assertSame('06', $row->kode_kantor);
        $this->assertSame('10:00:00', $row->jam);
        $this->assertEquals(12, (float) $row->suku_bunga);
        $this->assertSame(10, (int) $row->jkw);

        $kredit = Kredit::find(self::REK);
        $this->assertEquals(950000, (float) $kredit->pokok_saldo_akhir);
        $this->assertSame(1, (int) $kredit->status);

        $master = DB::connection('legacy')->table('transaksi_master')->where('trans_id', 1002)->first();
        $this->assertSame('KRE', $master->kode_jurnal);
        $this->assertSame(1001, (int) $master->trans_id_source);

        $details = DB::connection('legacy')->table('transaksi_detail')->where('master_id', 1002)->orderBy('trans_id')->get();
        $this->assertCount(3, $details);
        $this->assertSame(['1010101', '1010501', '40101'], $details->pluck('kode_perk')->all());
        $this->assertEquals(55000, (float) $details[0]->debet);
        $this->assertEquals(50000, (float) $details[1]->kredit);
        $this->assertEquals(5000, (float) $details[2]->kredit);

        $this->assertEquals(55000, (float) Perkiraan::find('1010101')->saldo_akhir);
        $this->assertEquals(-50000, (float) Perkiraan::find('1010501')->saldo_akhir);
        $this->assertEquals(5000, (float) Perkiraan::find('40101')->saldo_akhir);
    }

    public function test_angsuran_dengan_denda_memakai_akun_denda_dari_kre_integrasi(): void
    {
        $this->service()->payInstallment(self::REK, 0, 5000, 2000, '2026-12-19', 20025);

        $masterId = (int) DB::connection('legacy')->table('transaksi_master')->value('trans_id');
        $details = DB::connection('legacy')->table('transaksi_detail')->where('master_id', $masterId)->orderBy('trans_id')->get();

        $this->assertCount(3, $details);
        $debet = $details->firstWhere('kode_perk', '1010101');
        $this->assertEquals(7000, (float) $debet->debet);
        $this->assertEquals(5000, (float) $details->firstWhere('kode_perk', '40101')->kredit);
        $this->assertEquals(2000, (float) $details->firstWhere('kode_perk', '40108')->kredit);

        // pokok 0 → saldo pokok tetap
        $this->assertEquals(1000000, (float) Kredit::find(self::REK)->pokok_saldo_akhir);
        $this->assertEquals(2000, (float) Perkiraan::find('40108')->saldo_akhir);
    }

    public function test_pelunasan_menutup_kredit_dan_angsuran_berikutnya_ditolak(): void
    {
        $this->service()->payInstallment(self::REK, 100000, 0, 0, '2026-12-19', 20025); // sisa 900.000

        try {
            $this->service()->payInstallment(self::REK, 950000, 0, 0, '2026-12-19', 20025);
            $this->fail('Seharusnya melempar AngsuranKelebihanException');
        } catch (AngsuranKelebihanException $e) {
            $this->assertStringContainsString('melebihi sisa pokok', $e->getMessage());
        }
        $this->assertEquals(900000, (float) Kredit::find(self::REK)->pokok_saldo_akhir);
        $this->assertSame(1, (int) Kredit::find(self::REK)->status);

        $this->service()->payInstallment(self::REK, 900000, 0, 0, '2026-12-20', 20025);
        $kredit = Kredit::find(self::REK);
        $this->assertEquals(0, (float) $kredit->pokok_saldo_akhir);
        $this->assertSame(2, (int) $kredit->status);
        $this->assertSame('2026-12-20', $kredit->tgl_lunas);

        try {
            $this->service()->payInstallment(self::REK, 1000, 0, 0, '2026-12-21', 20025);
            $this->fail('Seharusnya melempar RekeningTutupException');
        } catch (RekeningTutupException) {
            $this->addToAssertionCount(1);
        }
    }

    public function test_angsuran_rekening_tidak_ada_dan_total_nol_ditolak(): void
    {
        try {
            $this->service()->payInstallment('06-001-999999', 1000, 0, 0, '2026-12-19', 20025);
            $this->fail('Seharusnya melempar BtmException');
        } catch (BtmException) {
            $this->addToAssertionCount(1);
        }

        try {
            $this->service()->payInstallment(self::REK, 0, 0, 0, '2026-12-19', 20025);
            $this->fail('Seharusnya melempar BtmException');
        } catch (BtmException) {
            $this->addToAssertionCount(1);
        }

        $this->assertSame(0, DB::connection('legacy')->table('kretrans')->count());
    }
}
