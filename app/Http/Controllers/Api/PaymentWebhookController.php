<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\PaymentWebhookRequest;
use App\Models\WebhookLog;
use App\Services\PaymentWebhookService;
use Illuminate\Http\JsonResponse;
use Throwable;

class PaymentWebhookController extends Controller
{
    /**
     * POST /api/webhook/payment
     *
     * Urutan: throttle -> cek signature (middleware) -> validasi payload
     * (form request) -> update status + dispatch job (service) -> catat log.
     */
    public function __invoke(PaymentWebhookRequest $request, PaymentWebhookService $service): JsonResponse
    {
        try {
            $hasil = $service->proses($request->validated());
        } catch (Throwable $e) {
            WebhookLog::catat($request, 500, 'Error internal: '.class_basename($e));

            throw $e;
        }

        WebhookLog::catat($request, $hasil->statusCode, $hasil->pesan, $hasil->transaksi?->id);

        return response()->json([
            'message' => $hasil->pesan,
            'kode_transaksi' => $hasil->transaksi?->kode_transaksi,
        ], $hasil->statusCode);
    }
}
