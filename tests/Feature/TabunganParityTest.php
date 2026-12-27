<?php

namespace Tests\Feature;

use App\Exceptions\BtmException;
use App\Legacy\IbsSettings;
use App\Models\BtmSetting;
use App\Models\Perkiraan;
use App\Models\Tabung;
use App\Models\User;
use App\Services\SavingsService;
use Illuminate\Support\Facades\DB;
use Inertia\Support\SessionKey;
use Inertia\Testing\AssertableInertia;
use Spatie\Permission\Models\Role;
use Tests\LegacyTestCase;

class TabunganParityTest extends LegacyTestCase
{
    private const REK = '06-100-000001';

    private const TGL = '2026-12-19';

    private function serviceWithSettings(array $overrides = []): SavingsService
    {
        $overrides += [
            'TAB_TRANSAKSI_BACK_DATE' => 'YA',
            'SYS_AKTIF_TUTUP_TRANSAKSI' => 'TIDAK',
            'SYS_AKTIF_TUTUP_TRANSAKSI_BULANAN' => 'TIDAK',
        ];

        $this->app->instance(IbsSettings::class, new IbsSettings($overrides));
        $this->app->forgetInstance(SavingsService::class);

        return $this->app->make(SavingsService::class);
    }

    private function addCashAccount(string $kode, string $induk = '10101'): void
    {
        DB::connection('legacy')->table('perkiraan')->insert([
            'kode_perk' => $kode,
            'nama_perk' => 'KAS LAIN',
            'kode_induk' => $induk,
            'level_perk' => 3,
            'type_perk' => 'HARTA',
            'saldo_awal' => 0,
            'saldo_debet' => 0,
            'saldo_kredit' => 0,
            'saldo_akhir' => 0,
            'is_bank' => 'F',
        ]);
    }

    private function setAdmAccount(string $kode = '40108'): void
    {
        DB::connection('legacy')->table('tab_produk')
            ->where('kode_produk', '100')
            ->update(['kode_perk_pend_adm' => $kode]);
    }

    private function user(?int $legacyId = 20025, string $role = 'teller'): User
    {
        $user = User::factory()->create([
            'legacy_user_id' => $legacyId,
            'email_verified_at' => now(),
        ]);
        $user->assignRole(Role::findOrCreate($role, 'web'));

        return $user;
    }

    public function test_buka_rekening_mengisi_verifikasi_integrasi_dan_default_ibs(): void
    {
        DB::connection('legacy')->table('tab_integrasi')->insert([
            'kode_integrasi' => '100',
            'deskripsi_integrasi' => 'MUDHARABAH',
        ]);

        $service = $this->serviceWithSettings(['TAB_VERIFIKASI_REKENING' => 'OTOMATIS']);
        $rek = $service->open('000001', 20000, self::TGL, 20025, '100', '09:30:00', '100');

        $this->assertSame('06-100-000002', $rek->no_rekening);
        $this->assertSame('1', (string) $rek->verifikasi);
        $this->assertSame('100', (string) $rek->kode_integrasi);
        $this->assertNull($rek->setoran_awal);
        $this->assertEquals(20000, (float) $rek->saldo_akhir);
        $this->assertSame('874', (string) $rek->kode_bi_pemilik);
        $this->assertSame('001', (string) $rek->kode_group1);
        $this->assertSame('001', (string) $rek->kode_group2);
        $this->assertSame('001', (string) $rek->kode_group3);
        $this->assertEquals(0, (float) $rek->adm_per_bln);
        $this->assertNull($rek->userid);
    }

