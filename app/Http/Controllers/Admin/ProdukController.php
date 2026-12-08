<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ProdukRequest;
use App\Models\Game;
use App\Models\Produk;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProdukController extends Controller
{
    public function index(Request $request): View
    {
        $produks = Produk::query()
            ->with('game')
            ->withCount('transaksis')
            ->when($request->integer('game_id'), fn ($q, $gameId) => $q->where('game_id', $gameId))
            ->when($request->string('search')->trim()->value(), function ($q, $search) {
                $q->where(fn ($q) => $q->where('nama_paket', 'like', "%{$search}%")->orWhere('kode_sku', 'like', "%{$search}%"));
            })
            ->orderBy('game_id')
            ->orderBy('harga_jual')
            ->paginate(15)
            ->withQueryString();

        return view('admin.produks.index', [
            'produks' => $produks,
            'games' => Game::orderBy('nama_game')->get(['id', 'nama_game']),
        ]);
    }

    public function create(Request $request): View
    {
        return view('admin.produks.form', [
            'produk' => new Produk(['is_active' => true, 'game_id' => $request->integer('game_id') ?: null]),
            'games' => Game::orderBy('nama_game')->get(['id', 'nama_game']),
        ]);
    }

    public function store(ProdukRequest $request): RedirectResponse
    {
        $produk = Produk::create($request->validated());

        return redirect()->route('admin.produks.index')->with('status', "Produk {$produk->nama_paket} ditambahkan.");
    }

    public function edit(Produk $produk): View
    {
        return view('admin.produks.form', [
            'produk' => $produk,
            'games' => Game::orderBy('nama_game')->get(['id', 'nama_game']),
        ]);
    }

    public function update(ProdukRequest $request, Produk $produk): RedirectResponse
    {
        // Aman mengubah harga: transaksi lama menyimpan SNAPSHOT harga sendiri.
        $produk->update($request->validated());

        return redirect()->route('admin.produks.index')->with('status', "Produk {$produk->nama_paket} diperbarui.");
    }

    public function destroy(Produk $produk): RedirectResponse
    {
        if ($produk->transaksis()->exists()) {
            return back()->with('error', "Produk {$produk->nama_paket} sudah punya transaksi. Nonaktifkan saja supaya tidak bisa dibeli.");
        }

        $produk->delete();

        return redirect()->route('admin.produks.index')->with('status', "Produk {$produk->nama_paket} dihapus.");
    }
}
