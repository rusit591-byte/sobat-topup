<?php

use App\Http\Controllers\Api\PaymentWebhookController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

// Webhook dari payment gateway. Ada di api.php -> tanpa session & CSRF,
// karena pengirimnya server gateway, bukan browser. Keamanan dijaga signature HMAC.
Route::post('/webhook/payment', PaymentWebhookController::class)
    ->middleware(['throttle:60,1', 'webhook.signature'])
    ->name('webhook.payment');
