<?php

namespace App\Http\Controllers;

use App\Enums\MetodeBayar;
use App\Enums\StatusPesanan;
use App\Models\Game;
use Illuminate\View\View;

class CatalogController extends Controller
{
    /** Bagian "Paling sering dibeli" baru tampil kalau minimal sekian game sudah pernah terjual. */
    public const MIN_GAME_POPULER = 3;

    public const MAKS_GAME_POPULER = 6;

    public function index(): View
    {
        $games = Game::active()
            ->whereHas('produks', fn ($query) => $query->active())
            ->withMin(['produks as harga_mulai' => fn ($query) => $query->active()], 'harga_jual')
            ->withCount(['transaksis as jumlah_terjual' => fn ($query) => $query->where('status_pesanan', StatusPesanan::Success)])
            ->urutTampil()
            ->get();

        // Diambil dari pesanan yang benar-benar berhasil, bukan dipilih manual.
        $populer = $games->where('jumlah_terjual', '>', 0)
            ->sortByDesc('jumlah_terjual')
            ->take(self::MAKS_GAME_POPULER)
            ->values();

        if ($populer->count() < self::MIN_GAME_POPULER) {
            $populer = collect();
        }

        return view('catalog.index', compact('games', 'populer'));
    }

    public function show(Game $game): View
    {
        abort_unless($game->is_active, 404);

        // Tamu yang menekan "Masuk untuk membeli" dibawa kembali ke halaman ini setelah login.
        if (auth()->guest()) {
            redirect()->setIntendedUrl(url()->current());
        }

        $produks = $game->produks()->active()->orderBy('harga_jual')->get();

        return view('catalog.show', [
            'game' => $game,
            'produks' => $produks,
            'metodePerGrup' => MetodeBayar::perGrup(),
        ]);
    }
}
