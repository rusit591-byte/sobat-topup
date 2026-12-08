<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\CatalogController;
use App\Http\Controllers\CatatanController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RiwayatController;
use Illuminate\Support\Facades\Route;

// Publik
Route::get('/', [CatalogController::class, 'index'])->name('home');
Route::get('/game/{game}', [CatalogController::class, 'show'])->name('catalog.show');

// Pembeli (harus login)
Route::middleware(['auth', 'verified'])->group(function () {
    // Setelah login: admin ke panel admin, pembeli ke riwayat.
    Route::get('/dashboard', fn () => auth()->user()->isAdmin()
        ? redirect()->route('admin.dashboard')
        : redirect()->route('riwayat.index'))->name('dashboard');

    Route::post('/order', [OrderController::class, 'store'])->name('order.store');
    Route::get('/riwayat', [RiwayatController::class, 'index'])->name('riwayat.index');
    Route::get('/riwayat/{transaksi}', [RiwayatController::class, 'show'])->name('riwayat.show');

    // Catatan/komplain: dipakai pembeli & admin (izin dicek TransaksiPolicy::addCatatan)
    Route::post('/transaksi/{transaksi}/catatan', [CatatanController::class, 'store'])->name('catatan.store');
});

// Panel admin
Route::middleware(['auth', 'verified', 'role:admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/', Admin\DashboardController::class)->name('dashboard');

        Route::resource('games', Admin\GameController::class)->except('show');
        Route::resource('produks', Admin\ProdukController::class)->except('show');

        // export-pdf HARUS di atas {transaksi}, kalau tidak "export-pdf" dianggap kode transaksi.
        Route::get('/transaksi', [Admin\TransaksiController::class, 'index'])->name('transaksi.index');
        Route::get('/transaksi/export-pdf', [Admin\TransaksiController::class, 'exportPdf'])->name('transaksi.export-pdf');
        Route::get('/transaksi/{transaksi}', [Admin\TransaksiController::class, 'show'])->name('transaksi.show');
        Route::patch('/transaksi/{transaksi}/status', [Admin\TransaksiController::class, 'updateStatus'])->name('transaksi.update-status');
        Route::post('/transaksi/{transaksi}/proses-ulang', [Admin\TransaksiController::class, 'prosesUlang'])->name('transaksi.proses-ulang');

        Route::get('/webhook-logs', [Admin\WebhookLogController::class, 'index'])->name('webhook-logs.index');
        Route::get('/webhook-logs/{webhookLog}', [Admin\WebhookLogController::class, 'show'])->name('webhook-logs.show');
    });

// Profil (bawaan Breeze)
Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
