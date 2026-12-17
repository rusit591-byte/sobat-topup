<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\TransaksiResource;
use App\Models\Transaksi;
use App\Services\MidtransService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

/** Riwayat pesanan milik pengguna yang login (token Sanctum). */
class RiwayatController extends Controller
{
    /** GET /api/v1/riwayat?cari=...&status=pending|paid|failed|expired&page=2 */
    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Transaksi::class);

        $transaksis = $request->user()
            ->transaksis()
            ->with('produk.game')
            ->filter([
                'search' => $request->query('cari'),
                'status_pembayaran' => $request->query('status'),
            ])
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return TransaksiResource::collection(
            $transaksis->through(fn (Transaksi $t) => (new TransaksiResource($t))->untukPemilik())
        );
    }

    /** GET /api/v1/riwayat/{kode}: detail lengkap, termasuk kode voucher yang sudah terkirim. */
    public function show(string $kode, MidtransService $midtrans): TransaksiResource
    {
        $transaksi = Transaksi::where('kode_transaksi', Str::upper(trim($kode)))
            ->firstOr(fn () => abort(404, 'Kode pesanan tidak ditemukan.'));

        Gate::authorize('view', $transaksi);

        if ($midtrans->sinkronkan($transaksi)) {
            $transaksi->refresh();
        }

        return (new TransaksiResource($transaksi->load('produk.game')))->untukPemilik();
    }
}
