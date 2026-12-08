<?php

namespace App\Http\Controllers\Admin;

use App\Enums\StatusPembayaran;
use App\Enums\StatusPesanan;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\FilterTransaksiRequest;
use App\Http\Requests\Admin\OverrideStatusRequest;
use App\Models\Game;
use App\Models\Transaksi;
use App\Services\AdminTransaksiService;
use App\Services\LaporanService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class TransaksiController extends Controller
{
    /** Batas baris PDF supaya server tidak kehabisan memori. */
    private const MAKS_BARIS_PDF = 1000;

    public function index(FilterTransaksiRequest $request, LaporanService $laporan): View
    {
        $filters = $request->validated();

        return view('admin.transaksi.index', [
            'transaksis' => Transaksi::query()
                ->with(['user', 'produk.game'])
                ->filter($filters)
                ->latest()
                ->paginate(15)
                ->withQueryString(),
            'ringkasan' => $laporan->ringkasan(Transaksi::query()->filter($filters)),
            'games' => Game::orderBy('nama_game')->get(['id', 'nama_game']),
            'filters' => $filters,
        ]);
    }

    public function show(Transaksi $transaksi): View
    {
        $transaksi->load([
            'user',
            'produk.game',
            'catatanTransaksis' => fn ($q) => $q->with('user')->oldest(),
            'webhookLogs' => fn ($q) => $q->latest(),
        ]);

        return view('admin.transaksi.show', [
            'transaksi' => $transaksi,
            'daftarStatusPembayaran' => StatusPembayaran::cases(),
            'daftarStatusPesanan' => StatusPesanan::cases(),
        ]);
    }

    public function updateStatus(OverrideStatusRequest $request, Transaksi $transaksi, AdminTransaksiService $service): RedirectResponse
    {
        $service->overrideStatus(
            $transaksi,
            $request->user(),
            StatusPembayaran::from($request->validated('status_pembayaran')),
            StatusPesanan::from($request->validated('status_pesanan')),
            $request->validated('alasan'),
            $request->validated('serial_number'),
        );

        return redirect()->route('admin.transaksi.show', $transaksi)->with('status', 'Status transaksi diperbarui.');
    }

    public function prosesUlang(Transaksi $transaksi, AdminTransaksiService $service): RedirectResponse
    {
        Gate::authorize('overrideStatus', $transaksi);

        $service->prosesUlang($transaksi, request()->user());

        return redirect()->route('admin.transaksi.show', $transaksi)
            ->with('status', 'Pesanan dikirim ulang ke antrean untuk diproses otomatis.');
    }

    public function exportPdf(FilterTransaksiRequest $request, LaporanService $laporan): Response
    {
        $filters = $request->validated();
        $ringkasan = $laporan->ringkasan(Transaksi::query()->filter($filters));

        $pdf = Pdf::loadView('admin.laporan.transaksi-pdf', [
            'transaksis' => Transaksi::query()
                ->with(['user', 'produk.game'])
                ->filter($filters)
                ->latest()
                ->limit(self::MAKS_BARIS_PDF)
                ->get(),
            'ringkasan' => $ringkasan,
            'filters' => $filters,
            'game' => isset($filters['game_id']) ? Game::find($filters['game_id']) : null,
            'terpotong' => $ringkasan['jumlah'] > self::MAKS_BARIS_PDF,
            'maksBaris' => self::MAKS_BARIS_PDF,
        ])->setPaper('a4', 'landscape');

        return $pdf->download('laporan-transaksi-'.now()->format('Ymd-His').'.pdf');
    }
}