    public function test_buka_rekening_dengan_setoran_awal_mencatat_audit_dan_konfirmasi_kuitansi(): void
    {
        $this->setAdmAccount('40108');
        $user = $this->user(20025, 'teller');

        $response = $this->actingAs($user)->post('/tabungan', [
            'nasabah_id' => '000001',
            'kode_produk' => '100',
            'setoran_awal' => 20000,
            'adm' => 5000,
            'kuitansi' => 'OPEN-001',
            'request_id' => 'req-open-001',
        ]);

        $response->assertRedirect(route('tabungan.show', '06-100-000002'));

        $trx = DB::connection('legacy')->table('tabtrans')
            ->where('no_rekening', '06-100-000002')
            ->where('kode_trans', '100')
            ->first();
        $this->assertNotNull($trx);
        $this->assertSame('OPEN-001', $trx->kuitansi);

        $response->assertToast('success', 'Rekening tabungan 06-100-000002 berhasil dibuka. Kuitansi OPEN-001.');
        $response->assertReceipt(
            (int) $trx->tabtrans_id,
            'tab',
            true,
            'Cetak kuitansi OPEN-001 untuk rekening 06-100-000002?',
        );

        $audit = DB::table('tabungan_audits')->where('action', 'tabungan.buka')->first();
        $this->assertNotNull($audit);
        $this->assertSame('success', $audit->status);
        $this->assertSame('06-100-000002', $audit->no_rekening);
        $this->assertEquals($trx->tabtrans_id, $audit->tabtrans_id);
        $this->assertEquals(20000, (float) $audit->nominal);
        $this->assertEquals(5000, (float) $audit->adm);
        $this->assertSame('OPEN-001', $audit->kuitansi);
    }

    public function test_buka_rekening_tanpa_setoran_awal_tidak_mengirim_kuitansi(): void
    {
        $user = $this->user(20025, 'teller');

        $response = $this->actingAs($user)->post('/tabungan', [
            'nasabah_id' => '000001',
            'kode_produk' => '100',
            'setoran_awal' => 0,
            'request_id' => 'req-open-002',
        ]);

        $response->assertRedirect(route('tabungan.show', '06-100-000002'));
        $response->assertToast('success', 'Rekening tabungan 06-100-000002 berhasil dibuka.');

        $flash = $this->app['session.store']->get(SessionKey::FLASH_DATA);
        $this->assertArrayNotHasKey('receipt', $flash ?? []);

        $audit = DB::table('tabungan_audits')->where('action', 'tabungan.buka')->first();
        $this->assertNotNull($audit);
        $this->assertSame('success', $audit->status);
        $this->assertNull($audit->tabtrans_id);
        $this->assertEquals(0, (float) $audit->nominal);
        $this->assertEquals(0, (float) $audit->adm);
        $this->assertNull($audit->kuitansi);
        $this->assertSame(0, DB::connection('legacy')->table('tabtrans')->count());
    }

    public function test_buka_rekening_mengisi_verifikasi_manual_dari_setting(): void
    {
        $service = $this->serviceWithSettings(['TAB_VERIFIKASI_REKENING' => 'MANUAL']);
        $rek = $service->open('000001', 0, self::TGL, 20025, '100');

        $this->assertSame('0', (string) $rek->verifikasi);
    }

    public function test_buka_rekening_wajib_kode_integrasi_bila_tabel_integrasi_terisi(): void
    {
        DB::connection('legacy')->table('tab_integrasi')->insert([
            'kode_integrasi' => '100',
            'deskripsi_integrasi' => 'MUDHARABAH',
        ]);

        try {
            $this->serviceWithSettings()->open('000001', 0, self::TGL, 20025, '100');
            $this->fail('Seharusnya melempar BtmException');
        } catch (BtmException $e) {
            $this->assertStringContainsString('Kode integrasi tabungan wajib dipilih', $e->getMessage());
        }

        $this->assertSame(1, DB::connection('legacy')->table('tabung')->count());
    }

