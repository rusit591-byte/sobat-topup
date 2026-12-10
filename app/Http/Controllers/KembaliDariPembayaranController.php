<?php

namespace App\Http\Controllers;

use App\Enums\StatusPembayaran;
use App\Models\Transaksi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * GET /pembayaran/kembali?order_id=...&status_code=...&transaction_status=...
 *
 * Alamat ini diisi di dashboard Midtrans sebagai Finish / Unfinish / Error Redirect URL,
 * supaya apa pun yang terjadi di halaman Midtrans (berhasil, ditutup, atau gagal),
 * pembeli selalu kembali ke halaman pesanannya di toko kita.
 *
 * Parameter di URL bisa diubah siapa saja, jadi HANYA dipakai untuk memilih pesan.
 * Status pesanan tetap diambil dari Midtrans (notifikasi / cek status).
 */
class KembaliDariPembayaranController extends Controller
{
    public function __invoke(Request $request): RedirectResponse
    {
        $kode = strtoupper(trim((string) $request->query('order_id')));
        $transaksi = $kode !== '' ? Transaksi::firstWhere('kode_transaksi', $kode) : null;

        if (! $transaksi) {
            return redirect()->route('home');
        }

        $tujuan = $request->user()?->can('view', $transaksi) ? 'riwayat.show' : 'pesanan.show';
        $kembali = redirect()->route($tujuan, $transaksi);

        if ($transaksi->status_pembayaran !== StatusPembayaran::Pending) {
            return $kembali;
        }

        // 4xx / 5xx dari Midtrans = halaman bayar gagal diproses.
        if (preg_match('/^[45]\d\d$/', (string) $request->query('status_code'))) {
            return $kembali->withErrors([
                'bayar' => 'Pembayaran belum berhasil diproses di halaman Midtrans. Klik "Bayar sekarang" untuk mencoba lagi.',
            ]);
        }

        return $kembali->with('status', 'Kalau kamu sudah membayar, status di bawah berubah otomatis dalam beberapa detik.');
    }
}
