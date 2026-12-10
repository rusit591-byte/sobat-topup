<?php

namespace App\Http\Controllers;

use App\Models\Transaksi;
use App\Services\MidtransService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Cek status pesanan dengan kode pesanan, tanpa perlu login.
 * Kode pesanan berisi 6 karakter acak, jadi praktis tidak bisa ditebak,
 * dan route-nya dibatasi (throttle) untuk mencegah tebak-tebakan massal.
 */
class CekPesananController extends Controller
{
    public function index(Request $request): View|RedirectResponse
    {
        if (! $request->filled('kode')) {
            return view('pesanan.cari');
        }

        $kode = Str::upper(preg_replace('/\s+/', '', (string) $request->input('kode')));

        if (! Transaksi::where('kode_transaksi', $kode)->exists()) {
            return redirect()
                ->route('pesanan.cari')
                ->withInput()
                ->withErrors(['kode' => 'Kode pesanan tidak ditemukan. Periksa lagi kode di email konfirmasimu.']);
        }

        return redirect()->route('pesanan.show', $kode);
    }

    public function show(Request $request, Transaksi $transaksi, MidtransService $midtrans): View|RedirectResponse
    {
        // Pemilik yang sedang login dibawa ke halaman Riwayat yang lebih lengkap.
        if ($request->user()?->can('view', $transaksi)) {
            return redirect()->route('riwayat.show', $transaksi);
        }

        // Masih menunggu bayar? Tanyakan status terbaru ke Midtrans (cadangan notifikasi).
        if ($midtrans->sinkronkan($transaksi)) {
            $transaksi->refresh();
        }

        $transaksi->load('produk.game');

        return view('pesanan.show', [
            'transaksi' => $transaksi,
            'kodeTerbuka' => in_array($transaksi->kode_transaksi, $request->session()->get('voucher_terbuka', []), true),
        ]);
    }

    /**
     * Kode voucher = barang berharga. Di halaman publik kode disamarkan, dan
     * baru dibuka setelah pembeli mengetik email yang dipakai saat membeli.
     * Jadi orang yang hanya tahu kode pesanan (mis. dari screenshot) tidak bisa mencurinya.
     */
    public function bukaKode(Request $request, Transaksi $transaksi): RedirectResponse
    {
        $request->validate(
            ['email_konfirmasi' => ['required', 'email:rfc', 'max:255']],
            ['email_konfirmasi.required' => 'Masukkan email yang kamu pakai saat membeli.'],
            ['email_konfirmasi' => 'email'],
        );

        if (! $transaksi->emailCocok($request->input('email_konfirmasi'))) {
            return redirect()
                ->route('pesanan.show', $transaksi)
                ->withErrors(['email_konfirmasi' => 'Email tidak cocok dengan email pembeli pesanan ini.']);
        }

        $request->session()->push('voucher_terbuka', $transaksi->kode_transaksi);

        return redirect()->route('pesanan.show', $transaksi);
    }
}