    public function test_jurnal_setoran_memakai_akun_kas_integrasi(): void
    {
        $this->addCashAccount('1010102');
        DB::connection('legacy')->table('tab_integrasi')->insert([
            'kode_integrasi' => '100',
            'deskripsi_integrasi' => 'MUDHARABAH',
            'kode_perk_hutang_pokok' => '20101',
            'kode_perk_kas' => '1010102',
            'kode_perk_pend_adm' => '40108',
        ]);
        DB::connection('legacy')->table('tabung')
            ->where('no_rekening', self::REK)
            ->update(['kode_integrasi' => '100']);

        $trx = $this->serviceWithSettings()->depositCash(self::REK, 50000, self::TGL, 20025);
        $master = DB::connection('legacy')->table('transaksi_master')
            ->where('trans_id_source', $trx->tabtrans_id)->first();
        $details = DB::connection('legacy')->table('transaksi_detail')
            ->where('master_id', $master->trans_id)->orderBy('trans_id')->get();

        $this->assertSame(['1010102', '20101'], $details->pluck('kode_perk')->all());
        $this->assertEquals(50000, (float) Perkiraan::find('1010102')->saldo_akhir);
        $this->assertEquals(0, (float) Perkiraan::find('1010101')->saldo_akhir);
    }

    public function test_penarikan_memakai_saldo_minimum_rekening_bukan_default_produk(): void
    {
        DB::connection('legacy')->table('tabung')
            ->where('no_rekening', self::REK)
            ->update(['minimum' => 20000]);

        $service = $this->serviceWithSettings();

        try {
            $service->withdrawCash(self::REK, 85000, self::TGL, 20025);
            $this->fail('Seharusnya ditolak karena saldo minimum rekening 20.000');
        } catch (BtmException $e) {
            $this->assertStringContainsString('Saldo tidak cukup', $e->getMessage());
        }
        $this->assertSame(0, DB::connection('legacy')->table('tabtrans')->count());

        $trx = $service->withdrawCash(self::REK, 80000, self::TGL, 20025);
        $this->assertNotNull($trx);
        $this->assertEquals(20000, (float) Tabung::find(self::REK)->saldo_akhir);
    }

    public function test_kuitansi_manual_tersimpan_dan_menjadi_no_bukti_jurnal(): void
    {
        $service = $this->serviceWithSettings();
        $trx = $service->depositCash(self::REK, 50000, self::TGL, 20025, '10:00:00', 0, 'KW-2026-001');

        $row = DB::connection('legacy')->table('tabtrans')->where('tabtrans_id', $trx->tabtrans_id)->first();
        $master = DB::connection('legacy')->table('transaksi_master')
            ->where('trans_id_source', $trx->tabtrans_id)->first();

        $this->assertSame('KW-2026-001', $row->kuitansi);
        $this->assertSame('KW-2026-001', $master->no_bukti);

        // IBS mengizinkan nomor kuitansi yang sama (mis. catatan "BALANCE" berulang).
        $second = $service->depositCash(self::REK, 10000, self::TGL, 20025, '10:01:00', 0, 'KW-2026-001');
        $rowSecond = DB::connection('legacy')->table('tabtrans')->where('tabtrans_id', $second->tabtrans_id)->first();
        $this->assertSame('KW-2026-001', $rowSecond->kuitansi);
        $this->assertSame(2, DB::connection('legacy')->table('tabtrans')->count());
    }

    public function test_kuitansi_kosong_disimpan_kosong_bukan_dibuat_otomatis(): void
    {
        $service = $this->serviceWithSettings();
        $trx = $service->depositCash(self::REK, 50000, self::TGL, 20025);

        $row = DB::connection('legacy')->table('tabtrans')->where('tabtrans_id', $trx->tabtrans_id)->first();
        $master = DB::connection('legacy')->table('transaksi_master')
            ->where('trans_id_source', $trx->tabtrans_id)->first();

        $this->assertSame('', $row->kuitansi);
        $this->assertSame('', $master->no_bukti);
    }

