<?php

use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Kontrak: hapus kolom users.role setelah backfill ke Spatie.
 * Rollback mengembalikan kolom dan menyalin peran Spatie pertama tiap pengguna.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('users', 'role')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('role');
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasColumn('users', 'role')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('role', 20)->default('teller')->after('password');
            });
        }

        if (! Schema::hasTable('model_has_roles') || ! Schema::hasTable('roles')) {
            return;
        }

        DB::table('users')
            ->select('id')
            ->chunkById(500, function ($users): void {
                foreach ($users as $user) {
                    $roleName = DB::table('model_has_roles')
                        ->join('roles', 'roles.id', '=', 'model_has_roles.role_id')
                        ->where('model_has_roles.model_id', $user->id)
                        ->where('model_has_roles.model_type', User::class)
                        ->orderBy('roles.id')
                        ->value('roles.name');

                    DB::table('users')->where('id', $user->id)->update([
                        'role' => $roleName ?? 'teller',
                    ]);
                }
            });
    }
};
