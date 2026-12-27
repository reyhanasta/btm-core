<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Role;
use Tests\LegacyTestCase;

class WebPagesTest extends LegacyTestCase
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

    public function test_guest_diarahkan_ke_login(): void
    {
        $this->get('/dashboard')->assertRedirect(route('login'));
        $this->get('/nasabah')->assertRedirect(route('login'));
        $this->get('/')->assertRedirect(route('login'));
    }

    public function test_semua_halaman_utama_bisa_dibuka_user_login(): void
    {
        $user = $this->user('teller', 20025);

        $this->actingAs($user)->get('/dashboard')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('dashboard')
                ->where('stats.jumlah_nasabah', 1)
                ->where('stats.rekening_tabungan_aktif', 1)
                ->where('stats.kredit_aktif', 1));

        $this->actingAs($user)->get('/nasabah')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('nasabah/index')
                ->where('items.data.0.nasabah_id', '000001')
                ->where('openCreateSheet', false));

        $this->actingAs($user)->get('/nasabah/000001')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('nasabah/show')
                ->where('nasabah.nama_nasabah', 'NASABAH UJI')
                ->has('nasabah.tabung', 1)
                ->has('nasabah.kredit', 1));

        $this->actingAs($user)->get('/tabungan')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('tabungan/index'));

        $this->actingAs($user)->get('/tabungan/06-100-000001')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('tabungan/show')
                ->where('tabung.no_rekening', '06-100-000001'));

        $this->actingAs($user)->get('/kredit')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('kredit/index')
                ->where('stats.active_count', 1)
                ->where('openRealisasi', false)
                ->has('initialCustomers', 1)
                ->has('integrasi', 1));

        $this->actingAs($user)->get('/kredit/06-001-000001')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('kredit/show'));

        $this->actingAs($user)->get('/gl/neraca-percobaan')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('gl/neraca-percobaan')
                ->has('rows', 15));

        $this->actingAs($user)->get('/gl/buku-besar?kode_perk=20101')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('gl/buku-besar'));

        $this->actingAs($user)->get('/gl/jurnal')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('gl/jurnal'));
    }

    public function test_hanya_admin_boleh_tambah_edit_nasabah(): void
    {
        $teller = $this->user('teller', 20025);
        $this->actingAs($teller)->get('/nasabah/create')->assertForbidden();
        $this->actingAs($teller)->post('/nasabah', ['nama_nasabah' => 'X'])->assertForbidden();

        $admin = $this->user('admin', 1);
        $this->actingAs($admin)->get('/nasabah/create')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('nasabah/index')
                ->where('openCreateSheet', true)
                ->has('refs.identitas'));
        $this->actingAs($admin)->get('/nasabah/000001/edit')->assertOk();

        $this->actingAs($admin)->post('/nasabah', [
            'nama_nasabah' => 'NASABAH BARU',
            'jenis_kelamin' => 'P',
            'alamat' => 'Jl. Mawar 1',
        ])->assertRedirect();

        $row = DB::connection('legacy')->table('nasabah')->where('nasabah_id', '000002')->first();
        $this->assertNotNull($row);
        $this->assertSame('NASABAH BARU', $row->nama_nasabah);
    }

    public function test_simpan_nasabah_dari_sheet_kembali_ke_daftar(): void
    {
        $admin = $this->user('admin', 1);

        $this->actingAs($admin)->post('/nasabah', [
            'nama_nasabah' => 'NASABAH SHEET',
            'redirect_to' => 'index',
        ])->assertRedirect(route('nasabah.index'));

        $this->assertDatabaseHas('nasabah', [
            'nasabah_id' => '000002',
            'nama_nasabah' => 'NASABAH SHEET',
        ], 'legacy');
    }

    public function test_modal_realisasi_dan_pencarian_nasabah(): void
    {
        $teller = $this->user('teller', 20025);

        $this->actingAs($teller)->get('/kredit/create?nasabah_id=000001')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('kredit/index')
                ->where('openRealisasi', true)
                ->where('selected.nasabah_id', '000001')
                ->where('integrasi.0.kode_integrasi', '001'));

        $this->actingAs($teller)->getJson('/kredit/nasabah?q=UJI')
            ->assertOk()
            ->assertJsonPath('data.0.nasabah_id', '000001');

        DB::connection('legacy')->table('nasabah')->insert([
            'nasabah_id' => '000002',
            'nama_nasabah' => 'NASABAH BELUM VERIFIKASI',
            'alamat' => 'Jl. Uji No. 2',
            'jenis_kelamin' => 'P',
            'verifikasi' => '0',
            'kode_kantor' => '06',
            'userid' => 1,
        ]);

        $this->actingAs($teller)->getJson('/kredit/nasabah?q=BELUM')
            ->assertOk()
            ->assertJsonCount(0, 'data');

        $supervisor = $this->user('supervisor', 9999);
        $this->actingAs($supervisor)->getJson('/kredit/nasabah')->assertForbidden();
    }

    public function test_akuntansi_boleh_transaksi_tapi_tidak_kelola_nasabah(): void
    {
        $akuntansi = $this->user('akuntansi', -3070);

        // transaksi tabungan & kredit diizinkan
        $this->actingAs($akuntansi)->get('/tabungan/create')->assertOk();
        $this->actingAs($akuntansi)->get('/kredit/create')->assertOk();

        // kelola nasabah tetap admin saja
        $this->actingAs($akuntansi)->get('/nasabah/create')->assertForbidden();
    }

    public function test_role_tidak_dikenal_bisa_baca_tapi_tidak_bisa_tulis(): void
    {
        $supervisor = $this->user('supervisor', 9999);

        // baca tetap terbuka untuk role apa pun (seperti sebelumnya)
        $this->actingAs($supervisor)->get('/dashboard')->assertOk();
        $this->actingAs($supervisor)->get('/nasabah')->assertOk();
        $this->actingAs($supervisor)->get('/tabungan')->assertOk();
        $this->actingAs($supervisor)->get('/kredit')->assertOk();

        // tulis diblokir tanpa permission
        $this->actingAs($supervisor)->get('/nasabah/create')->assertForbidden();
        $this->actingAs($supervisor)->get('/tabungan/create')->assertForbidden();
        $this->actingAs($supervisor)->get('/kredit/create')->assertForbidden();
    }

    public function test_props_inertia_membagikan_roles_dan_permissions(): void
    {
        $teller = $this->user('teller', 20025);

        $this->actingAs($teller)->get('/dashboard')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('dashboard')
                ->where('auth.user.roles', ['teller'])
                ->where('auth.user.permissions', fn (Collection $permissions) => $permissions->contains('tabungan.transact')
                    && $permissions->contains('kredit.transact')
                    && ! $permissions->contains('nasabah.manage')));

        $admin = $this->user('admin', 1);
        $this->actingAs($admin)->get('/dashboard')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('dashboard')
                ->where('auth.user.roles', ['admin'])
                ->where('auth.user.permissions', fn (Collection $permissions) => $permissions->contains('nasabah.manage')));
    }

    public function test_alur_http_buka_rekening_setoran_tarikan_transfer_dan_kuitansi(): void
    {
        $teller = $this->user('teller', 20025);

        // buka rekening dengan setoran awal
        $this->actingAs($teller)->post('/tabungan', [
            'nasabah_id' => '000001',
            'kode_produk' => '100',
            'setoran_awal' => 20000,
        ])->assertRedirect(route('tabungan.show', '06-100-000002'));

        $rek = DB::connection('legacy')->table('tabung')->where('no_rekening', '06-100-000002')->first();
        $this->assertNotNull($rek);
        $this->assertEquals(20000, (float) $rek->saldo_akhir);

        // setoran 50.000 pada rekening fixture
        $setoran = $this->actingAs($teller)->post('/tabungan/06-100-000001/setoran', ['nominal' => 50000]);
        $setoran->assertRedirect(route('tabungan.show', '06-100-000001'));

        $rowSetoran = DB::connection('legacy')->table('tabtrans')->where('no_rekening', '06-100-000001')->first();
        $this->assertSame('', $rowSetoran->kuitansi);
        $setoran->assertToast('success', "Setoran berhasil. Kuitansi K-{$rowSetoran->tabtrans_id}.");
        $this->assertEquals(150000, (float) DB::connection('legacy')->table('tabung')->where('no_rekening', '06-100-000001')->value('saldo_akhir'));

        // penarikan 90.000 (sisa 60.000) OK
        $this->actingAs($teller)->post('/tabungan/06-100-000001/tarikan', ['nominal' => 90000])
            ->assertRedirect(route('tabungan.show', '06-100-000001'));
        $this->assertEquals(60000, (float) DB::connection('legacy')->table('tabung')->where('no_rekening', '06-100-000001')->value('saldo_akhir'));

        // penarikan melebihi saldo → kembali dengan error btm
        $this->actingAs($teller)->from('/tabungan/06-100-000001')
            ->post('/tabungan/06-100-000001/tarikan', ['nominal' => 999999])
            ->assertRedirect('/tabungan/06-100-000001')
            ->assertSessionHasErrors('btm');

        // transfer 10.000 ke rekening kedua
        $this->actingAs($teller)->post('/tabungan/transfer', [
            'dari_rekening' => '06-100-000001',
            'ke_rekening' => '06-100-000002',
            'nominal' => 10000,
        ])->assertRedirect(route('tabungan.show', '06-100-000001'));
        $this->assertEquals(50000, (float) DB::connection('legacy')->table('tabung')->where('no_rekening', '06-100-000001')->value('saldo_akhir'));
        $this->assertEquals(30000, (float) DB::connection('legacy')->table('tabung')->where('no_rekening', '06-100-000002')->value('saldo_akhir'));

        // kuitansi setoran pertama
        $firstSetoran = DB::connection('legacy')->table('tabtrans')->where('no_rekening', '06-100-000001')->where('kode_trans', '100')->first();
        $this->actingAs($teller)->get("/kuitansi/tab/{$firstSetoran->tabtrans_id}")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('kuitansi/show')
                ->where('kuitansi.terbilang', 'lima puluh ribu rupiah')
                ->where('kuitansi.no_rekening', '06-100-000001'));
    }

    public function test_alur_http_realisasi_dan_angsuran_kredit_serta_kuitansi(): void
    {
        $teller = $this->user('teller', 20025);
        $admin = $this->user('admin', 1);

        $this->actingAs($teller)->post('/kredit', [
            'nasabah_id' => '000001',
            'jml_pinjaman' => 1000000,
            'jml_angsuran' => 100,
            'jml_mark_up' => 100000,
            'kode_integrasi' => '001',
        ])->assertRedirect(route('kredit.show', '06-001-000002'))
            ->assertToast('success', 'Draft pembiayaan 06-001-000002 berhasil disimpan dan menunggu verifikasi.');

        $draft = DB::connection('legacy')->table('kredit')->where('no_rekening', '06-001-000002')->first();
        $this->assertNotNull($draft);
        $this->assertSame(0, (int) $draft->status);
        $this->assertSame('0', $draft->verifikasi);
        $this->assertEquals(100000, (float) $draft->jml_mark_up);
        $this->assertEquals(0, (float) $draft->perc_denda);
        $this->assertSame(0, DB::connection('legacy')->table('kretrans')->where('no_rekening', '06-001-000002')->count());

        // Draft belum diverifikasi → realisasi ditolak.
        $this->actingAs($teller)->from('/kredit/06-001-000002')
            ->post('/kredit/06-001-000002/realisasi')
            ->assertRedirect('/kredit/06-001-000002')
            ->assertSessionHasErrors('btm');

        $this->actingAs($admin)->from('/verifikasi')
            ->post('/verifikasi/kredit/06-001-000002')
            ->assertRedirect('/verifikasi')
            ->assertToast('success', 'Rekening pembiayaan 06-001-000002 berhasil diverifikasi.');
        $this->assertSame(0, (int) DB::connection('legacy')->table('kredit')->where('no_rekening', '06-001-000002')->value('status'));

        $this->actingAs($teller)->post('/kredit/06-001-000002/realisasi')
            ->assertRedirect(route('kredit.show', '06-001-000002'))
            ->assertToast('success', 'Pembiayaan 06-001-000002 berhasil direalisasikan.');

        $kredit = DB::connection('legacy')->table('kredit')->where('no_rekening', '06-001-000002')->first();
        $this->assertSame(1, (int) $kredit->status);
        $this->assertSame('1', $kredit->verifikasi);
        $this->assertSame(date('Y-m-d'), $kredit->tgl_realisasi);
        $this->assertSame(101, DB::connection('legacy')->table('kretrans')->where('no_rekening', '06-001-000002')->count());

        // angsuran ke-1 pada rekening fixture; denda dari request diabaikan (tanpa denda keterlambatan)
        $angsuran = $this->actingAs($teller)->post('/kredit/06-001-000001/angsuran', [
            'pokok' => 50000,
            'bunga' => 5000,
            'denda' => 9999,
        ])->assertRedirect(route('kredit.show', '06-001-000001'));

        $trx = DB::connection('legacy')->table('kretrans')->where('no_rekening', '06-001-000001')->first();
        $this->assertNotNull($trx);
        $this->assertSame(1, (int) $trx->angsuran_ke);
        $this->assertEquals(0, (float) $trx->denda);
        $angsuran->assertToast('success', "Angsuran ke-{$trx->angsuran_ke} berhasil. Kuitansi {$trx->kuitansi}.");

        $this->actingAs($teller)->get("/kuitansi/kre/{$trx->kretrans_id}")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('kuitansi/show')
                ->where('kuitansi.terbilang', 'lima puluh lima ribu rupiah')
                ->where('kuitansi.jenis', 'Angsuran Pembiayaan Tunai'));

        // angsuran melebihi sisa pokok → error
        $this->actingAs($teller)->from('/kredit/06-001-000001')
            ->post('/kredit/06-001-000001/angsuran', ['pokok' => 99999999, 'bunga' => 0])
            ->assertRedirect('/kredit/06-001-000001')
            ->assertSessionHasErrors('btm');
    }

    public function test_halaman_gl_buku_besar_menampilkan_mutasi_transaksi_baru(): void
    {
        $teller = $this->user('teller', 20025);
        $this->actingAs($teller)->post('/tabungan/06-100-000001/setoran', ['nominal' => 50000])->assertRedirect();

        $today = date('Y-m-d');
        $this->actingAs($teller)->get("/gl/buku-besar?kode_perk=20101&dari={$today}&sampai={$today}")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('gl/buku-besar')
                ->has('rows', 1)
                ->where('rows.0.debet', 0)
                ->where('rows.0.kredit', 50000)
                ->where('rows.0.uraian', 'Setoran Tabungan Tunai an: 06-100-000001 NASABAH UJI')
                ->where('perkiraan.kode_perk', '20101'));

        $this->actingAs($teller)->get("/gl/jurnal?dari={$today}&sampai={$today}")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('gl/jurnal')
                ->has('masters.data', 1)
                ->where('masters.data.0.modul', 'TAB')
                ->has('masters.data.0.details', 2));
    }

    public function test_rekening_tidak_ditemukan_404(): void
    {
        $user = $this->user('teller', 20025);

        $this->actingAs($user)->get('/tabungan/06-100-999999')->assertNotFound();
        $this->actingAs($user)->get('/kredit/06-001-999999')->assertNotFound();
        $this->actingAs($user)->get('/kuitansi/tab/999999')->assertNotFound();
        $this->actingAs($user)->get('/kuitansi/xyz/1')->assertNotFound();
    }
}