    public function test_biaya_administrasi_setoran_dan_penarikan_terjurnal(): void
    {
        DB::connection('legacy')->table('tab_integrasi')->insert([
            'kode_integrasi' => '100',
            'deskripsi_integrasi' => 'MUDHARABAH',
            'kode_perk_hutang_pokok' => '20101',
            'kode_perk_kas' => '1010101',
            'kode_perk_pend_adm' => '40108',
        ]);
        DB::connection('legacy')->table('tabung')
            ->where('no_rekening', self::REK)
            ->update(['kode_integrasi' => '100']);
        $service = $this->serviceWithSettings();

        $setoran = $service->depositCash(self::REK, 50000, self::TGL, 20025, '10:00:00', 5000);
        $row = DB::connection('legacy')->table('tabtrans')->where('tabtrans_id', $setoran->tabtrans_id)->first();
        $this->assertSame('100', $row->kode_trans);
        $this->assertEquals(55000, (float) $row->pokok);
        $this->assertEquals(0, (float) $row->adm);
        $this->assertEquals(5000, (float) $row->adm_penutupan);
        $this->assertEquals(150000, (float) Tabung::find(self::REK)->saldo_akhir);

        $admin = DB::connection('legacy')->table('tabtrans')->where('kode_trans', '205')->first();
        $this->assertNotNull($admin);
        $this->assertSame('200', (string) $admin->my_kode_trans);
        $this->assertEquals(5000, (float) $admin->pokok);
        $this->assertEquals(0, (float) $admin->adm);
        $this->assertSame('O', $admin->tob);
        $this->assertSame('', $admin->sandi_trans);
        $this->assertSame((int) $row->common_id, (int) $admin->common_id);
        $this->assertSame('Adm Setoran Tabungan Tunai an: 06-100-000001 NASABAH UJI', $admin->keterangan);

        $adminMaster = DB::connection('legacy')->table('transaksi_master')
            ->where('trans_id_source', $admin->tabtrans_id)->first();
        $adminDetails = DB::connection('legacy')->table('transaksi_detail')
            ->where('master_id', $adminMaster->trans_id)->orderBy('trans_id')->get();
        $this->assertSame(['20101', '40108'], $adminDetails->pluck('kode_perk')->all());
        $this->assertEquals(5000, (float) $adminDetails[0]->debet);
        $this->assertEquals(5000, (float) $adminDetails[1]->kredit);

        $master = DB::connection('legacy')->table('transaksi_master')
            ->where('trans_id_source', $setoran->tabtrans_id)->first();
        $details = DB::connection('legacy')->table('transaksi_detail')
            ->where('master_id', $master->trans_id)->orderBy('trans_id')->get();
        $this->assertSame(['1010101', '20101'], $details->pluck('kode_perk')->all());
        $this->assertEquals(55000, (float) $details[0]->debet);
        $this->assertEquals(55000, (float) $details[1]->kredit);
        $this->assertEquals(55000, (float) Perkiraan::find('1010101')->saldo_akhir);
        $this->assertEquals(5000, (float) Perkiraan::find('40108')->saldo_akhir);

        $penarikan = $service->withdrawCash(self::REK, 40000, self::TGL, 20025, '10:05:00', 2000);
        $rowTarik = DB::connection('legacy')->table('tabtrans')->where('tabtrans_id', $penarikan->tabtrans_id)->first();
        $this->assertSame('200', $rowTarik->kode_trans);
        $this->assertEquals(40000, (float) $rowTarik->pokok);
        $this->assertEquals(0, (float) $rowTarik->adm);
        $this->assertEquals(2000, (float) $rowTarik->adm_penutupan);
        $this->assertEquals(108000, (float) Tabung::find(self::REK)->saldo_akhir);

        $adminTarik = DB::connection('legacy')->table('tabtrans')
            ->where('kode_trans', '205')->where('tabtrans_id', '<>', $admin->tabtrans_id)->first();
        $this->assertNotNull($adminTarik);
        $this->assertEquals(2000, (float) $adminTarik->pokok);
        $this->assertSame((int) $rowTarik->common_id, (int) $adminTarik->common_id);

        $masterTarik = DB::connection('legacy')->table('transaksi_master')
            ->where('trans_id_source', $penarikan->tabtrans_id)->first();
        $detailTarik = DB::connection('legacy')->table('transaksi_detail')
            ->where('master_id', $masterTarik->trans_id)->orderBy('trans_id')->get();
        $this->assertSame(['20101', '1010101'], $detailTarik->pluck('kode_perk')->all());
        $this->assertEquals(40000, (float) $detailTarik[0]->debet);
        $this->assertEquals(40000, (float) $detailTarik[1]->kredit);

        $this->assertEquals(7000, (float) Perkiraan::find('40108')->saldo_akhir);
    }

