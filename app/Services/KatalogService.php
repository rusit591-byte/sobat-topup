<?php

namespace App\Services;

use App\Enums\StatusPesanan;
use App\Models\Game;
use Illuminate\Support\Collection;

/** Daftar game yang dijual, dipakai bersama oleh beranda website dan API aplikasi. */
class KatalogService
{
    /** Bagian "Paling sering dibeli" baru tampil kalau minimal sekian game sudah pernah terjual. */
    public const MIN_GAME_POPULER = 3;

    public const MAKS_GAME_POPULER = 6;

    /** Game aktif yang punya minimal satu nominal aktif, beserta harga termurah dan jumlah terjual. */
    public function gameDijual(): Collection
    {
        return Game::active()
            ->whereHas('produks', fn ($query) => $query->active())
            ->withMin(['produks as harga_mulai' => fn ($query) => $query->active()], 'harga_jual')
            ->withCount(['transaksis as jumlah_terjual' => fn ($query) => $query->where('status_pesanan', StatusPesanan::Success)])
            ->urutTampil()
            ->get();
    }

    /** Game paling sering dibeli, dihitung dari pesanan yang benar-benar berhasil. */
    public function populer(Collection $games): Collection
    {
        $populer = $games->where('jumlah_terjual', '>', 0)
            ->sortByDesc('jumlah_terjual')
            ->take(self::MAKS_GAME_POPULER)
            ->values();

        return $populer->count() >= self::MIN_GAME_POPULER ? $populer : collect();
    }
}
