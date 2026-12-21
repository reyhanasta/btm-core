<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('spps', 'no_persetujuan')) {
            Schema::table('spps', function (Blueprint $table) {
                $table->dropColumn('no_persetujuan');
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasColumn('spps', 'no_persetujuan')) {
            Schema::table('spps', function (Blueprint $table) {
                $table->string('no_persetujuan', 50)->nullable();
            });
        }
    }
};
