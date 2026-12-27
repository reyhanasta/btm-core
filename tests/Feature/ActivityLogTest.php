<?php

namespace Tests\Feature;

use App\Models\Activity;
use App\Models\Nasabah;
use App\Models\Tabung;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Support\Facades\RateLimiter;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Role;
use Tests\LegacyTestCase;

class ActivityLogTest extends LegacyTestCase
{
    /**
     * @param  array<string, mixed>  $attributes
     */
    private function user(string $role, array $attributes = []): User
    {
        $user = User::factory()->create([
            'email_verified_at' => now(),
            ...$attributes,
        ]);

        $user->assignRole(Role::findOrCreate($role, 'web'));

        return $user;
    }

    public function test_guest_diarahkan_ke_login(): void
    {
        $this->get('/activity-logs')->assertRedirect(route('login'));
    }

    public function test_user_tanpa_permission_tidak_bisa_melihat_log_aktivitas(): void
    {
        $teller = $this->user('teller');

        $this->actingAs($teller)->get('/activity-logs')->assertForbidden();
    }

    public function test_admin_bisa_melihat_dan_memfilter_log_aktivitas(): void
    {
        $admin = $this->user('admin');

        $this->actingAs($admin)->post('/roles', [
            'name' => 'auditor',
            'permissions' => [],
        ]);

        $this->actingAs($admin)->get('/activity-logs')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('activity-logs/index')
                ->has('items.data')
                ->where('filters.q', '')
                ->where('filters.log_name', '')
                ->has('logNames')
                ->has('events'));

        $this->actingAs($admin)->get('/activity-logs?log_name=http')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('activity-logs/index')
                ->where('filters.log_name', 'http')
                ->where('items.data.0.log_name', 'http')
                ->where('items.data.0.event', 'roles.store'));

        $this->actingAs($admin)->get('/activity-logs?q=tidak-ada-cocok')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('activity-logs/index')
                ->has('items.data', 0));
    }

    public function test_audit_logger_merekam_causer_konteks_request_dan_menyensor_data_sensitif(): void
    {
        $user = $this->user('teller');

        $this->actingAs($user)->get('/dashboard')->assertOk();

        app(AuditLogger::class)->record(
            event: 'test.event',
            description: 'Uji pencatatan audit',
            properties: [
                'password' => 'rahasia',
                'nested' => ['token' => 'abc123', 'boleh' => 'ya'],
                'nominal' => 150000,
            ],
        );

        $row = Activity::query()->where('event', 'test.event')->sole();

        $this->assertSame($user->id, (int) $row->causer_id);
        $this->assertSame(User::class, $row->causer_type);
        $this->assertNotNull($row->request_id);
        $this->assertSame('127.0.0.1', $row->ip_address);
        $this->assertSame('http', parse_url((string) $row->url, PHP_URL_SCHEME));
        $this->assertSame('[REDACTED]', $row->getExtraProperty('password'));
        $this->assertSame('[REDACTED]', $row->getExtraProperty('nested.token'));
        $this->assertSame('ya', $row->getExtraProperty('nested.boleh'));
        $this->assertSame(150000, $row->getExtraProperty('nominal'));
    }

    public function test_request_mutasi_user_dicatat_middleware_dengan_input_dan_status(): void
    {
        $admin = $this->user('admin');

        $this->actingAs($admin)->post('/roles', [
            'name' => 'auditor',
            'permissions' => [],
        ])->assertRedirect();

        $row = Activity::query()
            ->where('log_name', 'http')
            ->where('event', 'roles.store')
            ->sole();

        $this->assertSame($admin->id, (int) $row->causer_id);
        $this->assertSame('POST', $row->method);
        $this->assertNotNull($row->request_id);
        $this->assertSame('auditor', $row->getExtraProperty('input.name'));
        $this->assertSame(302, $row->getExtraProperty('status_code'));
        $this->assertSame('roles.store', $row->getExtraProperty('route'));
    }

    public function test_request_gagal_validasi_tetap_dicatat_sebagai_audit(): void
    {
        $admin = $this->user('admin');

        $this->actingAs($admin)->post('/roles', [
            'name' => '',
            'permissions' => [],
        ])->assertSessionHasErrors('name');

        $this->assertDatabaseHas('activity_log', [
            'log_name' => 'http',
            'event' => 'roles.store',
            'causer_id' => (string) $admin->id,
            'method' => 'POST',
        ]);
    }

    public function test_event_autentikasi_dicatat_untuk_login_logout_dan_gagal(): void
    {
        $user = User::factory()->create([
            'email' => 'login@btm.test',
            'password' => 'rahasia123',
            'email_verified_at' => now(),
        ]);

        RateLimiter::clear('login');

        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'rahasia123',
        ]);

        $this->assertAuthenticated();

        $login = Activity::query()->where('event', 'auth.login')->sole();
        $this->assertSame('auth', $login->log_name);
        $this->assertSame($user->id, (int) $login->causer_id);
        $this->assertSame($user->email, $login->getExtraProperty('identifier'));

        $this->post(route('logout'))->assertRedirect();

        $logout = Activity::query()->where('event', 'auth.logout')->sole();
        $this->assertSame($user->id, (int) $logout->causer_id);

        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'salah-password',
        ]);

        $failed = Activity::query()->where('event', 'auth.failed')->sole();
        $this->assertSame($user->email, $failed->getExtraProperty('identifier'));
        $this->assertArrayNotHasKey('password', $failed->properties->toArray());
    }

    public function test_perubahan_model_user_dicatat_dengan_old_new_tanpa_password(): void
    {
        $user = $this->user('teller', ['name' => 'Nama Lama']);

        $user->update(['name' => 'Nama Baru', 'password' => 'rahasia-baru']);

        $row = Activity::query()
            ->where('log_name', 'users')
            ->where('event', 'updated')
            ->where('subject_id', (string) $user->id)
            ->sole();

        $this->assertSame('Pengguna diperbarui', $row->description);
        $this->assertSame('Nama Lama', $row->getExtraProperty('old.name'));
        $this->assertSame('Nama Baru', $row->getExtraProperty('attributes.name'));
        $this->assertArrayNotHasKey('password', $row->getExtraProperty('attributes'));
        $this->assertArrayNotHasKey('password', $row->getExtraProperty('old'));
    }

    public function test_model_legacy_dengan_primary_key_string_bisa_menjadi_subjek(): void
    {
        $nasabah = Nasabah::query()->where('nasabah_id', '000001')->firstOrFail();
        $nasabah->update(['nama_nasabah' => 'NASABAH UJI DIUBAH']);

        $row = Activity::query()
            ->where('log_name', 'nasabah')
            ->where('event', 'updated')
            ->where('subject_id', '000001')
            ->sole();

        $this->assertSame(Nasabah::class, $row->subject_type);
        $this->assertSame('NASABAH UJI', $row->getExtraProperty('old.nama_nasabah'));
        $this->assertSame('NASABAH UJI DIUBAH', $row->getExtraProperty('attributes.nama_nasabah'));

        $tabung = Tabung::query()->where('no_rekening', '06-100-000001')->firstOrFail();
        $tabung->update(['keterangan' => 'UJI TABUNG']);

        $this->assertDatabaseHas('activity_log', [
            'log_name' => 'tabungan',
            'event' => 'updated',
            'subject_type' => Tabung::class,
            'subject_id' => '06-100-000001',
        ]);
    }
}
