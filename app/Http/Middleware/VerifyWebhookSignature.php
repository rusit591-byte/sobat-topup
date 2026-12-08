<?php

namespace App\Http\Middleware;

use App\Models\WebhookLog;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

/**
 * Memastikan webhook benar-benar dikirim oleh payment gateway.
 *
 * Gateway menghitung HMAC-SHA256 dari BODY MENTAH memakai secret bersama,
 * lalu mengirim hasilnya di header X-Signature. Kita hitung ulang dengan
 * secret yang sama; kalau berbeda, berarti body diubah atau pengirimnya palsu.
 */
class VerifyWebhookSignature
{
    public function handle(Request $request, Closure $next): Response
    {
        $secret = (string) config('services.payment_gateway.webhook_secret');

        if ($secret === '') {
            // Fail closed: lebih baik menolak semua daripada menerima webhook tanpa verifikasi.
            Log::error('PAYMENT_WEBHOOK_SECRET belum diisi di .env, webhook ditolak.');

            return response()->json(['message' => 'Webhook belum dikonfigurasi.'], 500);
        }

        $signature = (string) $request->header('X-Signature', '');
        $expected = hash_hmac('sha256', $request->getContent(), $secret);

        // hash_equals() membandingkan dalam waktu konstan -> aman dari timing attack.
        if (! hash_equals($expected, $signature)) {
            WebhookLog::catat($request, 401, 'Signature tidak valid.');

            return response()->json(['message' => 'Signature tidak valid.'], 401);
        }

        return $next($request);
    }
}
