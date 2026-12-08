<?php

namespace App\Http\Controllers\Admin;

use App\Enums\StatusPembayaran;
use App\Enums\StatusPesanan;
use App\Http\Controllers\Controller;
use App\Models\Transaksi;
use App\Models\WebhookLog;
use App\Services\LaporanService;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(LaporanService $laporan): View
    {
        return view('admin.dashboard', [
            'bulanIni' => $laporan->ringkasan(
                Transaksi::query()->where('paid_at', '>=', now()->startOfMonth())
            ),
            'hariIni' => $laporan->ringkasan(
                Transaksi::query()->where('paid_at', '>=', today())
            ),
            'transaksiHariIni' => Transaksi::query()->where('created_at', '>=', today())->count(),
            'perluTindakan' => Transaksi::query()
                ->where('status_pembayaran', StatusPembayaran::Paid)
                ->where('status_pesanan', StatusPesanan::Failed)
                ->count(),
            'webhookBermasalah' => WebhookLog::query()
                ->where('status_code', '>=', 400)
                ->where('created_at', '>=', now()->subDays(7))
                ->count(),
            'omzetHarian' => $laporan->omzetHarian(7),
            'gameTerlaris' => $laporan->gameTerlaris(5),
            'perStatus' => $laporan->jumlahPerStatusPesanan(),
            'transaksiTerbaru' => Transaksi::with(['user', 'produk.game'])->latest()->limit(5)->get(),
        ]);
    }
}
