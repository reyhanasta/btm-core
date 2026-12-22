<?php

namespace Tests\Feature;

use App\Exceptions\UnbalancedJournalException;
use App\Legacy\LegacyLock;
use App\Models\Perkiraan;
use App\Services\JournalService;
use Illuminate\Support\Facades\DB;
use Tests\LegacyTestCase;

class JournalServiceTest extends LegacyTestCase
{
    public function test_post_jurnal_seimbang_membuat_master_detail_dan_menggeser_saldo_perkiraan(): void
    {
        $service = app(JournalService::class);

        $masterId = LegacyLock::run(['transaksi_master', 'transaksi_detail'], function () use ($service) {
            return $service->post(123, 'TAB', '2026-12-19', 'Uji jurnal setoran', [
                ['kode_perk' => '1010101', 'debet' => 50000, 'kredit' => 0],
                ['kode_perk' => '20101', 'debet' => 0, 'kredit' => 50000],
            ], 1);
        });

        $this->assertSame(1001, $masterId);

        $master = DB::connection('legacy')->table('transaksi_master')->where('trans_id', 1001)->first();
        $this->assertNotNull($master);
        $this->assertSame('TAB', $master->kode_jurnal);
        $this->assertSame('TAB', $master->modul_id_source);
        $this->assertSame(123, (int) $master->trans_id_source);
        $this->assertSame('', $master->no_bukti);
        $this->assertSame('2026-12-19', $master->tgl_trans);
        $this->assertSame(1, (int) $master->userid);
        $this->assertSame('06', $master->kode_kantor);
        $this->assertNull($master->is_bank);
        $this->assertSame('Uji jurnal setoran', $master->uraian);

        $details = DB::connection('legacy')->table('transaksi_detail')->where('master_id', 1001)->orderBy('trans_id')->get();
        $this->assertCount(2, $details);
        $this->assertSame([1002, 1003], $details->pluck('trans_id')->map(fn ($v) => (int) $v)->all());
        $this->assertSame('1010101', $details[0]->kode_perk);
        $this->assertEquals(50000, (float) $details[0]->debet);
        $this->assertEquals(0, (float) $details[0]->kredit);
        $this->assertSame('20101', $details[1]->kode_perk);
        $this->assertEquals(50000, (float) $details[1]->kredit);

        // saldo perkiraan digerakkan trigger legacy (transaksi_detail_after_ins_tr → AccPerkiraanPostSaldoDK)
        $this->assertEquals(50000, (float) Perkiraan::find('1010101')->saldo_akhir);
        $this->assertEquals(50000, (float) Perkiraan::find('1010101')->saldo_debet);
        $this->assertEquals(50000, (float) Perkiraan::find('20101')->saldo_akhir);
        $this->assertEquals(50000, (float) Perkiraan::find('20101')->saldo_kredit);
        // akun induk ikut bergeser (roll-up)
        $this->assertEquals(50000, (float) Perkiraan::find('101')->saldo_akhir);
        $this->assertEquals(50000, (float) Perkiraan::find('1')->saldo_akhir);
        $this->assertEquals(50000, (float) Perkiraan::find('201')->saldo_akhir);
        $this->assertEquals(50000, (float) Perkiraan::find('2')->saldo_akhir);

        $this->assertSame(1003, (int) DB::connection('legacy')->table('my_id_generator')->value('next_id'));
    }

    public function test_jurnal_tidak_seimbang_ditolak_tanpa_menulis_apa_pun(): void
    {
        $service = app(JournalService::class);

        try {
            LegacyLock::run(['transaksi_master', 'transaksi_detail'], function () use ($service) {
                $service->post(123, 'TAB', '2026-12-19', 'Tidak seimbang', [
                    ['kode_perk' => '1010101', 'debet' => 50000, 'kredit' => 0],
                    ['kode_perk' => '20101', 'debet' => 0, 'kredit' => 40000],
                ], 1);
            });
            $this->fail('Seharusnya melempar UnbalancedJournalException');
        } catch (UnbalancedJournalException $e) {
            $this->assertStringContainsString('tidak seimbang', $e->getMessage());
        }

        $conn = DB::connection('legacy');
        $this->assertSame(0, $conn->table('transaksi_master')->count());
        $this->assertSame(0, $conn->table('transaksi_detail')->count());
        $this->assertSame(1000, (int) $conn->table('my_id_generator')->value('next_id'));
        $this->assertEquals(0, (float) Perkiraan::find('1010101')->saldo_akhir);
    }

    public function test_jurnal_kosong_atau_negatif_ditolak(): void
    {
        $service = app(JournalService::class);

        foreach ([[], [['kode_perk' => '1010101', 'debet' => -1, 'kredit' => 0]], [['kode_perk' => '1010101', 'debet' => 100, 'kredit' => 100]]] as $rows) {
            try {
                $service->post(1, 'TAB', '2026-12-19', 'x', $rows, 1);
                $this->fail('Seharusnya melempar UnbalancedJournalException');
            } catch (UnbalancedJournalException) {
                $this->addToAssertionCount(1);
            }
        }
    }
}
