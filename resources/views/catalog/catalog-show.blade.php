@extends('layouts.public')

@section('title', 'Top Up '.$game->nama_game)

@section('content')
    <a href="{{ route('home') }}" class="text-sm text-indigo-600 hover:underline">&larr; Semua game</a>
    <h1 class="mb-6 mt-2 text-2xl font-bold">Top Up {{ $game->nama_game }}</h1>

    <form method="POST" action="{{ route('order.store') }}" class="space-y-6">
        @csrf

        <section class="rounded-lg bg-white p-5 shadow">
            <h2 class="mb-3 font-semibold">1. Pilih nominal</h2>

            <div class="grid grid-cols-2 gap-3 md:grid-cols-4">
                @forelse ($produks as $produk)
                    <label class="cursor-pointer">
                        <input type="radio" name="produk_id" value="{{ $produk->id }}"
                               class="peer sr-only" @checked(old('produk_id') == $produk->id)>
                        <div class="rounded-lg border-2 border-gray-200 bg-white p-3 peer-checked:border-indigo-600 peer-checked:bg-indigo-50">
                            <p class="font-medium">{{ $produk->nama_paket }}</p>
                            <p class="text-sm text-gray-600">Rp {{ number_format($produk->harga_jual, 0, ',', '.') }}</p>
                        </div>
                    </label>
                @empty
                    <p class="col-span-full text-gray-500">Belum ada nominal untuk game ini.</p>
                @endforelse
            </div>

            @error('produk_id')
                <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
            @enderror
        </section>

        <section class="rounded-lg bg-white p-5 shadow">
            <h2 class="mb-3 font-semibold">2. Masukkan data akun</h2>

            <div class="grid gap-4 md:grid-cols-2">
                <div>
                    <label for="target_user_id" class="block text-sm font-medium">User ID</label>
                    <input id="target_user_id" name="target_user_id" type="text" maxlength="50"
                           value="{{ old('target_user_id') }}"
                           class="mt-1 w-full rounded border-gray-300 text-sm">
                    @error('target_user_id')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                @if ($game->butuh_server)
                    <div>
                        <label for="target_server_id" class="block text-sm font-medium">Server / Zone ID</label>
                        <input id="target_server_id" name="target_server_id" type="text" maxlength="50"
                               value="{{ old('target_server_id') }}"
                               class="mt-1 w-full rounded border-gray-300 text-sm">
                        @error('target_server_id')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                @endif
            </div>
        </section>

        <section class="rounded-lg bg-white p-5 shadow">
            <h2 class="mb-3 font-semibold">3. Metode pembayaran</h2>

            <select name="metode_bayar" class="w-full rounded border-gray-300 text-sm md:w-1/2">
                <option value="">-- Pilih metode --</option>
                @foreach ($metodeBayar as $metode)
                    <option value="{{ $metode->value }}" @selected(old('metode_bayar') === $metode->value)>
                        {{ $metode->label() }}
                    </option>
                @endforeach
            </select>
            @error('metode_bayar')
                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
            @enderror
        </section>

        @auth
            <button type="submit" class="rounded bg-indigo-600 px-5 py-2.5 font-semibold text-white hover:bg-indigo-700">
                Pesan Sekarang
            </button>
        @else
            <a href="{{ route('login') }}" class="inline-block rounded bg-gray-800 px-5 py-2.5 font-semibold text-white">
                Masuk untuk memesan
            </a>
        @endauth
    </form>
@endsection
