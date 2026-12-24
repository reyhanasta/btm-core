<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('spps', function (Blueprint $table) {
            $table->string('product', 100)->nullable()->after('usaha');
        });
    }

    public function down(): void
    {
        if (Schema::hasColumn('spps', 'product')) {
            Schema::table('spps', function (Blueprint $table) {
                $table->dropColumn('product');
            });
        }
    }
};
