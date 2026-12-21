<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role', 20)->default('teller')->after('password');
            // USERID user di sistem legacy — dipakai untuk kolom USERID pada tabel mutasi/jurnal
            $table->integer('legacy_user_id')->nullable()->unique()->after('role');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['legacy_user_id']);
            $table->dropColumn(['role', 'legacy_user_id']);
        });
    }
};
