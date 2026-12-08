<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\WebhookLog;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WebhookLogController extends Controller
{
    public function index(Request $request): View
    {
        $logs = WebhookLog::query()
            ->with('transaksi:id,kode_transaksi')
            ->when($request->integer('status_code'), fn ($q, $kode) => $q->where('status_code', $kode))
            ->when($request->string('search')->trim()->value(), function ($q, $search) {
                $q->where(fn ($q) => $q
                    ->where('event_id', 'like', "%{$search}%")
                    ->orWhereHas('transaksi', fn ($t) => $t->where('kode_transaksi', 'like', "%{$search}%")));
            })
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('admin.webhook-logs.index', [
            'logs' => $logs,
            'daftarKode' => [200, 401, 404, 409, 422, 500],
        ]);
    }

    public function show(WebhookLog $webhookLog): View
    {
        $webhookLog->load('transaksi');

        return view('admin.webhook-logs.show', [
            'log' => $webhookLog,
            'payloadRapi' => json_encode(
                $webhookLog->payload_json,
                JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
            ),
        ]);
    }
}
