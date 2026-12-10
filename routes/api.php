<?php

use App\Http\Controllers\Api\MidtransWebhookController;
use App\Http\Controllers\Api\PaymentWebhookController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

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
