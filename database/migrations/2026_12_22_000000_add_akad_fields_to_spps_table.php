<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('spps', function (Blueprint $table) {
            $table->string('alamat_pihak_1', 255)->nullable();
            $table->string('ktp_pihak_1', 30)->nullable();
            $table->string('jaminan', 255)->nullable();
        });
    }

    public function down(): void
    {
        if (Schema::hasColumn('spps', 'alamat_pihak_1')) {
            Schema::table('spps', function (Blueprint $table) {
                $table->dropColumn(['alamat_pihak_1', 'ktp_pihak_1', 'jaminan']);
            });
        }
    }
};
