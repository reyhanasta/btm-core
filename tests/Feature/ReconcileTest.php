<?php

namespace Tests\Feature;

use App\Legacy\IbsSettings;
use App\Services\SavingsService;
use Illuminate\Support\Facades\DB;
use Tests\LegacyTestCase;

class ReconcileTest extends LegacyTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->app->instance(IbsSettings::class, new IbsSettings([
            'TAB_TRANSAKSI_BACK_DATE' => 'YA',
            'SYS_AKTIF_TUTUP_TRANSAKSI' => 'TIDAK',
            'SYS_AKTIF_TUTUP_TRANSAKSI_BULANAN' => 'TIDAK',
        ]));
        $this->app->forgetInstance(SavingsService::class);
    }

    public function test_reconcile_bersih_setelah_transaksi_normal(): void
    {
        app(SavingsService::class)->depositCash('06-100-000001', 25000, '2026-12-19', 20025);

        $this->artisan('btm:reconcile', ['--dari' => '2026-12-19', '--sampai' => '2026-12-19'])
            ->expectsOutputToContain('Rekonsiliasi bersih')
            ->assertExitCode(0);
    }

    public function test_reconcile_mendeteksi_jurnal_tidak_seimbang(): void
    {
        $conn = DB::connection('legacy');

        // sisip langsung (bypass service) — id di bawah NEXT_ID (1000) agar cek sequence tidak ikut terpicu
        $conn->table('transaksi_master')->insert([
            'trans_id' => 900,
            'kode_jurnal' => 'TAB',
            'no_bukti' => '',
            'tgl_trans' => '2026-12-19',
            'uraian' => 'RUSAK',
            'modul_id_source' => 'TAB',
            'trans_id_source' => 899,
            'userid' => 1,
            'kode_kantor' => '06',
        ]);
        $conn->table('transaksi_detail')->insert([
            'trans_id' => 901,
            'master_id' => 900,
            'kode_perk' => '1010101',
            'debet' => 1000,
            'kredit' => 0,
        ]);
        $conn->table('transaksi_detail')->insert([
            'trans_id' => 902,
            'master_id' => 900,
            'kode_perk' => '20101',
            'debet' => 0,
            'kredit' => 500,
        ]);

        $this->artisan('btm:reconcile', ['--dari' => '2026-12-19', '--sampai' => '2026-12-19'])
            ->expectsOutputToContain('Jurnal tidak seimbang: 1')
            ->expectsOutputToContain('master_id=900')
            ->assertExitCode(1);
    }

    public function test_reconcile_mendeteksi_master_tanpa_detail(): void
    {
        DB::connection('legacy')->table('transaksi_master')->insert([
            'trans_id' => 950,
            'kode_jurnal' => 'TAB',
            'no_bukti' => '',
            'tgl_trans' => '2026-12-19',
            'uraian' => 'TANPA DETAIL',
            'modul_id_source' => 'TAB',
            'trans_id_source' => 949,
            'userid' => 1,
            'kode_kantor' => '06',
        ]);

        $this->artisan('btm:reconcile', ['--dari' => '2026-12-19', '--sampai' => '2026-12-19'])
            ->expectsOutputToContain('Master tanpa detail: 1')
            ->assertExitCode(1);
    }

    public function test_reconcile_mendeteksi_sequence_id_tertinggal(): void
    {
        // transaksi normal menerbitkan id 1001..1004
        app(SavingsService::class)->depositCash('06-100-000001', 25000, '2026-12-19', 20025);
        DB::connection('legacy')->table('my_id_generator')->update(['next_id' => 500]);

        $this->artisan('btm:reconcile', ['--dari' => '2026-12-19', '--sampai' => '2026-12-19'])
            ->expectsOutputToContain('Sequence id tertinggal')
            ->assertExitCode(1);
    }

    public function test_reconcile_menolak_format_tanggal_salah(): void
    {
        $this->artisan('btm:reconcile', ['--dari' => '19-12-2026'])
            ->expectsOutputToContain('YYYY-MM-DD')
            ->assertExitCode(1);
    }
}
