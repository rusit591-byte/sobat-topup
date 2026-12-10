<?php

namespace App\Http\Controllers;

use App\Enums\StatusPembayaran;
use App\Exceptions\MidtransException;
use App\Models\Transaksi;
use App\Services\MidtransService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Tombol "Bayar sekarang": membuka halaman pembayaran Midtrans.
 * Siapa pun yang tahu kode pesanan boleh membayarnya (membayarkan pesanan
 * orang lain tidak merugikan siapa-siapa), dan halaman yang sama selalu dipakai ulang.
 */
class PembayaranController extends Controller
{
    public function __invoke(Request $request, Transaksi $transaksi, MidtransService $midtrans): RedirectResponse
    {
        // Pemilik yang login kembali ke Riwayat (pesan error ikut terbawa), tamu ke halaman publik.
        $kembali = redirect()->route($request->user()?->can('view', $transaksi) ? 'riwayat.show' : 'pesanan.show', $transaksi);

        if ($transaksi->status_pembayaran !== StatusPembayaran::Pending) {
            return $kembali->with('status', 'Pesanan ini sudah tidak menunggu pembayaran.');
        }

        if (! $midtrans->aktif()) {
            return $kembali->withErrors(['bayar' => 'Pembayaran online belum diaktifkan di toko ini.']);
        }

        try {
            return redirect()->away($midtrans->urlPembayaran($transaksi));
        } catch (MidtransException $e) {
            return $kembali->withErrors(['bayar' => $e->getMessage()]);
        }
    }
}
