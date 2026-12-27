<?php

namespace Tests\Feature;

use App\Exceptions\BtmException;
use App\Models\User;
use App\Services\SavingsService;
use DateTimeImmutable;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Tests\LegacyTestCase;

class SavingsStatementTest extends LegacyTestCase
{
    private const REK = '06-100-000001';

    private function service(): SavingsService
    {
        return app(SavingsService::class);
    }

    private function user(string $role, int $legacyId = 1): User
    {
        $user = User::factory()->create([
            'legacy_user_id' => $legacyId,
            'email_verified_at' => now(),
        ]);

        $user->assignRole(Role::findOrCreate($role, 'web'));

        return $user;
    }

    /**
     * Riwayat mutasi uji: fixture saldo awal 100.000 lalu
     * +50.000 (Jan) −20.000 (Feb) +5.000 (Mar) +7.000 (Apr) = saldo akhir 142.000.
     */
    private function seedMutations(): void
    {
        $legacy = DB::connection('legacy');

        $rows = [
            [1001, '2026-01-10', '100', 100, 50000],
            [1002, '2026-02-05', '200', 200, 20000],
            [1003, '2026-03-01', '100', 100, 5000],
            [1004, '2026-04-02', '100', 100, 7000],
        ];

        foreach ($rows as [$id, $tgl, $kode, $myKode, $pokok]) {
            $legacy->table('tabtrans')->insert([
                'tabtrans_id' => $id,
                'tgl_trans' => $tgl,
                'no_rekening' => self::REK,
                'kode_trans' => $kode,
                'my_kode_trans' => $myKode,
                'pokok' => $pokok,
                'adm' => 0,
                'kuitansi' => 'K-'.$id,
                'userid' => 1,
                'keterangan' => 'UJI MUTASI',
                'verifikasi' => '1',
                'tob' => 'T',
                'posted_to_gl' => 1,
                'kode_kantor' => '06',
                'jam' => '10:00:00',
            ]);
        }

        $legacy->table('tabung')->where('no_rekening', self::REK)->update([
            'saldo_akhir' => 142000,
            'last_tgl_trans' => '2026-04-02',
        ]);
    }

    public function test_rekening_koran_menghitung_saldo_awal_dan_saldo_berjalan(): void
    {
        $this->seedMutations();

        $data = $this->service()->statement(self::REK, '2026-01-01', '2026-03-31');

        // saldo awal = saldo akhir (142.000) − mutasi sesudah periode (7.000) − net periode (35.000)
        $this->assertEquals(100000, $data['saldo_awal']);
        $this->assertEquals(20000, $data['total_debit']);
        $this->assertEquals(55000, $data['total_kredit']);
        $this->assertEquals(135000, $data['saldo_akhir_periode']);

        $this->assertSame(['2026-01-01', '2026-03-31'], array_values($data['periode']));
        $this->assertCount(3, $data['rows']);

        $saldo = array_column($data['rows'], 'saldo');
        $this->assertEquals([150000, 130000, 135000], $saldo);
        $this->assertSame(['2026-01-10', '2026-02-05', '2026-03-01'], array_column($data['rows'], 'tgl_trans'));
        $this->assertEquals([50000, 0, 5000], array_column($data['rows'], 'kredit'));
        $this->assertEquals([0, 20000, 0], array_column($data['rows'], 'debit'));
    }

    public function test_rekening_koran_periode_tanpa_mutasi_mengembalikan_saldo_awal_dan_akhir_setara(): void
    {
        $this->seedMutations();

        $data = $this->service()->statement(self::REK, '2026-05-01', '2026-05-31');

        $this->assertSame([], $data['rows']);
        // saldo awal = saldo akhir (142.000) − mutasi sesudah akhir periode (0)
        $this->assertEquals(142000, $data['saldo_awal']);
        $this->assertEquals(142000, $data['saldo_akhir_periode']);
    }

    public function test_rekening_koran_periode_tanggal_awal_lebih_besar_ditolak(): void
    {
        $this->expectException(BtmException::class);

        $this->service()->statement(self::REK, '2026-02-01', '2026-01-01');
    }

    public function test_cetak_koran_mengembalikan_pdf(): void
    {
        $this->seedMutations();

        $response = $this->actingAs($this->user('teller', 20025))
            ->get('/tabungan/06-100-000001/koran?tgl_awal=2026-01-01&tgl_akhir=2026-03-31');

        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', $response->getContent());
        $this->assertStringContainsString('REK-KORAN-06-100-000001.pdf', (string) $response->headers->get('Content-Disposition'));
    }

    public function test_cetak_koran_menangani_1500_baris(): void
    {
        $this->seedMutations();

        $legacy = DB::connection('legacy');
        $tanggalDasar = new DateTimeImmutable('2026-01-02');
        $rows = [];
        $net = 0;

        for ($i = 0; $i < 1500; $i++) {
            $id = 2001 + $i;
            $kode = $i % 2 === 0 ? '100' : '200';
            $pokok = 1000;
            $net += $kode === '200' ? -$pokok : $pokok;
            $tanggal = $tanggalDasar
                ->modify('+'.intdiv($i * 119, 1500).' days')
                ->format('Y-m-d');

            $rows[] = [
                'tabtrans_id' => $id,
                'tgl_trans' => $tanggal,
                'no_rekening' => self::REK,
                'kode_trans' => $kode,
                'my_kode_trans' => (int) $kode,
                'pokok' => $pokok,
                'adm' => 0,
                'kuitansi' => 'K-'.$id,
                'userid' => 1,
                'keterangan' => 'MUTASI UJI MASSAL '.$id.' an: '.self::REK.' '.str_repeat('X', 75),
                'verifikasi' => '1',
                'tob' => 'T',
                'posted_to_gl' => 1,
                'kode_kantor' => '06',
                'jam' => '10:00:00',
            ];
        }

        $legacy->table('tabtrans')->insert($rows);
        $legacy->table('tabung')->where('no_rekening', self::REK)->update([
            'saldo_akhir' => 142000 + $net,
        ]);

        $response = $this->actingAs($this->user('teller', 20025))
            ->get('/tabungan/06-100-000001/koran?tgl_awal=2026-01-01&tgl_akhir=2026-04-30');

        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/pdf');
        $content = $response->getContent();
        $this->assertStringStartsWith('%PDF', $content);
        $this->assertGreaterThan(100000, strlen($content));
    }

    public function test_cetak_koran_tanggal_awal_lebih_besar_dialihkan_dengan_error(): void
    {
        $this->seedMutations();

        $this->actingAs($this->user('teller', 20025))
            ->get('/tabungan/06-100-000001/koran?tgl_awal=2026-03-01&tgl_akhir=2026-01-01')
            ->assertRedirect()
            ->assertSessionHasErrors(['btm']);
    }

    public function test_detail_mutasi_menyertakan_debit_kredit_saldo_berjalan(): void
    {
        $this->seedMutations();

        $detail = $this->service()->detail(self::REK);
        $rows = $detail['mutasi']->items();

        $this->assertEquals(20000, $detail['total_debit']);
        $this->assertEquals(62000, $detail['total_kredit']);
        $this->assertCount(4, $rows);
        $this->assertSame([1004, 1003, 1002, 1001], array_column($rows, 'tabtrans_id'));
        $this->assertEquals([0, 0, 20000, 0], array_column($rows, 'debit'));
        $this->assertEquals([7000, 5000, 0, 50000], array_column($rows, 'kredit'));
        $this->assertEquals([142000, 135000, 130000, 150000], array_column($rows, 'saldo'));
    }
}
