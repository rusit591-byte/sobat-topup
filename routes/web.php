<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\Auth\SocialLoginController;
use App\Http\Controllers\CatalogController;
use App\Http\Controllers\CatatanController;
use App\Http\Controllers\CekPesananController;
use App\Http\Controllers\KembaliDariPembayaranController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\PembayaranController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RiwayatController;
use Illuminate\Support\Facades\Route;

// Publik
Route::get('/', [CatalogController::class, 'index'])->name('home');
Route::get('/game/{game}', [CatalogController::class, 'show'])->name('catalog.show');

// Halaman informasi (teks statis)
Route::view('/bantuan', 'halaman.bantuan')->name('bantuan');
Route::view('/syarat-ketentuan', 'halaman.syarat')->name('syarat');
Route::view('/kebijakan-privasi', 'halaman.privasi')->name('privasi');
Route::view('/aplikasi', 'halaman.aplikasi')->name('aplikasi');

// Beli tanpa login & cek status pesanan dengan kode.
// throttle:maks,menit,nama -> batasi jumlah percobaan per menit (anti spam & anti tebak kode).
// "nama" WAJIB unik: tanpa nama, semua throttle memakai SATU penghitung per IP, jadi
// halaman pesanan yang memuat ulang otomatis bisa menghabiskan jatah tombol "Beli sekarang".
Route::post('/order', [OrderController::class, 'store'])->middleware('throttle:10,1,order')->name('order.store');
Route::middleware('throttle:30,1,cek-pesanan')->group(function () {
    Route::get('/cek-pesanan', [CekPesananController::class, 'index'])->name('pesanan.cari');
    Route::get('/pesanan/{transaksi}', [CekPesananController::class, 'show'])->name('pesanan.show');
});
// Tujuan pengalihan dari Midtrans (Finish / Unfinish / Error Redirect URL di dashboard).
Route::get('/pembayaran/kembali', KembaliDariPembayaranController::class)
    ->middleware('throttle:30,1,cek-pesanan')
    ->name('pembayaran.kembali');
// Buka halaman pembayaran Midtrans untuk pesanan ini.
Route::post('/pesanan/{transaksi}/bayar', PembayaranController::class)
    ->middleware('throttle:10,1,bayar')
    ->name('pesanan.bayar');
// Dibatasi lebih ketat: mencegah orang menebak-nebak email pembeli.
Route::post('/pesanan/{transaksi}/buka-kode', [CekPesananController::class, 'bukaKode'])
    ->middleware('throttle:5,1,buka-kode')
    ->name('pesanan.buka-kode');

// Masuk / daftar dengan Google atau Facebook
Route::middleware(['guest', 'throttle:20,1,login-sosial'])->group(function () {
    Route::get('/auth/{penyedia}/redirect', [SocialLoginController::class, 'redirect'])
        ->whereIn('penyedia', array_keys(SocialLoginController::PENYEDIA))
        ->name('sosial.redirect');
    Route::get('/auth/{penyedia}/callback', [SocialLoginController::class, 'callback'])
        ->whereIn('penyedia', array_keys(SocialLoginController::PENYEDIA))
        ->name('sosial.callback');
});

// Pembeli (harus login)
Route::middleware(['auth', 'verified'])->group(function () {
    // Setelah login: admin ke panel admin, pembeli ke riwayat.
    Route::get('/dashboard', fn () => auth()->user()->isAdmin()
        ? redirect()->route('admin.dashboard')
        : redirect()->route('riwayat.index'))->name('dashboard');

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
