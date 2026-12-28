<?php

namespace Database\Seeders;

use App\Models\BtmSetting;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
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
        $users = [
            ['name' => 'Administrator', 'email' => 'admin@btm.local', 'role' => 'admin'],
            ['name' => 'Teller', 'email' => 'teller@btm.local', 'role' => 'teller'],
            ['name' => 'Akuntansi', 'email' => 'akuntansi@btm.local', 'role' => 'akuntansi'],
        ];

        foreach ($users as $u) {
            $roleName = $u['role'];

            $user = User::query()->firstOrNew(['email' => $u['email']]);
            $user->fill(Arr::except($u, ['role']) + ['password' => Hash::make('password')]);
            $user->email_verified_at ??= Carbon::now();
            $user->save();

            Role::findOrCreate($roleName, 'web');
            $user->syncRoles([$roleName]);
        }
    }
}
