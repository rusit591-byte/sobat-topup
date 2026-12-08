<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreOrderRequest;
use App\Services\OrderService;
use Illuminate\Http\RedirectResponse;

class OrderController extends Controller
{
    public function store(StoreOrderRequest $request, OrderService $orders): RedirectResponse
    {
        $data = $request->validated();

        $transaksi = $orders->create($request->user(), (int) $data['produk_id'], $data);

        return redirect()
            ->route('riwayat.show', $transaksi)
            ->with('status', 'Pesanan berhasil dibuat. Silakan selesaikan pembayaran.');
    }
}
