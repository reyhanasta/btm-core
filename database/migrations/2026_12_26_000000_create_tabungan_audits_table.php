<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tabungan_audits', function (Blueprint $table) {
            $table->id();
            $table->string('request_id', 64)->nullable()->unique();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->integer('legacy_user_id')->nullable();
            $table->string('action', 30);
            $table->string('no_rekening', 20)->nullable();
            $table->string('no_rekening_tujuan', 20)->nullable();
            $table->decimal('nominal', 18, 2)->nullable();
            $table->decimal('adm', 18, 2)->nullable();
            $table->string('kuitansi', 20)->nullable();
            $table->unsignedBigInteger('tabtrans_id')->nullable();
            $table->unsignedBigInteger('tabtrans_id_masuk')->nullable();
            $table->string('status', 16)->default('pending');
            $table->text('error')->nullable();
            $table->json('payload')->nullable();
            $table->timestamps();

            $table->index(['action', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tabungan_audits');
    }
};
