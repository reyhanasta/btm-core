<?php

namespace Tests\Feature;

use App\Exceptions\BtmException;
use App\Legacy\IbsSettings;
use App\Models\Activity;
use App\Models\User;
use App\Services\AccountingPeriodService;
use App\Services\LoanService;
use App\Services\ManualJournalService;
use App\Services\SavingsService;
use App\Services\VerificationService;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Role;
use Tests\LegacyTestCase;

class AccountingTest extends LegacyTestCase
{
    private function user(string $role, int $legacyId = 1): User
    {
        $user = User::factory()->create([
            'legacy_user_id' => $legacyId,
            'email_verified_at' => now(),
        ]);

        $user->assignRole(Role::findOrCreate($role, 'web'));

        return $user;
    }

    private function withSettings(array $overrides = []): void
    {
        $this->app->instance(IbsSettings::class, new IbsSettings($overrides));

        foreach ([
            ManualJournalService::class,
            AccountingPeriodService::class,
            SavingsService::class,
            LoanService::class,
        ] as $service) {
            $this->app->forgetInstance($service);
        }
    }

    private function savingsWithSettings(): SavingsService
    {
        $this->withSettings([
            'TAB_TRANSAKSI_BACK_DATE' => 'YA',
            'SYS_AKTIF_TUTUP_TRANSAKSI' => 'TIDAK',
            'SYS_AKTIF_TUTUP_TRANSAKSI_BULANAN' => 'TIDAK',
        ]);

        return $this->app->make(SavingsService::class);
    }

    private function addAccount(
        string $code,
        string $parent,
        string $name,
        string $type,
        string $groupOrDetail = 'D',
        string $normal = 'D',
    ): void {
        $conn = DB::connection('legacy');
        $parentRow = $parent === '0'
            ? null
            : $conn->table('perkiraan')->where('kode_perk', $parent)->first();

        $level = $parentRow ? (int) $parentRow->level_perk + 1 : 0;
        $id = max((int) $conn->table('perkiraan')->max('id_perk') + 1, 1000000);

        $conn->table('perkiraan')->insert([
            'kode_perk' => $code,
            'nama_perk' => $name,
            'kode_induk' => $parent,
            'level_perk' => $level,
            'type_perk' => $type,
            'g_or_d' => $groupOrDetail,
            'd_or_k' => $normal,
            'is_bank' => 'F',
            'just_a_trigger' => '0',
            'saldo_awal' => 0,
            'saldo_debet' => 0,
            'saldo_kredit' => 0,
            'saldo_akhir' => 0,
            'id_perk' => $id,
            'id_induk' => $parentRow ? (int) $parentRow->id_perk : 0,
        ]);
    }

    private function journalLines(array $lines): array
    {
        return [
            'tanggal' => date('Y-m-d'),
            'uraian' => 'Uji jurnal',
            'lines' => array_map(fn (array $line): array => [
                'kode_perk' => $line[0],
                'debet' => $line[1],
                'kredit' => $line[2],
            ], $lines),
        ];
    }

