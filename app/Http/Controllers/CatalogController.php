<?php

namespace App\Http\Controllers;

use App\Enums\MetodeBayar;
use App\Models\Game;
use App\Services\KatalogService;
use Illuminate\View\View;

class CatalogController extends Controller
{
    public function index(KatalogService $katalog): View
    {
        $games = $katalog->gameDijual();
        $populer = $katalog->populer($games);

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
