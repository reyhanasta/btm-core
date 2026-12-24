<?php

namespace Tests\Feature;

use App\Models\BtmSetting;
use App\Models\Spp;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Role;
use Tests\LegacyTestCase;

class SppTest extends LegacyTestCase
{
    private function user(?string $role = null, int $legacyId = 1): User
    {
        $user = User::factory()->create([
            'legacy_user_id' => $legacyId,
            'email_verified_at' => now(),
        ]);

        if ($role !== null) {
            $user->assignRole(Role::findOrCreate($role, 'web'));
        }

        return $user;
    }

    /** @return array<string, mixed> */
    private function payload(array $overrides = []): array
    {
        return [
            'nama_pihak_1' => 'BUDI SANTOSO',
            'nama_pihak_2' => 'ANDI PRATAMA',
            'nama_pihak_3' => 'SITI AMINAH',
            'nama_pihak_4' => 'RUDI HARTONO',
            'alamat_pihak_1' => 'JL. MERDEKA NO. 12, KAMPUNG DAGANG',
            'ktp_pihak_1' => '1402110101800001',
            'jaminan' => 'Seluruh barang dagangan',
            'usaha' => 'jualan RUJAK BUAH',
            'product' => 'BUAH DLL',
            'no_akad' => '100',
            'payment_type' => 'MURABAHAH',
            'tanggal_pencairan' => '2026-12-21',
            'plafon' => 100000000,
            'biaya_profisi' => 2000000,
            'biaya_adm' => 500000,
            'biaya_materai' => 10000,
            'fee_materai' => 0,
            'pendapatan_murabaah' => 0,
            'pembiayaan_murabaah' => 100000000,
            ...$overrides,
        ];
    }

    public function test_user_tanpa_permission_tidak_bisa_buat_spp(): void
    {
        $user = $this->user();

        $this->actingAs($user)->get('/spp/create')->assertForbidden();
        $this->actingAs($user)->post('/spp', $this->payload())->assertForbidden();
        $this->assertSame(0, Spp::query()->count());
    }

    public function test_admin_bisa_menyimpan_dan_melihat_spp(): void
    {
        $admin = $this->user('admin');

        $this->actingAs($admin)->get('/spp/create')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('spp/create')
                ->where('defaultPembuat', $admin->name));

        $response = $this->actingAs($admin)->post('/spp', $this->payload());

        $spp = Spp::query()->firstOrFail();
        $response->assertRedirect(route('spp.show', $spp))
            ->assertSessionHas('success', 'SPP tersimpan.');

        $row = DB::table('spps')->where('id', $spp->id)->first();
        $this->assertNotNull($row);
        $this->assertSame('BUDI SANTOSO', $row->nama_pihak_1);
        $this->assertSame('ANDI PRATAMA', $row->nama_pihak_2);
        $this->assertSame('SITI AMINAH', $row->nama_pihak_3);
        $this->assertSame('RUDI HARTONO', $row->nama_pihak_4);
        $this->assertSame('100', $row->no_akad);
        $this->assertSame('MURABAHAH', $row->payment_type);
        $this->assertSame('2026-12-21', $row->tanggal_pencairan);
        $this->assertEquals(100000000, (float) $row->plafon);
        $this->assertEquals(2000000, (float) $row->biaya_profisi);
        $this->assertEquals(500000, (float) $row->biaya_adm);
        $this->assertEquals(10000, (float) $row->biaya_materai);
        $this->assertEquals(0, (float) $row->fee_materai);
        $this->assertEquals(0, (float) $row->pendapatan_murabaah);
        $this->assertEquals(100000000, (float) $row->pembiayaan_murabaah);
        $this->assertSame('JL. MERDEKA NO. 12, KAMPUNG DAGANG', $row->alamat_pihak_1);
        $this->assertSame('1402110101800001', $row->ktp_pihak_1);
        $this->assertSame('Seluruh barang dagangan', $row->jaminan);
        $this->assertSame('jualan RUJAK BUAH', $row->usaha);
        $this->assertSame('BUAH DLL', $row->product);
        $this->assertSame($admin->id, (int) $row->user_id);
        $this->assertSame('2026-12-21', $spp->tanggal_pencairan?->format('Y-m-d'));

        $this->actingAs($admin)->get(route('spp.show', $spp))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('spp/show')
                ->where('spp.id', $spp->id)
                ->where('spp.no_akad', '100'));
    }

    public function test_pdf_spp_dikembalikan_sebagai_pdf(): void
    {
        $admin = $this->user('admin');
        $spp = Spp::create([
            ...$this->payload(),
            'user_id' => $admin->id,
        ]);

        $response = $this->actingAs($admin)->get(route('spp.pdf', $spp));

        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', (string) $response->getContent());
    }

    public function test_validasi_wajib_nama_pihak_1(): void
    {
        $admin = $this->user('admin');

        $this->actingAs($admin)->from('/spp/create')
            ->post('/spp', $this->payload(['nama_pihak_1' => '']))
            ->assertRedirect('/spp/create')
            ->assertSessionHasErrors('nama_pihak_1');
    }

    public function test_akad_dikembalikan_sebagai_pdf(): void
    {
        $admin = $this->user('admin');
        $spp = Spp::create([
            ...$this->payload(),
            'user_id' => $admin->id,
        ]);

        $response = $this->actingAs($admin)->get(route('spp.akad', $spp));

        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', (string) $response->getContent());
    }

    public function test_validasi_wajib_alamat_dan_ktp_debitur(): void
    {
        $admin = $this->user('admin');

        $this->actingAs($admin)->from('/spp/create')
            ->post('/spp', $this->payload(['alamat_pihak_1' => '', 'ktp_pihak_1' => '']))
            ->assertRedirect('/spp/create')
            ->assertSessionHasErrors(['alamat_pihak_1', 'ktp_pihak_1']);

        $this->assertSame(0, Spp::query()->count());
    }

    public function test_simpan_spp_menaikkan_no_akad_setting(): void
    {
        $admin = $this->user('admin');

        $this->actingAs($admin)->post('/spp', $this->payload())
            ->assertRedirect();

        $this->assertSame('101', BtmSetting::get('spp_no_akad'));
    }

    public function test_no_akad_manual_mengikuti_nomor_terpakai(): void
    {
        $admin = $this->user('admin');

        $this->actingAs($admin)
            ->post('/spp', $this->payload(['no_akad' => '150']))
            ->assertRedirect();

        $this->assertSame('151', BtmSetting::get('spp_no_akad'));
    }

    public function test_no_akad_non_digit_ditolak(): void
    {
        $admin = $this->user('admin');

        $this->actingAs($admin)->from('/spp/create')
            ->post('/spp', $this->payload(['no_akad' => 'AKD/001/XII/2026']))
            ->assertRedirect('/spp/create')
            ->assertSessionHasErrors('no_akad');

        $this->assertSame(0, Spp::query()->count());
    }

    public function test_form_spp_prefill_no_akad_dari_setting(): void
    {
        BtmSetting::put('spp_no_akad', '100');

        $this->actingAs($this->user('admin'))->get('/spp/create')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('spp/create')
                ->where('defaultNoAkad', '100'));
    }

    public function test_riwayat_spp_menampilkan_record(): void
    {
        $admin = $this->user('admin');
        Spp::create([
            ...$this->payload(),
            'user_id' => $admin->id,
        ]);

        $this->actingAs($admin)->get('/spp')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('spp/index')
                ->has('spps.data', 1)
                ->where('spps.data.0.no_akad', '100')
                ->where('spps.data.0.nama_pihak_1', 'BUDI SANTOSO'));
    }
}
