@extends('layouts.admin')

@section('title', 'Game')

@section('content')
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-2xl font-bold">Game</h1>
        <a href="{{ route('admin.games.create') }}" class="rounded-md bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">+ Tambah game</a>
    </div>

    <form method="GET" class="mb-4 flex gap-2">
        <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari nama game..." class="w-full max-w-xs rounded-md border-gray-300 text-sm">
        <button type="submit" class="rounded-md bg-gray-800 px-4 text-sm text-white">Cari</button>
    </form>

    <div class="overflow-x-auto rounded-lg bg-white shadow">
        <table class="w-full min-w-[48rem] text-left text-sm">
            <thead class="bg-gray-50 text-xs uppercase text-gray-500">
                <tr>
                    <th class="px-4 py-3">Nama game</th>
                    <th class="px-4 py-3">Slug</th>
                    <th class="px-4 py-3">Butuh server ID</th>
                    <th class="px-4 py-3">Produk</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y">
                @forelse ($games as $game)
                    <tr>
                        <td class="px-4 py-3 font-medium">{{ $game->nama_game }}</td>
                        <td class="px-4 py-3 font-mono text-xs text-gray-500">{{ $game->slug }}</td>
                        <td class="px-4 py-3">{{ $game->butuh_server ? 'Ya' : 'Tidak' }}</td>
                        <td class="px-4 py-3">
                            <a href="{{ route('admin.produks.index', ['game_id' => $game->id]) }}" class="text-indigo-600 hover:underline">{{ $game->produks_count }} produk</a>
                        </td>
                        <td class="px-4 py-3">
                            <span @class([
                                'rounded-full px-2 py-0.5 text-xs font-medium',
                                'bg-green-100 text-green-800' => $game->is_active,
                                'bg-gray-200 text-gray-600' => ! $game->is_active,
                            ])>{{ $game->is_active ? 'Aktif' : 'Nonaktif' }}</span>
                        </td>
                        <td class="whitespace-nowrap px-4 py-3 text-right">
                            <a href="{{ route('admin.games.edit', $game) }}" class="text-indigo-600 hover:underline">Ubah</a>
                            <form method="POST" action="{{ route('admin.games.destroy', $game) }}" class="ml-3 inline"
                                  onsubmit="return confirm(@js('Hapus game '.$game->nama_game.'?'))">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-red-600 hover:underline">Hapus</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-6 text-center text-gray-500">Belum ada game.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $games->links() }}</div>
@endsection
