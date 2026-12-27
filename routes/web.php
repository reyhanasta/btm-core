<?php

use App\Http\Controllers\AccountingPeriodController;
use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\CoaController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\GlController;
use App\Http\Controllers\KreditController;
use App\Http\Controllers\KuitansiController;
use App\Http\Controllers\ManualJournalController;
use App\Http\Controllers\NasabahController;
use App\Http\Controllers\ProductDefinitionController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\SppController;
use App\Http\Controllers\TabunganController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\VerificationController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return auth()->check()
        ? redirect()->route('dashboard')
        : redirect()->route('login');
})->name('home');

Route::middleware(['auth'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // --- Manajemen pengguna & RBAC ---
    Route::middleware('permission:users.manage')->group(function () {
        Route::get('/users', [UserController::class, 'index'])->name('users.index');
        Route::get('/users/create', [UserController::class, 'create'])->name('users.create');
        Route::post('/users', [UserController::class, 'store'])->name('users.store');
        Route::get('/users/{user}/edit', [UserController::class, 'edit'])->name('users.edit');
        Route::put('/users/{user}', [UserController::class, 'update'])->name('users.update');
        Route::patch('/users/{user}/status', [UserController::class, 'toggleActive'])->name('users.status');
        Route::delete('/users/{user}', [UserController::class, 'destroy'])->name('users.destroy');
    });

    Route::middleware('permission:roles.manage')->group(function () {
        Route::get('/roles', [RoleController::class, 'index'])->name('roles.index');
        Route::get('/roles/create', [RoleController::class, 'create'])->name('roles.create');
        Route::post('/roles', [RoleController::class, 'store'])->name('roles.store');
        Route::get('/roles/{role}/edit', [RoleController::class, 'edit'])->name('roles.edit');
        Route::put('/roles/{role}', [RoleController::class, 'update'])->name('roles.update');
        Route::delete('/roles/{role}', [RoleController::class, 'destroy'])->name('roles.destroy');
    });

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
    Route::get('/tabungan/transactions', [TabunganController::class, 'transactions'])->name('tabungan.transactions');
    Route::middleware('permission:tabungan.transact')->group(function () {
        Route::get('/tabungan/{noRekening}/accounts', [TabunganController::class, 'accounts'])->name('tabungan.accounts');
        Route::get('/tabungan/create', [TabunganController::class, 'create'])->name('tabungan.create');
        Route::post('/tabungan', [TabunganController::class, 'store'])->name('tabungan.store');
        Route::post('/tabungan/transfer', [TabunganController::class, 'transfer'])->name('tabungan.transfer');
        Route::post('/tabungan/{noRekening}/setoran', [TabunganController::class, 'deposit'])->name('tabungan.setoran');
        Route::post('/tabungan/{noRekening}/tarikan', [TabunganController::class, 'withdrawal'])->name('tabungan.tarikan');
    });
    Route::get('/tabungan/{noRekening}/koran', [TabunganController::class, 'koran'])->name('tabungan.koran');
    Route::get('/tabungan/{noRekening}', [TabunganController::class, 'show'])->name('tabungan.show');

    // --- Kredit / pembiayaan ---
    Route::get('/kredit', [KreditController::class, 'index'])->name('kredit.index');
    Route::middleware('permission:kredit.transact')->group(function () {
        Route::get('/kredit/create', [KreditController::class, 'create'])->name('kredit.create');
        Route::get('/kredit/nasabah', [KreditController::class, 'customers'])->name('kredit.customers');
        Route::post('/kredit', [KreditController::class, 'store'])->name('kredit.store');
        Route::post('/kredit/{noRekening}/realisasi', [KreditController::class, 'realisasi'])->name('kredit.realisasi');
        Route::post('/kredit/{noRekening}/angsuran', [KreditController::class, 'installment'])->name('kredit.angsuran');
    });
    Route::get('/kredit/{noRekening}', [KreditController::class, 'show'])->name('kredit.show');

    // --- GL (baca) ---
    Route::get('/gl/neraca-percobaan', [GlController::class, 'trialBalance'])->name('gl.neraca-percobaan');
    Route::get('/gl/buku-besar', [GlController::class, 'generalLedger'])->name('gl.buku-besar');
    Route::get('/gl/neraca', [GlController::class, 'balanceSheet'])->name('gl.neraca');
    Route::get('/gl/laba-rugi', [GlController::class, 'incomeStatement'])->name('gl.laba-rugi');
    Route::get('/gl/jurnal', [GlController::class, 'journal'])->name('gl.jurnal');

    // --- Manajemen akuntansi: COA, jurnal manual, tutup buku ---
    Route::middleware('permission:accounting.manage')->group(function () {
        Route::get('/gl/perkiraan', [CoaController::class, 'index'])->name('coa.index');
        Route::get('/gl/perkiraan/create', [CoaController::class, 'create'])->name('coa.create');
        Route::post('/gl/perkiraan', [CoaController::class, 'store'])->name('coa.store');
        Route::get('/gl/perkiraan/{kodePerk}/edit', [CoaController::class, 'edit'])->where('kodePerk', '[A-Za-z0-9]+')->name('coa.edit');
        Route::put('/gl/perkiraan/{kodePerk}', [CoaController::class, 'update'])->where('kodePerk', '[A-Za-z0-9]+')->name('coa.update');
        Route::delete('/gl/perkiraan/{kodePerk}', [CoaController::class, 'destroy'])->where('kodePerk', '[A-Za-z0-9]+')->name('coa.destroy');

        Route::get('/gl/jurnal/create', [ManualJournalController::class, 'create'])->name('gl.jurnal.create');
        Route::post('/gl/jurnal', [ManualJournalController::class, 'store'])->name('gl.jurnal.store');

        Route::get('/gl/tutup-buku', [AccountingPeriodController::class, 'edit'])->name('accounting.period.edit');
        Route::post('/gl/tutup-buku', [AccountingPeriodController::class, 'close'])->name('accounting.period.close');
        Route::post('/gl/tutup-buku/kunci', [AccountingPeriodController::class, 'lock'])->name('accounting.period.lock');
    });

    // --- SPP (Surat Perintah Pembayaran) ---
    Route::get('/spp', [SppController::class, 'index'])->name('spp.index');
    Route::middleware('permission:spp.manage')->group(function () {
        Route::get('/spp/create', [SppController::class, 'create'])->name('spp.create');
        Route::post('/spp', [SppController::class, 'store'])->name('spp.store');
    });
    Route::get('/spp/{spp}', [SppController::class, 'show'])->name('spp.show');
    Route::get('/spp/{spp}/pdf', [SppController::class, 'pdf'])->name('spp.pdf');
    Route::get('/spp/{spp}/akad/pdf', [SppController::class, 'akad'])->name('spp.akad');
    Route::get('/spp/{spp}/berkas/pdf', [SppController::class, 'berkas'])->name('spp.berkas');

    // --- Kuitansi cetak ---
    Route::get('/kuitansi/{modul}/{id}', [KuitansiController::class, 'show'])->whereIn('modul', ['tab', 'kre'])->name('kuitansi.show');

    // --- Log aktivitas pengguna (audit) ---
    Route::middleware('permission:activity_logs.view')->group(function () {
        Route::get('/activity-logs', [ActivityLogController::class, 'index'])->name('activity-logs.index');
    });

    // --- Definisi produk & integrasi COA ---
    Route::middleware('permission:settings.manage')->group(function () {
        Route::get('/master/produk', [ProductDefinitionController::class, 'index'])->name('master.products');
        Route::get('/master/produk/{type}/create', [ProductDefinitionController::class, 'create'])
            ->where('type', 'tab-produk|tab-integrasi|kre-produk|kre-integrasi')
            ->name('master.products.create');
        Route::post('/master/produk/{type}', [ProductDefinitionController::class, 'store'])
            ->where('type', 'tab-produk|tab-integrasi|kre-produk|kre-integrasi')
            ->name('master.products.store');
        Route::get('/master/produk/{type}/{key}/edit', [ProductDefinitionController::class, 'edit'])
            ->where('type', 'tab-produk|tab-integrasi|kre-produk|kre-integrasi')
            ->name('master.products.edit');
        Route::put('/master/produk/{type}/{key}', [ProductDefinitionController::class, 'update'])
            ->where('type', 'tab-produk|tab-integrasi|kre-produk|kre-integrasi')
            ->name('master.products.update');
    });

    // --- Verifikasi data master (maker-checker) ---
    Route::middleware('permission:verification.manage')->group(function () {
        Route::get('/verifikasi', [VerificationController::class, 'index'])->name('verification.index');
        Route::post('/verifikasi/nasabah/{nasabah}', [VerificationController::class, 'verifyNasabah'])->name('verification.nasabah');
        Route::post('/verifikasi/tabungan/{noRekening}', [VerificationController::class, 'verifyTabungan'])->name('verification.tabungan');
        Route::post('/verifikasi/kredit/{noRekening}', [VerificationController::class, 'verifyKredit'])->name('verification.kredit');
    });
});

require __DIR__.'/settings.php';
