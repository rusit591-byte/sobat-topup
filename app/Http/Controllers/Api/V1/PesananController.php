<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\StatusPembayaran;
use App\Exceptions\MidtransException;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreOrderRequest;
use App\Http\Resources\TransaksiResource;
use App\Mail\PesananDibuat;
use App\Models\Transaksi;
use App\Services\MidtransService;
use App\Services\OrderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Pesanan lewat aplikasi. Aturannya sama persis dengan website:
 * validasi memakai StoreOrderRequest dan pesanan dibuat oleh OrderService.
 */
class PesananController extends Controller
{
    /** POST /api/v1/pesanan */
    public function store(StoreOrderRequest $request, OrderService $orders, MidtransService $midtrans): JsonResponse
    {
        $data = $request->validated();

        $transaksi = $orders->create($request->user(), (int) $data['produk_id'], $data);

        if ($transaksi->email_kontak) {
            Mail::to($transaksi->email_kontak)->queue(new PesananDibuat($transaksi));
        }

        $transaksi->load('produk.game');

        return (new TransaksiResource($transaksi))
            ->untukPemilik($request->user() !== null)
            ->additional(['pembayaran' => $this->pembayaran($transaksi, $midtrans)])
            ->response()
            ->setStatusCode(201);
    }

    /** GET /api/v1/pesanan/{kode}: cek status. Aplikasi boleh memanggil ini berulang selama menunggu. */
    public function show(Request $request, string $kode, MidtransService $midtrans): TransaksiResource
    {
        $transaksi = $this->cari($kode);

        // Masih menunggu bayar? Tanyakan status terbaru ke Midtrans (cadangan notifikasi).
        if ($midtrans->sinkronkan($transaksi)) {
            $transaksi->refresh();
        }

        $transaksi->load('produk.game');

        return (new TransaksiResource($transaksi))
            ->untukPemilik((bool) $request->user()?->can('view', $transaksi));
    }

    /** POST /api/v1/pesanan/{kode}/bayar: link halaman pembayaran Midtrans (selalu link yang sama). */
    public function bayar(string $kode, MidtransService $midtrans): JsonResponse
    {
        $transaksi = $this->cari($kode);

        if ($transaksi->status_pembayaran !== StatusPembayaran::Pending) {
            return response()->json(['message' => 'Pesanan ini sudah tidak menunggu pembayaran.'], 409);
        }

        $pembayaran = $this->pembayaran($transaksi, $midtrans);

        return response()->json(['data' => $pembayaran], $pembayaran['url'] ? 200 : 503);
    }

    /**
     * POST /api/v1/pesanan/{kode}/buka-kode: kode voucher hanya diberikan
     * kalau email yang diketik sama dengan email pembeli (sama seperti di website).
     */
    public function bukaKode(Request $request, string $kode): JsonResponse
    {
        $request->validate(
            ['email' => ['required', 'email:rfc', 'max:255']],
            ['email.required' => 'Masukkan email yang kamu pakai saat membeli.'],
        );

        $transaksi = $this->cari($kode);

        if (! $transaksi->emailCocok($request->input('email'))) {
            throw ValidationException::withMessages(['email' => 'Email tidak cocok dengan email pembeli pesanan ini.']);
        }

        if (! $transaksi->kode_voucher) {
            return response()->json(['message' => 'Kode voucher belum tersedia untuk pesanan ini.'], 404);
        }

        return response()->json(['data' => ['kode_voucher' => $transaksi->kode_voucher]]);
    }

    /** Kode pesanan tidak peka huruf besar/kecil dan spasi, sama seperti menu "Cek pesanan". */
    private function cari(string $kode): Transaksi
    {
        $kode = Str::upper(preg_replace('/\s+/', '', $kode));

        return Transaksi::where('kode_transaksi', $kode)->firstOr(
            fn () => abort(404, 'Kode pesanan tidak ditemukan.')
        );
    }

    /** @return array{url: string|null, pesan: string|null} */
    private function pembayaran(Transaksi $transaksi, MidtransService $midtrans): array
    {
        if (! $midtrans->aktif()) {
            return ['url' => null, 'pesan' => 'Pembayaran online belum diaktifkan di toko ini.'];
        }

        try {
            return ['url' => $midtrans->urlPembayaran($transaksi), 'pesan' => null];
        } catch (MidtransException $e) {
            // Pesanan tetap tersimpan; aplikasi bisa mencoba lagi lewat /bayar.
            return ['url' => null, 'pesan' => $e->getMessage()];
        }
    }
}
