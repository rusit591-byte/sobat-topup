<?php

namespace App\Services;

use App\Enums\StatusPesanan;
use App\Models\Transaksi;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Semua hitungan uang untuk dashboard & laporan PDF ada di sini,
 * supaya angka di dashboard dan di PDF pasti dihitung dengan cara yang sama.
 *
 * Aturan: omzet & profit hanya dihitung dari pesanan BERHASIL (item sudah
 * terkirim). Pesanan dibayar tapi gagal = dana harus dikembalikan, bukan omzet.
 */
class LaporanService
{
    /**
     * @param  Builder<Transaksi>  $query  Query transaksi (boleh sudah difilter), TANPA orderBy.
     * @return array{jumlah: int, berhasil: int, omzet: int, modal: int, profit: int}
     */
    public function ringkasan(Builder $query): array
    {
        $berhasil = (clone $query)->where('status_pesanan', StatusPesanan::Success);

        $omzet = (int) (clone $berhasil)->sum('total_harga');
        $modal = (int) (clone $berhasil)->sum(DB::raw('harga_modal_satuan * jumlah'));

        return [
            'jumlah' => (clone $query)->count(),
            'berhasil' => (clone $berhasil)->count(),
            'omzet' => $omzet,
            'modal' => $modal,
            'profit' => $omzet - $modal,
        ];
    }

    /**
     * Omzet per hari selama $hari terakhir (hari tanpa transaksi tetap muncul dengan nilai 0).
     *
     * @return Collection<string, int> ['2026-12-08' => 125000, ...]
     */
    public function omzetHarian(int $hari = 7): Collection
    {
        $mulai = now()->subDays($hari - 1)->startOfDay();

        $perTanggal = Transaksi::query()
            ->where('status_pesanan', StatusPesanan::Success)
            ->where('paid_at', '>=', $mulai)
            ->selectRaw('DATE(paid_at) as tanggal, SUM(total_harga) as omzet')
            ->groupBy('tanggal')
            ->pluck('omzet', 'tanggal');

        return collect(range(0, $hari - 1))->mapWithKeys(function (int $i) use ($mulai, $perTanggal) {
            $tanggal = $mulai->copy()->addDays($i)->toDateString();

            return [$tanggal => (int) ($perTanggal[$tanggal] ?? 0)];
        });
    }

    /** @return Collection<int, object{nama_game: string, jumlah: int, omzet: int}> */
    public function gameTerlaris(int $limit = 5): Collection
    {
        return Transaksi::query()
            ->join('produks', 'produks.id', '=', 'transaksis.produk_id')
            ->join('games', 'games.id', '=', 'produks.game_id')
            ->where('transaksis.status_pesanan', StatusPesanan::Success)
            ->groupBy('games.id', 'games.nama_game')
            ->orderByDesc('omzet')
            ->limit($limit)
            ->toBase()
            ->get([
                'games.nama_game',
                DB::raw('COUNT(*) as jumlah'),
                DB::raw('SUM(transaksis.total_harga) as omzet'),
            ]);
    }

    /** @return array<string, int> ['pending' => 5, 'processing' => 1, ...] */
    public function jumlahPerStatusPesanan(): array
    {
        $hitungan = Transaksi::query()
            ->selectRaw('status_pesanan, COUNT(*) as jumlah')
            ->groupBy('status_pesanan')
            ->toBase()
            ->pluck('jumlah', 'status_pesanan');

        return collect(StatusPesanan::cases())
            ->mapWithKeys(fn (StatusPesanan $s) => [$s->value => (int) ($hitungan[$s->value] ?? 0)])
            ->all();
    }
}