    public function test_transfer_dengan_administrasi_memotong_sumber_dan_menjurnal_pendapatan(): void
    {
        $this->setAdmAccount('40108');
        $service = $this->serviceWithSettings();
        $service->open('000001', 0, self::TGL, 20025, '100');

        $hasil = $service->transfer(self::REK, '06-100-000002', 25000, self::TGL, 20025, '12:00:00', 1000);

        $keluar = DB::connection('legacy')->table('tabtrans')->where('tabtrans_id', $hasil['keluar']->tabtrans_id)->first();
        $masuk = DB::connection('legacy')->table('tabtrans')->where('tabtrans_id', $hasil['masuk']->tabtrans_id)->first();
        $this->assertEquals(1000, (float) $keluar->adm);
        $this->assertEquals(0, (float) $masuk->adm);
        $this->assertEquals(74000, (float) Tabung::find(self::REK)->saldo_akhir);
        $this->assertEquals(25000, (float) Tabung::find('06-100-000002')->saldo_akhir);

        $master = DB::connection('legacy')->table('transaksi_master')
            ->where('trans_id_source', $hasil['keluar']->tabtrans_id)->first();
        $details = DB::connection('legacy')->table('transaksi_detail')
            ->where('master_id', $master->trans_id)->orderBy('trans_id')->get();
        $this->assertSame(['20101', '20101', '40108'], $details->pluck('kode_perk')->all());
        $this->assertEquals(26000, (float) $details[0]->debet);
        $this->assertEquals(25000, (float) $details[1]->kredit);
        $this->assertEquals(1000, (float) $details[2]->kredit);
    }

    public function test_verifikasi_transaksi_mengikuti_setting_ibs(): void
    {
        $service = $this->serviceWithSettings(['TAB_VERIFIKASI_TRANSAKSI' => 'MANUAL']);
        $trx = $service->depositCash(self::REK, 10000, self::TGL, 20025);

        $row = DB::connection('legacy')->table('tabtrans')->where('tabtrans_id', $trx->tabtrans_id)->first();
        $this->assertSame('0', $row->verifikasi);
    }

    public function test_tanggal_transaksi_ditolak_setelah_tutup_buku_dan_tanggal_masa_depan(): void
    {
        $service = $this->serviceWithSettings([
            'TAB_VERIFIKASI_TRANSAKSI' => 'OTOMATIS',
            'SYS_AKTIF_TUTUP_TRANSAKSI' => 'YA',
            'SYS_TANGGAL_TUTUP_TRANSAKSI' => '19/12/2026',
        ]);

        try {
            $service->depositCash(self::REK, 10000, self::TGL, 20025);
            $this->fail('Seharusnya ditolak karena tanggal tutup buku');
        } catch (BtmException $e) {
            $this->assertStringContainsString('tutup buku', $e->getMessage());
        }
        $this->assertSame(0, DB::connection('legacy')->table('tabtrans')->count());

        $futureService = $this->serviceWithSettings();
        $besok = date('Y-m-d', strtotime('+1 day'));

        try {
            $futureService->depositCash(self::REK, 10000, $besok, 20025);
            $this->fail('Seharusnya ditolak karena tanggal masa depan');
        } catch (BtmException $e) {
            $this->assertStringContainsString('melebihi hari ini', $e->getMessage());
        }
    }

    public function test_template_nomor_rekening_dari_setting(): void
    {
        BtmSetting::put('tab_template_no_rekening', '06-XXX-[99999]');

        $rek = $this->serviceWithSettings()->open('000001', 0, self::TGL, 20025, '100');

        $this->assertSame('06-100-00002', $rek->no_rekening);
    }

    public function test_parameter_ibs_dibaca_dari_kolom_keyvalue1(): void
    {
        $settings = new IbsSettings;

        $this->assertFalse($settings->tabBackdateAllowed());
        $this->assertSame('06-XXX-[999999]', $settings->templateForBranch('06'));
    }

