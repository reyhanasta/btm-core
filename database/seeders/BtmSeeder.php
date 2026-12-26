<?php

namespace Database\Seeders;

use App\Models\BtmSetting;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class BtmSeeder extends Seeder
{
    public function run(): void
    {
        // --- Settings aplikasi (DB btm_core) ---
        $sys = fn (string $key, ?string $default = null) => rescue(
            fn () => DB::connection('sys')->table('sys_mysysid')->where('keyname', $key)->value('keyvalue1'),
            $default,
            false,
        ) ?: $default;

        $settings = [
            'kas_perk_tunai' => '1010101',
            'kode_kantor' => '06',
            'produk_tabungan_default' => '100',
            'kredit_kode_integrasi' => '001',
            'nama_lembaga' => $sys('SYS_NAMA_LEMBAGA', 'Koperasi Syariah'),
            'alamat_lembaga' => $sys('SYS_ALAMAT_LEMBAGA', ''),
            'kota_lembaga' => $sys('KOTA_LEMBAGA', 'Rengat'),
        ];

        foreach ($settings as $name => $value) {
            BtmSetting::query()->updateOrCreate(['name' => $name], ['value' => $value]);
        }

        if (app()->isProduction()) {
            return;
        }

        // --- User dev (password: "password") ---
        // legacy_user_id = USERID di sistem lama: ADMIN=1, DEWI(teller)=20025, RITA(akuntansi)=-3070
        $users = [
            ['name' => 'Administrator', 'email' => 'admin@btm.local', 'role' => 'admin', 'legacy_user_id' => 1],
            ['name' => 'Teller', 'email' => 'teller@btm.local', 'role' => 'teller', 'legacy_user_id' => 20025],
            ['name' => 'Akuntansi', 'email' => 'akuntansi@btm.local', 'role' => 'akuntansi', 'legacy_user_id' => -3070],
        ];

        foreach ($users as $u) {
            $roleName = $u['role'];

            $user = User::query()->firstOrNew(['email' => $u['email']]);
            $user->fill(Arr::except($u, ['role']) + ['password' => Hash::make('password')]);
            $user->email_verified_at ??= now();
            $user->save();

            Role::findOrCreate($roleName, 'web');
            $user->syncRoles([$roleName]);
        }
    }
}
