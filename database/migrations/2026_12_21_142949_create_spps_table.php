<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('spps', function (Blueprint $table) {
            $table->id();
            $table->string('nama_pihak_1', 100);
            $table->string('nama_pihak_2', 100);
            $table->string('nama_pihak_3', 100);
            $table->string('nama_pihak_4', 100);
            $table->string('no_akad', 50);
            $table->string('payment_type', 100);
            $table->date('tanggal_pencairan');
            $table->decimal('plafon', 18, 2);
            $table->decimal('biaya_profisi', 18, 2);
            $table->decimal('biaya_adm', 18, 2);
            $table->decimal('biaya_materai', 18, 2);
            $table->decimal('fee_materai', 18, 2);
            $table->decimal('pendapatan_murabaah', 18, 2);
            $table->decimal('pembiayaan_murabaah', 18, 2);
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('spps');
    }
};
