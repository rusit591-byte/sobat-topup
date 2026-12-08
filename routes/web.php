<?php

use App\Http\Controllers\CatalogController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RiwayatController;
use Illuminate\Support\Facades\Route;

// Publik
Route::get('/', [CatalogController::class, 'index'])->name('home');
Route::get('/game/{game}', [CatalogController::class, 'show'])->name('catalog.show');

// Pembeli (harus login)
Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/dashboard', fn () => redirect()->route('riwayat.index'))->name('dashboard');

    Route::post('/order', [OrderController::class, 'store'])->name('order.store');
    Route::get('/riwayat', [RiwayatController::class, 'index'])->name('riwayat.index');
    Route::get('/riwayat/{transaksi}', [RiwayatController::class, 'show'])->name('riwayat.show');
});

// Profil (bawaan Breeze)
Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
