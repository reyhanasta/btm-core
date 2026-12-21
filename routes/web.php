<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\GlController;
use App\Http\Controllers\KreditController;
use App\Http\Controllers\KuitansiController;
use App\Http\Controllers\NasabahController;
use App\Http\Controllers\SppController;
use App\Http\Controllers\TabunganController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return auth()->check()
        ? redirect()->route('dashboard')
        : redirect()->route('login');
})->name('home');

Route::middleware(['auth'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // --- Nasabah: baca semua role, tulis admin saja ---
    Route::get('/nasabah', [NasabahController::class, 'index'])->name('nasabah.index');
    Route::middleware('permission:nasabah.manage')->group(function () {
        Route::get('/nasabah/create', [NasabahController::class, 'create'])->name('nasabah.create');
        Route::post('/nasabah', [NasabahController::class, 'store'])->name('nasabah.store');
        Route::get('/nasabah/{nasabah}/edit', [NasabahController::class, 'edit'])->name('nasabah.edit');
        Route::put('/nasabah/{nasabah}', [NasabahController::class, 'update'])->name('nasabah.update');
    });
    Route::get('/nasabah/{nasabah}', [NasabahController::class, 'show'])->name('nasabah.show');

    // --- Tabungan ---
    Route::get('/tabungan', [TabunganController::class, 'index'])->name('tabungan.index');
    Route::middleware('permission:tabungan.transact')->group(function () {
        Route::get('/tabungan/create', [TabunganController::class, 'create'])->name('tabungan.create');
        Route::post('/tabungan', [TabunganController::class, 'store'])->name('tabungan.store');
        Route::post('/tabungan/transfer', [TabunganController::class, 'transfer'])->name('tabungan.transfer');
        Route::post('/tabungan/{noRekening}/setoran', [TabunganController::class, 'setoran'])->name('tabungan.setoran');
        Route::post('/tabungan/{noRekening}/tarikan', [TabunganController::class, 'tarikan'])->name('tabungan.tarikan');
    });
    Route::get('/tabungan/{noRekening}', [TabunganController::class, 'show'])->name('tabungan.show');

    // --- Kredit / pembiayaan ---
    Route::get('/kredit', [KreditController::class, 'index'])->name('kredit.index');
    Route::middleware('permission:kredit.transact')->group(function () {
        Route::get('/kredit/create', [KreditController::class, 'create'])->name('kredit.create');
        Route::post('/kredit', [KreditController::class, 'store'])->name('kredit.store');
        Route::post('/kredit/{noRekening}/angsuran', [KreditController::class, 'angsuran'])->name('kredit.angsuran');
    });
    Route::get('/kredit/{noRekening}', [KreditController::class, 'show'])->name('kredit.show');

    // --- GL (baca) ---
    Route::get('/gl/neraca-percobaan', [GlController::class, 'neracaPercobaan'])->name('gl.neraca-percobaan');
    Route::get('/gl/buku-besar', [GlController::class, 'bukuBesar'])->name('gl.buku-besar');
    Route::get('/gl/jurnal', [GlController::class, 'jurnal'])->name('gl.jurnal');

    // --- SPP (Surat Perintah Pembayaran) ---
    Route::get('/spp', [SppController::class, 'index'])->name('spp.index');
    Route::middleware('permission:spp.manage')->group(function () {
        Route::get('/spp/create', [SppController::class, 'create'])->name('spp.create');
        Route::post('/spp', [SppController::class, 'store'])->name('spp.store');
    });
    Route::get('/spp/{spp}', [SppController::class, 'show'])->name('spp.show');
    Route::get('/spp/{spp}/pdf', [SppController::class, 'pdf'])->name('spp.pdf');

    // --- Kuitansi cetak ---
    Route::get('/kuitansi/{modul}/{id}', [KuitansiController::class, 'show'])->whereIn('modul', ['tab', 'kre'])->name('kuitansi.show');
});

require __DIR__.'/settings.php';
