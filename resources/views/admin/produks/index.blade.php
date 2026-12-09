@extends('layouts.admin')

@section('title', 'Produk')

@section('content')
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-2xl font-extrabold tracking-[-0.02em]">Produk</h1>
        <a href="{{ route('admin.produks.create', ['game_id' => request('game_id')]) }}" class="btn-ink btn-sm">+ Tambah produk</a>
    </div>

    <form method="GET" class="mb-4 flex flex-wrap gap-2">
        <select name="game_id" class="field text-sm">
            <option value="">Semua game</option>
            @foreach ($games as $g)
                <option value="{{ $g->id }}" @selected(request('game_id') == $g->id)>{{ $g->nama_game }}</option>
            @endforeach
        </select>
        <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari paket / SKU..." class="w-full max-w-xs field text-sm">
        <button type="submit" class="btn-ink btn-sm">Filter</button>
    </form>

    <div class="overflow-x-auto card">
        <table class="w-full min-w-[48rem] text-left text-sm">
            <thead class="bg-ink-50 text-xs font-semibold text-ink-500">
                <tr>
                    <th class="px-4 py-3">Game</th>
                    <th class="px-4 py-3">Paket</th>
                    <th class="px-4 py-3">SKU</th>
                    <th class="px-4 py-3 text-right">Modal</th>
                    <th class="px-4 py-3 text-right">Jual</th>
                    <th class="px-4 py-3 text-right">Margin</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y">
                @forelse ($produks as $produk)
                    <tr>
                        <td class="px-4 py-3">{{ $produk->game->nama_game }}</td>
                        <td class="px-4 py-3 font-medium">
                            {{ $produk->nama_paket }}
                            @if ($produk->label)
                                <span class="ml-1 rounded-full bg-ink-900 px-2 py-0.5 text-[11px] font-bold text-white">{{ $produk->label }}</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 font-mono text-xs">{{ $produk->kode_sku }}</td>
                        <td class="whitespace-nowrap px-4 py-3 text-right text-gray-500"><x-rupiah :value="$produk->harga_modal" /></td>
                        <td class="whitespace-nowrap px-4 py-3 text-right"><x-rupiah :value="$produk->harga_jual" /></td>
                        <td class="whitespace-nowrap px-4 py-3 text-right text-green-700"><x-rupiah :value="$produk->margin" /></td>
                        <td class="px-4 py-3">
                            <span @class([
                                'rounded-full px-2 py-0.5 text-xs font-medium',
                                'bg-emerald-100 text-emerald-800' => $produk->is_active,
                                'bg-gray-200 text-gray-600' => ! $produk->is_active,
                            ])>{{ $produk->is_active ? 'Aktif' : 'Nonaktif' }}</span>
                        </td>
                        <td class="whitespace-nowrap px-4 py-3 text-right">
                            <a href="{{ route('admin.produks.edit', $produk) }}" class="link">Ubah</a>
                            <form method="POST" action="{{ route('admin.produks.destroy', $produk) }}" class="ml-3 inline"
                                  onsubmit="return confirm(@js('Hapus produk '.$produk->nama_paket.'?'))">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="font-semibold text-rose-700 hover:underline">Hapus</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="px-4 py-6 text-center text-gray-500">Tidak ada produk.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $produks->links() }}</div>
@endsection
