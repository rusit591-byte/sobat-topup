<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\WebhookLog;
use App\Services\MidtransService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Throwable;

class MidtransWebhookController extends Controller
{
    /**
     * POST /api/webhook/midtrans
     *
     * Alamat ini diisi di dashboard Midtrans: Settings > Payment > Notification URL.
     * Midtrans mengulang pengiriman jika balasan kita bukan 2xx, dan service
     * sudah kebal terhadap notifikasi ganda (idempoten).
     */
    public function __invoke(Request $request, MidtransService $midtrans): JsonResponse
    {
        $data = $request->json()->all();
        $eventId = isset($data['transaction_id'], $data['transaction_status'])
            ? $data['transaction_id'].':'.$data['transaction_status']
            : null;

        try {
            $hasil = $midtrans->terimaNotifikasi($data);
        } catch (Throwable $e) {
            WebhookLog::catat($request, 500, 'Error internal: '.class_basename($e), null, WebhookLog::SOURCE_MIDTRANS, $eventId);

            throw $e;
        }

        WebhookLog::catat($request, $hasil->statusCode, $hasil->pesan, $hasil->transaksi?->id, WebhookLog::SOURCE_MIDTRANS, $eventId);

        return response()->json(['message' => $hasil->pesan], $hasil->statusCode);
    }
}
