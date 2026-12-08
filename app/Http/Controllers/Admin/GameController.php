<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\GameRequest;
use App\Models\Game;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class GameController extends Controller
{
    public function index(Request $request): View
    {
        $games = Game::query()
            ->withCount('produks')
            ->when($request->string('search')->trim()->value(), fn ($q, $search) => $q->where('nama_game', 'like', "%{$search}%"))
            ->orderBy('nama_game')
            ->paginate(15)
            ->withQueryString();

        return view('admin.games.index', compact('games'));
    }

    public function create(): View
    {
        return view('admin.games.form', ['game' => new Game(['is_active' => true])]);
    }

    public function store(GameRequest $request): RedirectResponse
    {
        $game = Game::create($request->validated());

        return redirect()->route('admin.games.index')->with('status', "Game {$game->nama_game} ditambahkan.");
    }

    public function edit(Game $game): View
    {
        return view('admin.games.form', compact('game'));
    }

    public function update(GameRequest $request, Game $game): RedirectResponse
    {
        $game->update($request->validated());

        return redirect()->route('admin.games.index')->with('status', "Game {$game->nama_game} diperbarui.");
    }

    public function destroy(Game $game): RedirectResponse
    {
        // Game yang sudah punya produk tidak dihapus: riwayat transaksi bisa rusak.
        if ($game->produks()->exists()) {
            return back()->with('error', "Game {$game->nama_game} masih punya produk. Nonaktifkan saja supaya tidak tampil di katalog.");
        }

        $game->delete();

        return redirect()->route('admin.games.index')->with('status', "Game {$game->nama_game} dihapus.");
    }
}
