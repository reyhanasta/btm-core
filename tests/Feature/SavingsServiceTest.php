<?php

namespace Tests\Feature;

use App\Exceptions\BtmException;
use App\Exceptions\RekeningTutupException;
use App\Exceptions\SaldoTidakCukupException;
use App\Legacy\IbsSettings;
use App\Models\Perkiraan;
use App\Models\Tabung;
use App\Services\SavingsService;
use Illuminate\Support\Facades\DB;
use Tests\LegacyTestCase;

class SavingsServiceTest extends LegacyTestCase
{
    private const REK = '06-100-000001';

    private function service(): SavingsService
    {
        $this->app->instance(IbsSettings::class, new IbsSettings([
            'TAB_TRANSAKSI_BACK_DATE' => 'YA',
            'SYS_AKTIF_TUTUP_TRANSAKSI' => 'TIDAK',
            'SYS_AKTIF_TUTUP_TRANSAKSI_BULANAN' => 'TIDAK',
        ]));
        $this->app->forgetInstance(SavingsService::class);

        return app(SavingsService::class);
    }

    public function test_setoran_tunai_menulis_tabtrans_tabung_dan_jurnal_sesuai_konvensi(): void
    {
        $trx = $this->service()->depositCash(self::REK, 50000, '2026-12-19', 20025, '10:00:00');

        // --- tabtrans ---
        $row = DB::connection('legacy')->table('tabtrans')->where('tabtrans_id', $trx->tabtrans_id)->first();
        $this->assertSame(1002, (int) $row->tabtrans_id);
        $this->assertSame(1001, (int) $row->common_id);
        $this->assertSame('2026-12-19', $row->tgl_trans);
        $this->assertSame(self::REK, $row->no_rekening);
        $this->assertSame('100', $row->kode_trans);
        $this->assertSame(100, (int) $row->my_kode_trans);
        $this->assertSame('01', $row->sandi_trans);
        $this->assertEquals(50000, (float) $row->pokok);
        $this->assertEquals(0, (float) $row->adm);
        $this->assertSame('', $row->kuitansi);
        $this->assertSame(20025, (int) $row->userid);
        $this->assertSame('Setoran Tabungan Tunai an: 06-100-000001 NASABAH UJI', $row->keterangan);
        $this->assertSame('1', $row->verifikasi);
        $this->assertSame('T', $row->tob);
        $this->assertSame(1, (int) $row->posted_to_gl);
        $this->assertSame('06', $row->kode_kantor);
        $this->assertSame('10:00:00', $row->jam);

        // --- tabung ---
        $rek = Tabung::find(self::REK);
        $this->assertEquals(150000, (float) $rek->saldo_akhir); // 100.000 + 50.000
        $this->assertNull($rek->last_tgl_trans); // IBS tidak mengisi last_tgl_trans

        // --- jurnal: master 1003, detail 1004 (D kas) + 1005 (K hutang pokok) ---
        $master = DB::connection('legacy')->table('transaksi_master')->where('trans_id', 1003)->first();
        $this->assertNotNull($master);
        $this->assertSame('TAB', $master->kode_jurnal);
        $this->assertSame('TAB', $master->modul_id_source);
        $this->assertSame(1002, (int) $master->trans_id_source);
        $this->assertSame('Setoran Tabungan Tunai an: 06-100-000001 NASABAH UJI', $master->uraian);
        $this->assertSame(20025, (int) $master->userid);

        $details = DB::connection('legacy')->table('transaksi_detail')->where('master_id', 1003)->orderBy('trans_id')->get();
        $this->assertCount(2, $details);
        $this->assertSame([1004, 1005], $details->pluck('trans_id')->map(fn ($value) => (int) $value)->all());
        $this->assertSame(['1010101', '20101'], $details->pluck('kode_perk')->all());
        $this->assertEquals(50000, (float) $details[0]->debet);
        $this->assertEquals(0, (float) $details[0]->kredit);
        $this->assertEquals(0, (float) $details[1]->debet);
        $this->assertEquals(50000, (float) $details[1]->kredit);

        // --- perkiraan bergerak lewat trigger ---
        $this->assertEquals(50000, (float) Perkiraan::find('1010101')->saldo_akhir);
        $this->assertEquals(50000, (float) Perkiraan::find('20101')->saldo_akhir);
    }