    public function test_guest_dan_teller_tidak_bisa_mengelola_akuntansi_tapi_bisa_baca_laporan(): void
    {
        $this->get('/gl/perkiraan')->assertRedirect(route('login'));
        $this->post('/gl/jurnal', [])->assertRedirect(route('login'));
        $this->get('/gl/tutup-buku')->assertRedirect(route('login'));

        $teller = $this->user('teller', 20025);
        $this->actingAs($teller)->get('/gl/perkiraan')->assertForbidden();
        $this->actingAs($teller)->get('/gl/perkiraan/create')->assertForbidden();
        $this->actingAs($teller)->post('/gl/perkiraan', [])->assertForbidden();
        $this->actingAs($teller)->delete('/gl/perkiraan/1010101')->assertForbidden();
        $this->actingAs($teller)->get('/gl/jurnal/create')->assertForbidden();
        $this->actingAs($teller)->post('/gl/jurnal', [])->assertForbidden();
        $this->actingAs($teller)->get('/gl/tutup-buku')->assertForbidden();
        $this->actingAs($teller)->post('/gl/tutup-buku', ['tanggal' => date('Y-m-d')])->assertForbidden();
        $this->actingAs($teller)->post('/gl/tutup-buku/kunci', ['tanggal' => date('Y-m-d')])->assertForbidden();

        // Laporan tetap terbuka untuk semua role yang login.
        $this->actingAs($teller)->get('/gl/neraca')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('gl/neraca'));
        $this->actingAs($teller)->get('/gl/laba-rugi')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('gl/laba-rugi'));

        $akuntansi = $this->user('akuntansi', -3070);
        $this->actingAs($akuntansi)->get('/gl/perkiraan')->assertOk();
        $this->actingAs($akuntansi)->get('/gl/jurnal/create')->assertOk();
        $this->actingAs($akuntansi)->get('/gl/tutup-buku')->assertOk();
    }

    public function test_admin_melihat_dan_mencari_coa(): void
    {
        $admin = $this->user('admin', 1);

        $this->actingAs($admin)->get('/gl/perkiraan')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('gl/perkiraan')
                ->where('filters.q', '')
                ->has('rows', 15));

        $this->actingAs($admin)->get('/gl/perkiraan?q=1010101')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('gl/perkiraan')
                ->where('filters.q', '1010101')
                ->has('rows', 1)
                ->where('rows.0.kode_perk', '1010101'));
    }

    public function test_coa_crud_dan_validasi_hierarki(): void
    {
        $admin = $this->user('admin', 1);

        $this->actingAs($admin)->post('/gl/perkiraan', [
            'kode_perk' => '5',
            'kode_induk' => '0',
            'nama_perk' => 'BIAYA',
            'type_perk' => 'BIAYA',
            'g_or_d' => 'G',
            'd_or_k' => 'D',
            'is_bank' => false,
        ])->assertRedirect(route('coa.index'))
            ->assertToast('success', 'Akun perkiraan 5 berhasil dibuat.');

        $root = DB::connection('legacy')->table('perkiraan')->where('kode_perk', '5')->first();
        $this->assertNotNull($root);
        $this->assertSame('0', trim((string) $root->kode_induk));
        $this->assertSame(0, (int) $root->level_perk);
        $this->assertSame('BIAYA', $root->type_perk);
        $this->assertSame('G', $root->g_or_d);
        $this->assertSame('D', $root->d_or_k);
        $this->assertGreaterThanOrEqual(1000000, (int) $root->id_perk);

        $this->actingAs($admin)->post('/gl/perkiraan', [
            'kode_perk' => '501',
            'kode_induk' => '5',
            'nama_perk' => 'BIAYA OPERASIONAL',
            'type_perk' => 'BIAYA',
            'g_or_d' => 'G',
            'd_or_k' => 'D',
        ])->assertRedirect(route('coa.index'));

        $level1 = DB::connection('legacy')->table('perkiraan')->where('kode_perk', '501')->first();
        $this->assertNotNull($level1);
        $this->assertSame(1, (int) $level1->level_perk);
        $this->assertSame('5', trim((string) $level1->kode_induk));
        $this->assertSame((int) $root->id_perk, (int) $level1->id_induk);
        $this->assertGreaterThan((int) $root->id_perk, (int) $level1->id_perk);

        $this->actingAs($admin)->post('/gl/perkiraan', [
            'kode_perk' => '50101',
            'kode_induk' => '501',
            'nama_perk' => 'BIAYA LISTRIK',
            'type_perk' => 'BIAYA',
            'g_or_d' => 'D',
            'd_or_k' => 'D',
        ])->assertRedirect(route('coa.index'));

        $level2 = DB::connection('legacy')->table('perkiraan')->where('kode_perk', '50101')->first();
        $this->assertSame(2, (int) $level2->level_perk);

        // Validasi hierarki: prefix salah, panjang salah, duplikat, induk tidak ada.
        $invalid = [
            ['kode_perk' => '601', 'kode_induk' => '5', 'nama_perk' => 'PREFIX SALAH', 'type_perk' => 'BIAYA', 'g_or_d' => 'D', 'd_or_k' => 'D'],
            ['kode_perk' => '50', 'kode_induk' => '5', 'nama_perk' => 'PANJANG SALAH', 'type_perk' => 'BIAYA', 'g_or_d' => 'D', 'd_or_k' => 'D'],
            ['kode_perk' => '100', 'kode_induk' => '0', 'nama_perk' => 'DUPLIKAT', 'type_perk' => 'HARTA', 'g_or_d' => 'G', 'd_or_k' => 'D'],
            ['kode_perk' => '59901', 'kode_induk' => '599', 'nama_perk' => 'INDUK HILANG', 'type_perk' => 'BIAYA', 'g_or_d' => 'D', 'd_or_k' => 'D'],
        ];
        foreach ($invalid as $payload) {
            $this->actingAs($admin)->from('/gl/perkiraan/create')
                ->post('/gl/perkiraan', $payload)
                ->assertRedirect('/gl/perkiraan/create')
                ->assertSessionHasErrors('btm');
        }

        // Edit nama akun yang memiliki sub-akun (fixture legacy g_or_d=D) tetap boleh.
        $this->actingAs($admin)->from('/gl/perkiraan/50101/edit')
            ->put('/gl/perkiraan/50101', [
                'nama_perk' => 'BIAYA LISTRIK DAN TELPON',
                'type_perk' => 'BIAYA',
                'g_or_d' => 'D',
                'd_or_k' => 'D',
            ])
            ->assertRedirect(route('coa.index'))
            ->assertToast('success', 'Akun perkiraan 50101 berhasil diperbarui.');

        $this->assertSame(
            'BIAYA LISTRIK DAN TELPON',
            DB::connection('legacy')->table('perkiraan')->where('kode_perk', '50101')->value('nama_perk'),
        );

        $this->actingAs($admin)->get('/gl/perkiraan/50101/edit')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('gl/perkiraan-form')
                ->where('perkiraan.kode_perk', '50101'));
        $this->actingAs($admin)->get('/gl/perkiraan/99999/edit')->assertNotFound();

        // Hapus akun detail yang belum terpakai.
        $this->actingAs($admin)->from('/gl/perkiraan')
            ->delete('/gl/perkiraan/50101')
            ->assertRedirect('/gl/perkiraan')
            ->assertToast('success', 'Akun perkiraan 50101 berhasil dihapus.');
        $this->assertNull(DB::connection('legacy')->table('perkiraan')->where('kode_perk', '50101')->first());
    }

    public function test_coa_guard_ubah_tipe_dan_hapus_akun_terpakai(): void
    {
        $admin = $this->user('admin', 1);
        $this->actingAs($admin);

        $this->app->make(ManualJournalService::class)->post($this->journalLines([
            ['1010101', 100000, 0],
            ['40101', 0, 100000],
        ]), 1);

        // Tipe akun dengan mutasi tidak boleh diubah.
        $this->actingAs($admin)->from('/gl/perkiraan/40101/edit')
            ->put('/gl/perkiraan/40101', [
                'nama_perk' => 'PENDAPATAN MUROBAHAH',
                'type_perk' => 'HARTA',
                'g_or_d' => 'D',
                'd_or_k' => 'K',
            ])
            ->assertRedirect('/gl/perkiraan/40101/edit')
            ->assertSessionHasErrors('btm');
        $this->assertSame(
            'PENDAPATAN',
            DB::connection('legacy')->table('perkiraan')->where('kode_perk', '40101')->value('type_perk'),
        );

        // Akun dengan transaksi tidak dapat dihapus.
        $this->actingAs($admin)->from('/gl/perkiraan')
            ->delete('/gl/perkiraan/40101')
            ->assertRedirect('/gl/perkiraan')
            ->assertToast('error', 'Akun 40101 sudah digunakan transaksi dan tidak dapat dihapus.');
        $this->assertNotNull(DB::connection('legacy')->table('perkiraan')->where('kode_perk', '40101')->first());

        // Akun induk yang punya sub-akun tidak dapat dihapus.
        $this->actingAs($admin)->from('/gl/perkiraan')
            ->delete('/gl/perkiraan/10101')
            ->assertRedirect('/gl/perkiraan')
            ->assertToast('error', 'Akun 10101 masih memiliki sub-akun dan tidak dapat dihapus.');

        // Akun yang dipakai mapping produk tidak dapat dihapus.
        $this->actingAs($admin)->from('/gl/perkiraan')
            ->delete('/gl/perkiraan/20101')
            ->assertRedirect('/gl/perkiraan')
            ->assertToast('error', 'Akun 20101 masih dipakai pada definisi produk/integrasi (tab_produk).');
        $this->assertNotNull(DB::connection('legacy')->table('perkiraan')->where('kode_perk', '20101')->first());
    }

    public function test_akuntansi_memposting_jurnal_manual_dan_masuk_jurnal_umum(): void
    {
        $akuntansi = $this->user('akuntansi', -3070);
        $today = date('Y-m-d');

        $this->actingAs($akuntansi)->get('/gl/jurnal/create')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('gl/jurnal-create')
                ->has('akun')
                ->where('tanggal', $today)
                ->where('lock_date', null));

        $this->actingAs($akuntansi)->from('/gl/jurnal/create')->post('/gl/jurnal', [
            'tanggal' => $today,
            'no_bukti' => 'JU-001',
            'uraian' => 'Setoran modal awal',
            'lines' => [
                ['kode_perk' => '1010101', 'debet' => 100000, 'kredit' => ''],
                ['kode_perk' => '40101', 'debet' => '', 'kredit' => 100000],
            ],
        ])
            ->assertRedirect(route('gl.jurnal', ['dari' => $today, 'sampai' => $today]))
            ->assertToast('success', 'Jurnal umum #1001 berhasil diposting.');

        $master = DB::connection('legacy')->table('transaksi_master')->sole();
        $this->assertSame('JU', $master->kode_jurnal);
        $this->assertSame('GL', $master->modul_id_source);
        $this->assertNull($master->trans_id_source);
        $this->assertSame('JU-001', $master->no_bukti);
        $this->assertSame($today, $master->tgl_trans);
        $this->assertSame('Setoran modal awal', $master->uraian);
        $this->assertSame(-3070, (int) $master->userid);

        $details = DB::connection('legacy')->table('transaksi_detail')->where('master_id', $master->trans_id)->orderBy('trans_id')->get();
        $this->assertCount(2, $details);
        $this->assertSame('1010101', $details[0]->kode_perk);
        $this->assertEquals(100000, (float) $details[0]->debet);
        $this->assertSame('40101', $details[1]->kode_perk);
        $this->assertEquals(100000, (float) $details[1]->kredit);

        $this->assertEquals(100000, (float) DB::connection('legacy')->table('perkiraan')->where('kode_perk', '1010101')->value('saldo_akhir'));
        $this->assertEquals(100000, (float) DB::connection('legacy')->table('perkiraan')->where('kode_perk', '40101')->value('saldo_akhir'));
        $this->assertEquals(100000, (float) DB::connection('legacy')->table('perkiraan')->where('kode_perk', '4')->value('saldo_akhir'));
        $this->assertTrue(Activity::query()->where('event', 'accounting.journal.post')->exists());

        $this->actingAs($akuntansi)->get('/gl/jurnal?dari='.$today.'&sampai='.$today)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('gl/jurnal')
                ->where('masters.data.0.kode_jurnal', 'JU')
                ->where('masters.data.0.modul', 'GL')
                ->where('masters.data.0.uraian', 'Setoran modal awal'));
    }

    public function test_validasi_jurnal_manual_menolak_input_tidak_valid_tanpa_menulis(): void
    {
        $akuntansi = $this->user('akuntansi', -3070);
        $today = date('Y-m-d');

        $this->addAccount('9', '0', 'AKUN GRUP UJI', 'HARTA', 'G', 'D');

        $invalidPayloads = [
            // Tidak seimbang.
            [
                'tanggal' => $today,
                'uraian' => 'Belum seimbang',
                'lines' => [
                    ['kode_perk' => '1010101', 'debet' => 50000, 'kredit' => ''],
                    ['kode_perk' => '20101', 'debet' => '', 'kredit' => 40000],
                ],
            ],
            // Akun grup.
            [
                'tanggal' => $today,
                'uraian' => 'Akun grup',
                'lines' => [
                    ['kode_perk' => '9', 'debet' => 1000, 'kredit' => ''],
                    ['kode_perk' => '1010101', 'debet' => '', 'kredit' => 1000],
                ],
            ],
            // Akun tidak ditemukan.
            [
                'tanggal' => $today,
                'uraian' => 'Akun salah',
                'lines' => [
                    ['kode_perk' => '9999999', 'debet' => 1000, 'kredit' => ''],
                    ['kode_perk' => '1010101', 'debet' => '', 'kredit' => 1000],
                ],
            ],
            // Satu baris berisi debet dan kredit sekaligus.
            [
                'tanggal' => $today,
                'uraian' => 'Dua sisi',
                'lines' => [
                    ['kode_perk' => '1010101', 'debet' => 1000, 'kredit' => 1000],
                    ['kode_perk' => '20101', 'debet' => '', 'kredit' => 1000],
                ],
            ],
            // Tanggal masa depan.
            [
                'tanggal' => date('Y-m-d', strtotime('+1 day')),
                'uraian' => 'Masa depan',
                'lines' => [
                    ['kode_perk' => '1010101', 'debet' => 1000, 'kredit' => ''],
                    ['kode_perk' => '20101', 'debet' => '', 'kredit' => 1000],
                ],
            ],
        ];

        foreach ($invalidPayloads as $payload) {
            $this->actingAs($akuntansi)->from('/gl/jurnal/create')
                ->post('/gl/jurnal', $payload)
                ->assertRedirect('/gl/jurnal/create')
                ->assertSessionHasErrors('btm');
        }

        // Minimal 2 baris (validasi struktur request).
        $this->actingAs($akuntansi)->from('/gl/jurnal/create')->post('/gl/jurnal', [
            'tanggal' => $today,
            'uraian' => 'Satu baris',
            'lines' => [
                ['kode_perk' => '1010101', 'debet' => 1000, 'kredit' => ''],
            ],
        ])->assertSessionHasErrors('lines');

        $this->assertSame(0, DB::connection('legacy')->table('transaksi_master')->count());
        $this->assertSame(0, DB::connection('legacy')->table('transaksi_detail')->count());
    }

    public function test_laporan_neraca_dan_laba_rugi_seimbang(): void
    {
        $this->addAccount('5', '0', 'BIAYA', 'BIAYA', 'G', 'D');
        $this->addAccount('501', '5', 'BIAYA OPERASIONAL', 'BIAYA', 'G', 'D');
        $this->addAccount('50101', '501', 'BIAYA ATK', 'BIAYA', 'D', 'D');

        $admin = $this->user('admin', 1);
        $this->actingAs($admin);
        $service = $this->app->make(ManualJournalService::class);

        $service->post($this->journalLines([
            ['1010101', 100000, 0],
            ['40101', 0, 100000],
        ]), 1);
        $service->post($this->journalLines([
            ['50101', 25000, 0],
            ['1010101', 0, 25000],
        ]), 1);

        $this->actingAs($admin)->get('/gl/neraca')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('gl/neraca')
                ->where('total_aset', 75000)
                ->where('kewajiban.total', 0)
                ->where('laba_berjalan', 75000)
                ->where('total_pasiva', 75000)
                ->where('selisih', 0)
                ->where('seimbang', true)
                ->has('aset.rows')
                ->has('modal.rows'));

        $this->actingAs($admin)->get('/gl/laba-rugi')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('gl/laba-rugi')
                ->where('pendapatan.total', 100000)
                ->where('biaya.total', 25000)
                ->where('laba_bersih', 75000));
    }

    public function test_kunci_periode_menolak_jurnal_manual_tabungan_dan_pembiayaan(): void
    {
        $admin = $this->user('admin', 1);
        $lockDate = '2026-12-19';
        $today = date('Y-m-d');

        $this->actingAs($admin)->from('/gl/tutup-buku')
            ->post('/gl/tutup-buku/kunci', ['tanggal' => $lockDate])
            ->assertRedirect(route('accounting.period.edit'))
            ->assertToast('success', "Periode dikunci sampai {$lockDate}.");

        $this->assertSame(
            $lockDate,
            DB::table('btm_settings')->where('name', 'accounting_period_lock')->value('value'),
        );

        $this->actingAs($admin)->get('/gl/tutup-buku')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('gl/tutup-buku')
                ->where('lock_date', $lockDate)
                ->where('effective_cutoff', $lockDate));

        // Jurnal manual pada tanggal terkunci ditolak.
        $this->actingAs($admin)->from('/gl/jurnal/create')->post('/gl/jurnal', [
            'tanggal' => $lockDate,
            'uraian' => 'Di periode terkunci',
            'lines' => [
                ['kode_perk' => '1010101', 'debet' => 1000, 'kredit' => ''],
                ['kode_perk' => '40101', 'debet' => '', 'kredit' => 1000],
            ],
        ])
            ->assertRedirect('/gl/jurnal/create')
            ->assertSessionHasErrors('btm');
        $this->assertSame(0, DB::connection('legacy')->table('transaksi_master')->count());

        // Tanggal setelah kunci (hari ini) tetap diterima.
        $this->actingAs($admin)->post('/gl/jurnal', [
            'tanggal' => $today,
            'uraian' => 'Setelah kunci',
            'lines' => [
                ['kode_perk' => '1010101', 'debet' => 1000, 'kredit' => ''],
                ['kode_perk' => '40101', 'debet' => '', 'kredit' => 1000],
            ],
        ])->assertRedirect(route('gl.jurnal', ['dari' => $today, 'sampai' => $today]));
        $this->assertSame(1, DB::connection('legacy')->table('transaksi_master')->count());

        // Kunci tidak boleh mundur.
        $this->actingAs($admin)->from('/gl/tutup-buku')
            ->post('/gl/tutup-buku/kunci', ['tanggal' => '2026-12-18'])
            ->assertRedirect('/gl/tutup-buku')
            ->assertSessionHasErrors('btm');

        // Kunci juga menolak transaksi tabungan dan realisasi kredit pada periode terkunci.
        $savings = $this->savingsWithSettings();
        try {
            $savings->open('000001', 0, $lockDate, 20025, '100');
            $this->fail('Seharusnya ditolak karena periode terkunci.');
        } catch (BtmException $e) {
            $this->assertStringContainsString('tutup buku', $e->getMessage());
        }

        try {
            $loans = $this->app->make(LoanService::class);
            $draft = $loans->createDraft([
                'nasabah_id' => '000001',
                'jml_pinjaman' => 500000,
                'jml_angsuran' => 100,
                'jml_mark_up' => 50000,
                'kode_integrasi' => '001',
            ], 20025);
            app(VerificationService::class)->verifyKredit($draft->no_rekening, 1);
            $loans->disburseDraft($draft->no_rekening, ['tgl' => $lockDate], 20025);
            $this->fail('Seharusnya ditolak karena periode terkunci.');
        } catch (BtmException $e) {
            $this->assertStringContainsString('tutup buku', $e->getMessage());
        }
    }

    public function test_tutup_buku_memposting_jurnal_cls_dan_mengunci_periode(): void
    {
        $this->addAccount('3', '0', 'MODAL', 'MODAL', 'G', 'K');
        $this->addAccount('301', '3', 'MODAL DISETOR', 'MODAL', 'G', 'K');
        $this->addAccount('30104', '301', 'LABA DITAHAN', 'MODAL', 'D', 'K');
        $this->addAccount('5', '0', 'BIAYA', 'BIAYA', 'G', 'D');
        $this->addAccount('501', '5', 'BIAYA OPERASIONAL', 'BIAYA', 'G', 'D');
        $this->addAccount('50101', '501', 'BIAYA ATK', 'BIAYA', 'D', 'D');

        $this->withSettings(['ACC_KODE_PERK_LABA_TAHUN_LALU' => '30104']);
        $admin = $this->user('admin', 1);
        $this->actingAs($admin);
        $today = date('Y-m-d');

        $journal = $this->app->make(ManualJournalService::class);
        $journal->post($this->journalLines([
            ['1010101', 100000, 0],
            ['40101', 0, 100000],
        ]), 1);
        $journal->post($this->journalLines([
            ['50101', 25000, 0],
            ['1010101', 0, 25000],
        ]), 1);

        $this->actingAs($admin)->get('/gl/tutup-buku')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('gl/tutup-buku')
                ->where('lock_date', null)
                ->where('closing_account', '30104')
                ->where('preview.total_pendapatan', 100000)
                ->where('preview.total_biaya', 25000)
                ->where('preview.laba_bersih', 75000)
                ->has('preview.rows', 2));

        $this->actingAs($admin)->from('/gl/tutup-buku')
            ->post('/gl/tutup-buku', ['tanggal' => $today])
            ->assertRedirect(route('accounting.period.edit'))
            ->assertToast('success', "Tutup buku per {$today} berhasil. Jurnal CLS #1007 diposting.");

        $cls = DB::connection('legacy')->table('transaksi_master')->where('kode_jurnal', 'CLS')->sole();
        $this->assertSame('CLS', $cls->modul_id_source);
        $this->assertNull($cls->trans_id_source);
        $this->assertSame($today, $cls->tgl_trans);
        $this->assertSame(4, DB::connection('legacy')->table('transaksi_detail')->where('master_id', $cls->trans_id)->count());

        $balance = fn (string $code): float => (float) DB::connection('legacy')->table('perkiraan')->where('kode_perk', $code)->value('saldo_akhir');
        $this->assertEquals(0, $balance('40101'));
        $this->assertEquals(0, $balance('50101'));
        $this->assertEquals(0, $balance('4'));
        $this->assertEquals(0, $balance('5'));
        $this->assertEquals(75000, $balance('30104'));
        $this->assertEquals(75000, $balance('3'));
        $this->assertSame($today, DB::table('btm_settings')->where('name', 'accounting_period_lock')->value('value'));
        $this->assertTrue(Activity::query()->where('event', 'accounting.period.close')->exists());

        $this->actingAs($admin)->get('/gl/neraca')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('gl/neraca')
                ->where('total_aset', 75000)
                ->where('modal.total', 75000)
                ->where('laba_berjalan', 0)
                ->where('total_pasiva', 75000)
                ->where('seimbang', true));

        $this->actingAs($admin)->get('/gl/laba-rugi')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('gl/laba-rugi')
                ->where('pendapatan.total', 0)
                ->where('biaya.total', 0)
                ->where('laba_bersih', 0));

        $this->actingAs($admin)->get('/gl/tutup-buku')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('gl/tutup-buku')
                ->where('lock_date', $today)
                ->has('preview.rows', 0));

        // Tutup buku tanggal yang sama ditolak dan tidak menambah jurnal CLS.
        $this->actingAs($admin)->from('/gl/tutup-buku')
            ->post('/gl/tutup-buku', ['tanggal' => $today])
            ->assertRedirect('/gl/tutup-buku')
            ->assertSessionHasErrors('btm');
        $this->assertSame(1, DB::connection('legacy')->table('transaksi_master')->where('kode_jurnal', 'CLS')->count());
    }
}
