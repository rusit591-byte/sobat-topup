<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\GameRequest;
use App\Models\Game;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class GameController extends Controller
{
    /** Folder gambar sampul di disk "public" (storage/app/public/games). */
    private const FOLDER_GAMBAR = 'games';

    public function index(Request $request): View
    {
        $games = Game::query()
            ->withCount('produks')
            ->when($request->string('search')->trim()->value(), fn ($q, $search) => $q->where('nama_game', 'like', "%{$search}%"))
            ->urutTampil()
            ->paginate(15)
            ->withQueryString();

        return view('admin.games.index', compact('games'));
    }

    public function create(): View
    {
        return view('admin.games.form', ['game' => new Game(['is_active' => true, 'urutan' => 0])]);
    }

    public function store(GameRequest $request): RedirectResponse
    {
        $data = $request->safe()->except(['gambar', 'hapus_gambar']);

        if ($request->hasFile('gambar')) {
            $data['gambar'] = $request->file('gambar')->store(self::FOLDER_GAMBAR, 'public');
        }

        $game = Game::create($data);

        return redirect()->route('admin.games.index')->with('status', "Game {$game->nama_game} ditambahkan.");
    }

    public function edit(Game $game): View
    {
        return view('admin.games.form', compact('game'));
    }

    public function update(GameRequest $request, Game $game): RedirectResponse
    {
        $data = $request->safe()->except(['gambar', 'hapus_gambar']);
        $gambarLama = $game->gambar;

        if ($request->hasFile('gambar')) {
            $data['gambar'] = $request->file('gambar')->store(self::FOLDER_GAMBAR, 'public');
        } elseif ($request->validated('hapus_gambar')) {
            $data['gambar'] = null;
        }

        $game->update($data);

        // File lama dihapus SETELAH data tersimpan, supaya tidak ada gambar yang hilang kalau update gagal.
        if ($gambarLama && $gambarLama !== $game->gambar) {
            Storage::disk('public')->delete($gambarLama);
        }

        return redirect()->route('admin.games.index')->with('status', "Game {$game->nama_game} diperbarui.");
    }

    public function destroy(Game $game): RedirectResponse
    {
        // Game yang sudah punya produk tidak dihapus: riwayat transaksi bisa rusak.
        if ($game->produks()->exists()) {
            return back()->with('error', "Game {$game->nama_game} masih punya produk. Nonaktifkan saja supaya tidak tampil di toko.");
        }

        $game->delete();

        if ($game->gambar) {
            Storage::disk('public')->delete($game->gambar);
        }

        return redirect()->route('admin.games.index')->with('status', "Game {$game->nama_game} dihapus.");
    }
}
