<?php

namespace App\Http\Controllers;

use App\Exceptions\MidtransException;
use App\Http\Requests\StoreOrderRequest;
use App\Mail\PesananDibuat;
use App\Services\MidtransService;
use App\Services\OrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Mail;

class OrderController extends Controller
{
    public function store(StoreOrderRequest $request, OrderService $orders, MidtransService $midtrans): RedirectResponse
    {
        $data = $request->validated();

        $transaksi = $orders->create($request->user(), (int) $data['produk_id'], $data);

        if ($transaksi->email_kontak) {
            Mail::to($transaksi->email_kontak)->queue(new PesananDibuat($transaksi));
        }

        // Pembeli yang login -> halaman Riwayat (bisa kirim catatan).
        // Tamu -> halaman status publik yang dibuka dengan kode pesanan.
        $tujuan = $request->user() ? 'riwayat.show' : 'pesanan.show';
        $halamanPesanan = redirect()->route($tujuan, $transaksi);

        // Midtrans aktif -> langsung ke halaman bayar (QRIS / VA / e-wallet).
        if ($midtrans->aktif()) {
            try {
                return redirect()->away($midtrans->urlPembayaran($transaksi));
            } catch (MidtransException $e) {
                // Pesanan tetap tersimpan; pembeli bisa menekan "Bayar sekarang" lagi nanti.
                return $halamanPesanan->withErrors(['bayar' => $e->getMessage()]);
            }
        }

        return $halamanPesanan->with('status', 'Pesanan berhasil dibuat. Silakan selesaikan pembayaran.');
    }
}
