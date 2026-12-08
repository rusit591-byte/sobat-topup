@extends('layouts.admin')

@section('title', $game->exists ? 'Ubah Game' : 'Tambah Game')

@section('content')
    <a href="{{ route('admin.games.index') }}" class="text-sm text-indigo-600 hover:underline">&larr; Daftar game</a>
    <h1 class="mb-5 mt-2 text-2xl font-bold">{{ $game->exists ? 'Ubah game: '.$game->nama_game : 'Tambah game' }}</h1>

    <form method="POST"
          action="{{ $game->exists ? route('admin.games.update', $game) : route('admin.games.store') }}"
          class="max-w-xl space-y-5 rounded-lg bg-white p-6 shadow">
        @csrf
        @if ($game->exists)
            @method('PUT')
        @endif

        <div>
            <label for="nama_game" class="block text-sm font-medium">Nama game</label>
            <input type="text" id="nama_game" name="nama_game" value="{{ old('nama_game', $game->nama_game) }}" required maxlength="100"
                   class="mt-1 w-full rounded-md border-gray-300">
            <x-input-error :messages="$errors->get('nama_game')" class="mt-1" />
        </div>

        <div>
            <label for="slug" class="block text-sm font-medium">Slug (alamat URL)</label>
            <input type="text" id="slug" name="slug" value="{{ old('slug', $game->slug) }}" maxlength="120" placeholder="dibuat otomatis dari nama"
                   class="mt-1 w-full rounded-md border-gray-300 font-mono text-sm">
            <p class="mt-1 text-xs text-gray-500">Contoh: <span class="font-mono">mobile-legends</span> &rarr; /game/mobile-legends. Kosongkan untuk dibuat otomatis.</p>
            <x-input-error :messages="$errors->get('slug')" class="mt-1" />
        </div>

        <label class="flex items-start gap-3">
            <input type="checkbox" name="butuh_server" value="1" @checked(old('butuh_server', $game->butuh_server)) class="mt-1 rounded border-gray-300">
            <span>
                <span class="block text-sm font-medium">Butuh Server ID</span>
                <span class="text-xs text-gray-500">Centang untuk game seperti Mobile Legends yang memakai Zone/Server ID.</span>
            </span>
        </label>

        <label class="flex items-start gap-3">
            <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $game->is_active)) class="mt-1 rounded border-gray-300">
            <span>
                <span class="block text-sm font-medium">Aktif</span>
                <span class="text-xs text-gray-500">Game nonaktif tidak tampil di katalog pembeli.</span>
            </span>
        </label>

        <div class="flex gap-3 border-t pt-5">
            <button type="submit" class="rounded-md bg-indigo-600 px-5 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Simpan</button>
            <a href="{{ route('admin.games.index') }}" class="rounded-md px-5 py-2 text-sm text-gray-600 hover:bg-gray-100">Batal</a>
        </div>
    </form>
@endsection