    public function test_backdate_ditolak_saat_parameter_ibs_tidak(): void
    {
        $service = $this->serviceWithSettings(['TAB_TRANSAKSI_BACK_DATE' => 'TIDAK']);
        $kemarin = date('Y-m-d', strtotime('-1 day'));

        try {
            $service->depositCash(self::REK, 10000, $kemarin, 20025);
            $this->fail('Seharusnya ditolak karena backdate tidak diizinkan');
        } catch (BtmException $e) {
            $this->assertStringContainsString('backdate', $e->getMessage());
        }

        $this->assertSame(0, DB::connection('legacy')->table('tabtrans')->count());
    }

    public function test_user_tanpa_legacy_user_id_ditolak(): void
    {
        $user = $this->user(null, 'teller');

        $this->actingAs($user)
            ->post('/tabungan/06-100-000001/setoran', ['nominal' => 10000])
            ->assertForbidden();

        $this->assertSame(0, DB::connection('legacy')->table('tabtrans')->count());
    }

    public function test_request_id_sama_tidak_menghasilkan_transaksi_ganda(): void
    {
        $user = $this->user(20025, 'teller');

        $this->actingAs($user)
            ->post('/tabungan/06-100-000001/setoran', [
                'nominal' => 10000,
                'adm' => 0,
                'request_id' => 'req-test-001',
            ])
            ->assertRedirect(route('tabungan.show', self::REK));

        $this->actingAs($user)
            ->from('/tabungan/06-100-000001')
            ->post('/tabungan/06-100-000001/setoran', [
                'nominal' => 10000,
                'adm' => 0,
                'request_id' => 'req-test-001',
            ])
            ->assertRedirect('/tabungan/06-100-000001')
            ->assertSessionHasErrors('btm');

        $this->assertSame(1, DB::connection('legacy')->table('tabtrans')->count());
        $this->assertSame(1, DB::table('tabungan_audits')->count());
    }

    public function test_request_id_boleh_dipakai_ulang_setelah_transaksi_gagal(): void
    {
        $user = $this->user(20025, 'teller');

        $this->actingAs($user)
            ->from('/tabungan/06-100-000001')
            ->post('/tabungan/06-100-000001/tarikan', [
                'nominal' => 999999,
                'request_id' => 'req-retry-001',
            ])
            ->assertSessionHasErrors('btm');

        $this->assertSame(0, DB::connection('legacy')->table('tabtrans')->count());

        $this->actingAs($user)
            ->post('/tabungan/06-100-000001/tarikan', [
                'nominal' => 10000,
                'request_id' => 'req-retry-001',
            ])
            ->assertRedirect(route('tabungan.show', self::REK));

        $this->assertSame(1, DB::connection('legacy')->table('tabtrans')->count());
    }

    public function test_filter_tanggal_mutasi_rekening(): void
    {
        $user = $this->user(20025, 'teller');
        $service = $this->serviceWithSettings();
        $service->depositCash(self::REK, 10000, '2026-12-18', 20025);
        $service->depositCash(self::REK, 20000, self::TGL, 20025);

        $this->actingAs($user)
            ->get('/tabungan/06-100-000001?dari=2026-12-19&sampai=2026-12-19')
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('tabungan/show')
                ->where('mutasi.total', 1)
                ->where('mutasi.data.0.pokok', fn ($value) => (float) $value === 20000.0)
                ->where('filters.dari', '2026-12-19')
                ->where('filters.sampai', '2026-12-19'));
    }

    public function test_filter_tanggal_mutasi_default_awal_tahun_sampai_hari_ini(): void
    {
        $user = $this->user(20025, 'teller');
        $service = $this->serviceWithSettings();
        $service->depositCash(self::REK, 10000, (date('Y') - 1).'-12-31', 20025);
        $service->depositCash(self::REK, 20000, date('Y').'-01-01', 20025);

        $this->actingAs($user)
            ->get('/tabungan/06-100-000001')
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('tabungan/show')
                ->where('mutasi.total', 1)
                ->where('filters.dari', date('Y').'-01-01')
                ->where('filters.sampai', date('Y-m-d')));
    }
}
