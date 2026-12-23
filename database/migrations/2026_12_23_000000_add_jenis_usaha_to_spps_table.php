<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('spps', function (Blueprint $table) {
            $table->string('jenis_usaha', 100)->nullable();
        });
    }

    public function down(): void
    {
        if (Schema::hasColumn('spps', 'jenis_usaha')) {
            Schema::table('spps', function (Blueprint $table) {
                $table->dropColumn('jenis_usaha');
            });
        }
    }
};
