<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('spps', 'jenis_usaha')) {
            Schema::table('spps', function (Blueprint $table) {
                $table->renameColumn('jenis_usaha', 'usaha');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('spps', 'usaha')) {
            Schema::table('spps', function (Blueprint $table) {
                $table->renameColumn('usaha', 'jenis_usaha');
            });
        }
    }
};
