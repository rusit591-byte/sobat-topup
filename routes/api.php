<?php

use App\Http\Controllers\Api\MidtransWebhookController;
use App\Http\Controllers\Api\PaymentWebhookController;
use App\Http\Controllers\Api\V1;
use Illuminate\Support\Facades\Route;

/*
| API untuk aplikasi mobile (lihat API.md). Semua jawaban berupa JSON.
| Batas percobaan (throttle) memakai nama sendiri-sendiri supaya tidak saling menghabiskan jatah.
*/
Route::prefix('v1')->name('api.')->group(function () {
    // Boleh tamu maupun pengguna yang login (token dibaca kalau ada)
    Route::middleware(['token.opsional', 'throttle:60,1,katalog-api'])->group(function () {
        Route::get('/games', [V1\KatalogController::class, 'index'])->name('games.index');
        Route::get('/games/{slug}', [V1\KatalogController::class, 'show'])->name('games.show');
        Route::get('/metode-bayar', [V1\KatalogController::class, 'metodeBayar'])->name('metode-bayar');
    });

    Route::middleware('token.opsional')->group(function () {
        Route::post('/pesanan', [V1\PesananController::class, 'store'])
            ->middleware('throttle:10,1,order-api')->name('pesanan.store');
        // Aplikasi memeriksa status berulang kali selama menunggu pembayaran.
        Route::get('/pesanan/{kode}', [V1\PesananController::class, 'show'])
            ->middleware('throttle:60,1,cek-pesanan-api')->name('pesanan.show');
        Route::post('/pesanan/{kode}/bayar', [V1\PesananController::class, 'bayar'])
            ->middleware('throttle:10,1,bayar-api')->name('pesanan.bayar');
        // Nama throttle sama dengan website: jatah tebak email dihitung bersama.
        Route::post('/pesanan/{kode}/buka-kode', [V1\PesananController::class, 'bukaKode'])
            ->middleware('throttle:5,1,buka-kode')->name('pesanan.buka-kode');
    });

    Route::middleware('throttle:5,1,auth-api')->group(function () {
        Route::post('/auth/daftar', [V1\AuthController::class, 'daftar'])->name('auth.daftar');
        Route::post('/auth/masuk', [V1\AuthController::class, 'masuk'])->name('auth.masuk');
    });

    Route::middleware(['auth:sanctum', 'throttle:60,1,akun-api'])->group(function () {
        Route::post('/auth/keluar', [V1\AuthController::class, 'keluar'])->name('auth.keluar');
        Route::get('/akun', [V1\AuthController::class, 'akun'])->name('akun');
        Route::get('/riwayat', [V1\RiwayatController::class, 'index'])->name('riwayat.index');
        Route::get('/riwayat/{kode}', [V1\RiwayatController::class, 'show'])->name('riwayat.show');
    });
});

// Webhook dari payment gateway. Ada di api.php -> tanpa session & CSRF,
// karena pengirimnya server gateway, bukan browser. Keamanan dijaga signature HMAC.
Route::post('/webhook/payment', PaymentWebhookController::class)
    ->middleware(['throttle:60,1,webhook', 'webhook.signature'])
    ->name('webhook.payment');

// Notifikasi dari Midtrans. Signature-nya ada di dalam body (signature_key),
// jadi dicek di MidtransService, bukan oleh middleware webhook.signature.
Route::post('/webhook/midtrans', MidtransWebhookController::class)
    ->middleware('throttle:120,1,midtrans')
    ->name('webhook.midtrans');
