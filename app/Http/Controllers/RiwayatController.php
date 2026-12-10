<?php

namespace App\Http\Controllers;

use App\Enums\StatusPembayaran;
use App\Models\Transaksi;
use App\Services\MidtransService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class RiwayatController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Transaksi::class);

        $transaksis = $request->user()
            ->transaksis()
            ->with('produk.game')
            ->filter($request->only(['search', 'status_pembayaran']))
            ->latest()
            ->paginate(10)
            ->withQueryString();

        $daftarStatus = StatusPembayaran::cases();

        return view('riwayat.index', compact('transaksis', 'daftarStatus'));
    }

    public function show(Transaksi $transaksi, MidtransService $midtrans): View
    {
        // Laravel 11: base Controller tidak punya $this->authorize(), pakai Gate.
        Gate::authorize('view', $transaksi);

        // Masih menunggu bayar? Tanyakan status terbaru ke Midtrans (cadangan notifikasi).
        if ($midtrans->sinkronkan($transaksi)) {
            $transaksi->refresh();
        }

        $transaksi->load('produk.game', 'catatanTransaksis.user');

        return view('riwayat.show', compact('transaksi'));
    }
}
