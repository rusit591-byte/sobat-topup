@extends('layouts.admin')

@section('title', $produk->exists ? 'Ubah Produk' : 'Tambah Produk')

@section('content')
    <a href="{{ route('admin.produks.index') }}" class="text-sm text-indigo-600 hover:underline">&larr; Daftar produk</a>
    <h1 class="mb-5 mt-2 text-2xl font-bold">{{ $produk->exists ? 'Ubah produk: '.$produk->nama_paket : 'Tambah produk' }}</h1>

    <form method="POST"
          action="{{ $produk->exists ? route('admin.produks.update', $produk) : route('admin.produks.store') }}"
          class="max-w-xl space-y-5 rounded-lg bg-white p-6 shadow">
        @csrf
        @if ($produk->exists)
            @method('PUT')
        @endif

        <div>
            <label for="game_id" class="block text-sm font-medium">Game</label>
            <select id="game_id" name="game_id" required class="mt-1 w-full rounded-md border-gray-300">
                <option value="">Pilih game</option>
                @foreach ($games as $g)
                    <option value="{{ $g->id }}" @selected(old('game_id', $produk->game_id) == $g->id)>{{ $g->nama_game }}</option>
                @endforeach
            </select>
            <x-input-error :messages="$errors->get('game_id')" class="mt-1" />
        </div>

        <div class="grid gap-5 sm:grid-cols-2">
            <div>
                <label for="nama_paket" class="block text-sm font-medium">Nama paket</label>
                <input type="text" id="nama_paket" name="nama_paket" value="{{ old('nama_paket', $produk->nama_paket) }}" required maxlength="100" placeholder="86 Diamonds"
                       class="mt-1 w-full rounded-md border-gray-300">
                <x-input-error :messages="$errors->get('nama_paket')" class="mt-1" />
            </div>
            <div>
                <label for="kode_sku" class="block text-sm font-medium">Kode SKU</label>
                <input type="text" id="kode_sku" name="kode_sku" value="{{ old('kode_sku', $produk->kode_sku) }}" required maxlength="50" placeholder="ML-86"
                       class="mt-1 w-full rounded-md border-gray-300 font-mono uppercase">
                <x-input-error :messages="$errors->get('kode_sku')" class="mt-1" />
            </div>
        </div>

        <div class="grid gap-5 sm:grid-cols-2">
            <div>
                <label for="harga_modal" class="block text-sm font-medium">Harga modal (Rp)</label>
                <input type="number" id="harga_modal" name="harga_modal" value="{{ old('harga_modal', $produk->harga_modal) }}" required min="0" step="1"
                       class="mt-1 w-full rounded-md border-gray-300">
                <p class="mt-1 text-xs text-gray-500">Harga beli ke supplier.</p>
                <x-input-error :messages="$errors->get('harga_modal')" class="mt-1" />
            </div>
            <div>
                <label for="harga_jual" class="block text-sm font-medium">Harga jual (Rp)</label>
                <input type="number" id="harga_jual" name="harga_jual" value="{{ old('harga_jual', $produk->harga_jual) }}" required min="0" step="1"
                       class="mt-1 w-full rounded-md border-gray-300">
                <p class="mt-1 text-xs text-gray-500">Harga yang dibayar pembeli.</p>
                <x-input-error :messages="$errors->get('harga_jual')" class="mt-1" />
            </div>
        </div>

        <label class="flex items-start gap-3">
            <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $produk->is_active)) class="mt-1 rounded border-gray-300">
            <span>
                <span class="block text-sm font-medium">Aktif</span>
                <span class="text-xs text-gray-500">Produk nonaktif tidak bisa dibeli.</span>
            </span>
        </label>

        @if ($produk->exists)
            <p class="rounded bg-blue-50 p-3 text-xs text-blue-800">
                Mengubah harga tidak memengaruhi transaksi lama, karena setiap transaksi menyimpan salinan harganya sendiri.
            </p>
        @endif

        <div class="flex gap-3 border-t pt-5">
            <button type="submit" class="rounded-md bg-indigo-600 px-5 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Simpan</button>
            <a href="{{ route('admin.produks.index') }}" class="rounded-md px-5 py-2 text-sm text-gray-600 hover:bg-gray-100">Batal</a>
        </div>
    </form>
@endsection