    public function test_penarikan_tunai_berhasil_dan_saldo_bergerak(): void
    {
        $trx = $this->service()->withdrawCash(self::REK, 90000, '2026-12-19', 20025, '11:00:00');

        $row = DB::connection('legacy')->table('tabtrans')->where('tabtrans_id', $trx->tabtrans_id)->first();
        $this->assertSame('200', $row->kode_trans);
        $this->assertSame(200, (int) $row->my_kode_trans);
        $this->assertSame('02', $row->sandi_trans);
        $this->assertEquals(90000, (float) $row->pokok);
        $this->assertSame('Pengambilan Tabungan Tunai an: 06-100-000001 NASABAH UJI', $row->keterangan);

        $this->assertEquals(10000, (float) Tabung::find(self::REK)->saldo_akhir); // 100.000 − 90.000 = saldo minimum

        $masterId = (int) DB::connection('legacy')->table('transaksi_master')->value('trans_id');
        $details = DB::connection('legacy')->table('transaksi_detail')->where('master_id', $masterId)->orderBy('trans_id')->get();
        $this->assertCount(2, $details);
        $this->assertSame('20101', $details[0]->kode_perk);
        $this->assertEquals(90000, (float) $details[0]->debet);
        $this->assertSame('1010101', $details[1]->kode_perk);
        $this->assertEquals(90000, (float) $details[1]->kredit);

        // HARTA turun 90.000 (saldo debet-positif: 0 − 90.000), KEWAJIBAN turun 90.000
        $this->assertEquals(-90000, (float) Perkiraan::find('1010101')->saldo_akhir);
        $this->assertEquals(-90000, (float) Perkiraan::find('20101')->saldo_akhir);
    }

    public function test_penarikan_melebihi_saldo_minimum_ditolak_tanpa_menulis(): void
    {
        try {
            $this->service()->withdrawCash(self::REK, 95000, '2026-12-19', 20025, '11:00:00');
            $this->fail('Seharusnya melempar SaldoTidakCukupException');
        } catch (SaldoTidakCukupException $e) {
            $this->assertStringContainsString('Saldo tidak cukup', $e->getMessage());
        }

        $conn = DB::connection('legacy');
        $this->assertSame(0, $conn->table('tabtrans')->count());
        $this->assertSame(0, $conn->table('transaksi_master')->count());
        $this->assertEquals(100000, (float) Tabung::find(self::REK)->saldo_akhir);
        $this->assertSame(1000, (int) $conn->table('my_id_generator')->value('next_id'));
    }

    public function test_operasi_pada_rekening_tutup_ditolak(): void
    {
        DB::connection('legacy')->table('tabung')->where('no_rekening', self::REK)->update(['status' => 2]);

        try {
            $this->service()->depositCash(self::REK, 50000, '2026-12-19', 20025);
            $this->fail('Seharusnya melempar RekeningTutupException');
        } catch (RekeningTutupException) {
            $this->addToAssertionCount(1);
        }

        $this->assertSame(0, DB::connection('legacy')->table('tabtrans')->count());
    }

    public function test_operasi_pada_rekening_tidak_ada_ditolak(): void
    {
        $this->expectException(BtmException::class);
        $this->service()->depositCash('06-100-999999', 10000, '2026-12-19', 20025);
    }

