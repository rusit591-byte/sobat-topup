@extends('layouts.admin')

@section('title', 'Game')

@section('content')
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-2xl font-extrabold tracking-[-0.02em]">Game</h1>
        <a href="{{ route('admin.games.create') }}" class="btn-ink btn-sm">+ Tambah game</a>
    </div>

    <form method="GET" class="mb-4 flex gap-2">
        <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari game atau voucher..." class="w-full max-w-xs field text-sm">
        <button type="submit" class="btn-ink btn-sm">Cari</button>
    </form>

    <div class="overflow-x-auto card">
        <table class="w-full min-w-[48rem] text-left text-sm">
            <thead class="bg-ink-50 text-xs font-semibold text-ink-500">
                <tr>
                    <th class="px-4 py-3">Game</th>
                    <th class="px-4 py-3">Kategori</th>
                    <th class="px-4 py-3">Data akun</th>
                    <th class="px-4 py-3">Urutan</th>
                    <th class="px-4 py-3">Produk</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y">
                @forelse ($games as $game)
                    <tr>
                        <td class="px-4 py-3">
                            <div class="flex items-center gap-3">
                                <x-game-cover :game="$game" kecil class="h-10 w-10 shrink-0 rounded-lg" />
                                <div>
                                    <p class="font-semibold">{{ $game->nama_game }}</p>
                                    <p class="text-xs text-ink-500">{{ $game->publisher ?? '-' }}</p>
                                </div>
                            </div>
                        </td>
                        <td class="px-4 py-3 text-xs">
                            {{ $game->kategori?->label() }}
                            <span class="block font-mono text-ink-500">{{ $game->slug }}</span>
                        </td>
                        <td class="px-4 py-3 text-xs">
                            @if ($game->isVoucher())
                                <span class="text-ink-500">Tanpa ID, pembeli menerima kode</span>
                            @else
                                {{ $game->label_akun_tampil }}@if ($game->butuh_server) + {{ $game->label_server_tampil }}@endif
                                @if ($game->daftarServer())
                                    <span class="block text-ink-500">{{ count($game->daftarServer()) }} pilihan server</span>
                                @endif
                            @endif
                        </td>
                        <td class="px-4 py-3">{{ $game->urutan }}</td>
                        <td class="px-4 py-3">
                            <a href="{{ route('admin.produks.index', ['game_id' => $game->id]) }}" class="link">{{ $game->produks_count }} produk</a>
                        </td>
                        <td class="px-4 py-3">
                            <span @class([
                                'rounded-full px-2 py-0.5 text-xs font-medium',
                                'bg-emerald-100 text-emerald-800' => $game->is_active,
                                'bg-gray-200 text-gray-600' => ! $game->is_active,
                            ])>{{ $game->is_active ? 'Aktif' : 'Nonaktif' }}</span>
                        </td>
                        <td class="whitespace-nowrap px-4 py-3 text-right">
                            <a href="{{ route('admin.games.edit', $game) }}" class="link">Ubah</a>
                            <form method="POST" action="{{ route('admin.games.destroy', $game) }}" class="ml-3 inline"
                                  onsubmit="return confirm(@js('Hapus game '.$game->nama_game.'?'))">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="font-semibold text-rose-700 hover:underline">Hapus</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-4 py-6 text-center text-gray-500">Belum ada game.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $games->links() }}</div>
@endsection
