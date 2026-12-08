<?php

namespace App\Http\Controllers;

use App\Enums\MetodeBayar;
use App\Models\Game;
use Illuminate\View\View;

class CatalogController extends Controller
{
    public function index(): View
    {
        $games = Game::active()
            ->withCount(['produks' => fn ($query) => $query->active()])
            ->orderBy('nama_game')
            ->get();

        return view('catalog.index', compact('games'));
    }

    public function show(Game $game): View
    {
        abort_unless($game->is_active, 404);

        $produks = $game->produks()->active()->orderBy('harga_jual')->get();
        $metodeBayar = MetodeBayar::cases();

        return view('catalog.show', compact('game', 'produks', 'metodeBayar'));
    }
}