    public function test_transfer_antar_rekening_membuat_dua_mutasi_ob_dan_satu_jurnal(): void
    {
        // buka rekening tujuan dulu (tanpa setoran awal)
        $tujuan = $this->service()->open('000001', 0, '2026-12-19', 20025, '100', '09:00:00');
        $this->assertSame('06-100-000002', $tujuan->no_rekening);
        $this->assertEquals(0, (float) $tujuan->saldo_akhir);
        $this->assertSame(0, DB::connection('legacy')->table('tabtrans')->count());

        $hasil = $this->service()->transfer(self::REK, '06-100-000002', 25000, '2026-12-19', 20025, '12:00:00');

        $keluar = DB::connection('legacy')->table('tabtrans')->where('tabtrans_id', $hasil['keluar']->tabtrans_id)->first();
        $this->assertSame('204', $keluar->kode_trans);
        $this->assertSame(200, (int) $keluar->my_kode_trans);
        $this->assertSame('10', $keluar->sandi_trans);
        $this->assertSame('O', $keluar->tob);
        $this->assertSame('20101', $keluar->kode_perk_ob);
        $this->assertSame('06-100-000002', $keluar->no_rekening_vs);
        $this->assertEquals(25000, (float) $keluar->pokok);

        $masuk = DB::connection('legacy')->table('tabtrans')->where('tabtrans_id', $hasil['masuk']->tabtrans_id)->first();
        $this->assertSame('104', $masuk->kode_trans);
        $this->assertSame(100, (int) $masuk->my_kode_trans);
        $this->assertSame('11', $masuk->sandi_trans);
        $this->assertSame((int) $keluar->common_id, (int) $masuk->common_id);
        $this->assertSame('O', $masuk->tob);
        $this->assertSame('20101', $masuk->kode_perk_ob);
        $this->assertSame(self::REK, $masuk->no_rekening_vs);

        $this->assertEquals(75000, (float) Tabung::find(self::REK)->saldo_akhir);
        $this->assertEquals(25000, (float) Tabung::find('06-100-000002')->saldo_akhir);

        // satu jurnal: D 20101 / K 20101 (produk sama → net 0)
        $masters = DB::connection('legacy')->table('transaksi_master')->get();
        $this->assertCount(1, $masters);
        $details = DB::connection('legacy')->table('transaksi_detail')->where('master_id', $masters[0]->trans_id)->orderBy('trans_id')->get();
        $this->assertCount(2, $details);
        $this->assertSame('20101', $details[0]->kode_perk);
        $this->assertEquals(25000, (float) $details[0]->debet);
        $this->assertSame('20101', $details[1]->kode_perk);
        $this->assertEquals(25000, (float) $details[1]->kredit);
        $this->assertEquals(0, (float) Perkiraan::find('20101')->saldo_akhir);
    }

    public function test_transfer_ke_rekening_sama_atau_melebihi_saldo_ditolak(): void
    {
        try {
            $this->service()->transfer(self::REK, self::REK, 1000, '2026-12-19', 20025);
            $this->fail('Seharusnya ditolak');
        } catch (BtmException $e) {
            $this->assertStringContainsString('tidak boleh sama', $e->getMessage());
        }

        $this->service()->open('000001', 0, '2026-12-19', 20025, '100');
        try {
            $this->service()->transfer(self::REK, '06-100-000002', 95000, '2026-12-19', 20025);
            $this->fail('Seharusnya ditolak');
        } catch (SaldoTidakCukupException) {
            $this->addToAssertionCount(1);
        }

        $this->assertSame(0, DB::connection('legacy')->table('tabtrans')->count());
    }

    public function test_buka_rekening_dengan_setoran_awal_melakukan_setoran_dan_jurnal(): void
    {
        $rek = $this->service()->open('000001', 20000, '2026-12-19', 20025, '100', '09:30:00');

        $this->assertSame('06-100-000002', $rek->no_rekening);
        $this->assertSame('100', $rek->kode_produk);
        $this->assertSame('000001', $rek->nasabah_id);
        $this->assertEquals(2.00, (float) $rek->suku_bunga);
        $this->assertNull($rek->minimum);
        $this->assertNull($rek->setoran_minimum);
        $this->assertNull($rek->setoran_awal);
        $this->assertNull($rek->no_alternatif);
        $this->assertSame(20025, (int) $rek->userid);
        $this->assertSame('874', (string) $rek->kode_bi_pemilik);
        $this->assertSame('001', (string) $rek->kode_group1);
        $this->assertSame('001', (string) $rek->kode_group2);
        $this->assertSame('001', (string) $rek->kode_group3);
        $this->assertEquals(0, (float) $rek->adm_per_bln);
        $this->assertSame(1, (int) $rek->status);
        $this->assertSame('06', $rek->kode_kantor);
        $this->assertEquals(20000, (float) $rek->saldo_akhir);

        $trx = DB::connection('legacy')->table('tabtrans')->where('no_rekening', '06-100-000002')->first();
        $this->assertNotNull($trx);
        $this->assertSame('100', $trx->kode_trans);
        $this->assertSame('01', $trx->sandi_trans);
        $this->assertSame('', $trx->kuitansi);
        $this->assertEquals(20000, (float) $trx->pokok);

        $this->assertSame(1, DB::connection('legacy')->table('transaksi_master')->count());
        $this->assertEquals(20000, (float) Perkiraan::find('1010101')->saldo_akhir);
        $this->assertEquals(20000, (float) Perkiraan::find('20101')->saldo_akhir);
        $this->assertSame(1005, (int) DB::connection('legacy')->table('my_id_generator')->value('next_id'));
    }
}
