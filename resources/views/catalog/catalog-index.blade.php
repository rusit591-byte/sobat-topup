@extends('layouts.public')

@section('title', 'Katalog Game')

@section('content')
    <h1 class="mb-6 text-2xl font-bold">Pilih Game</h1>

    <div class="grid grid-cols-2 gap-4 md:grid-cols-4">
        @forelse ($games as $game)
            <a href="{{ route('catalog.show', $game) }}"
               class="rounded-lg bg-white p-4 shadow transition hover:shadow-md">
                <div class="flex h-24 items-center justify-center rounded bg-indigo-50 text-3xl font-bold text-indigo-400">
                    {{ strtoupper(mb_substr($game->nama_game, 0, 2)) }}
                </div>
                <h2 class="mt-3 font-semibold">{{ $game->nama_game }}</h2>
                <p class="text-xs text-gray-500">{{ $game->produks_count }} nominal tersedia</p>
            </a>
        @empty
            <p class="col-span-full text-gray-500">Belum ada game yang tersedia.</p>
        @endforelse
    </div>
@endsection
