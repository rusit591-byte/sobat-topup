@extends('layouts.admin')

@section('title', $game->exists ? 'Ubah Game' : 'Tambah Game')

@section('content')
    <a href="{{ route('admin.games.index') }}" class="text-sm text-ink-500 hover:text-ink-900">Daftar game</a>
    <h1 class="mb-5 mt-1 text-2xl font-extrabold tracking-[-0.02em]">{{ $game->exists ? 'Ubah game: '.$game->nama_game : 'Tambah game' }}</h1>

    <form method="POST" enctype="multipart/form-data"
          action="{{ $game->exists ? route('admin.games.update', $game) : route('admin.games.store') }}"
          x-data="{ kategori: @js(old('kategori', $game->kategori?->value ?? 'mobile')) }"
          class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_320px] lg:items-start">
        @csrf
        @if ($game->exists)
            @method('PUT')
        @endif

        <div class="card space-y-5 p-6">
            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <label for="nama_game" class="label">Nama game</label>
                    <input type="text" id="nama_game" name="nama_game" value="{{ old('nama_game', $game->nama_game) }}" required maxlength="100" class="field mt-1.5">
                    <x-input-error :messages="$errors->get('nama_game')" class="mt-1.5" />
                </div>
                <div>
                    <label for="publisher" class="label">Publisher <span class="font-normal text-ink-500">(opsional)</span></label>
                    <input type="text" id="publisher" name="publisher" value="{{ old('publisher', $game->publisher) }}" maxlength="100" placeholder="Moonton" class="field mt-1.5">
                    <x-input-error :messages="$errors->get('publisher')" class="mt-1.5" />
                </div>
            </div>

            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <label for="kategori" class="label">Kategori</label>
                    <select id="kategori" name="kategori" x-model="kategori" required class="field mt-1.5">
                        @foreach (\App\Enums\KategoriGame::pilihan() as $nilai => $label)
                            <option value="{{ $nilai }}" @selected(old('kategori', $game->kategori?->value ?? 'mobile') === $nilai)>{{ $label }}</option>
                        @endforeach
                    </select>
                    <p class="mt-1.5 text-xs text-ink-500">Voucher (mis. Steam Wallet, Roblox) tidak meminta ID akun. Pembeli menerima kode.</p>
                    <x-input-error :messages="$errors->get('kategori')" class="mt-1.5" />
                </div>
            </div>

            <div>
                <label for="slug" class="label">Slug (alamat URL)</label>
                <input type="text" id="slug" name="slug" value="{{ old('slug', $game->slug) }}" maxlength="120" placeholder="dibuat otomatis dari nama" class="field mt-1.5 font-mono">
                <p class="mt-1.5 text-xs text-ink-500">Contoh: <span class="font-mono">mobile-legends</span> menjadi /game/mobile-legends. Kosongkan untuk dibuat otomatis.</p>
                <x-input-error :messages="$errors->get('slug')" class="mt-1.5" />
            </div>

            <div x-show="kategori === 'voucher'" x-cloak>
                <label for="cara_pakai" class="label">Cara pakai voucher <span class="font-normal text-ink-500">(opsional)</span></label>
                <textarea id="cara_pakai" name="cara_pakai" rows="3" maxlength="1000" class="field mt-1.5"
                          placeholder="Mis. Buka roblox.com/redeem, masuk ke akunmu, lalu masukkan kode.">{{ old('cara_pakai', $game->cara_pakai) }}</textarea>
                <p class="mt-1.5 text-xs text-ink-500">Tampil di halaman voucher dan di email berisi kode.</p>
                <x-input-error :messages="$errors->get('cara_pakai')" class="mt-1.5" />
            </div>

            <fieldset x-show="kategori !== 'voucher'" class="rounded-xl border border-ink-200 p-4">
                <legend class="px-1 text-sm font-bold">Data akun yang diminta ke pembeli</legend>
                <div class="grid gap-5 sm:grid-cols-2">
                    <div>
                        <label for="label_akun" class="label">Nama kolom ID</label>
                        <input type="text" id="label_akun" name="label_akun" value="{{ old('label_akun', $game->label_akun) }}" maxlength="30" placeholder="User ID" class="field mt-1.5">
                        <p class="mt-1.5 text-xs text-ink-500">Mis. Player ID, UID, Riot ID.</p>
                    </div>
                    <div>
                        <label for="petunjuk_id" class="label">Petunjuk mencari ID <span class="font-normal text-ink-500">(opsional)</span></label>
                        <input type="text" id="petunjuk_id" name="petunjuk_id" value="{{ old('petunjuk_id', $game->petunjuk_id) }}" maxlength="255" class="field mt-1.5">
                    </div>
                </div>

                <label class="mt-5 flex items-start gap-3">
                    <input type="checkbox" name="butuh_server" value="1" @checked(old('butuh_server', $game->butuh_server)) class="mt-1 rounded border-ink-300 text-ink-900 focus:ring-ink-900">
                    <span>
                        <span class="block text-sm font-semibold">Butuh server / zone</span>
                        <span class="text-xs text-ink-500">Centang untuk game seperti Mobile Legends (Zone ID) atau Genshin Impact (Server).</span>
                    </span>
                </label>

                <div class="mt-4 grid gap-5 sm:grid-cols-2">
                    <div>
                        <label for="label_server" class="label">Nama kolom server</label>
                        <input type="text" id="label_server" name="label_server" value="{{ old('label_server', $game->label_server) }}" maxlength="30" placeholder="Zone ID" class="field mt-1.5">
                    </div>
                    <div>
                        <label for="pilihan_server" class="label">Pilihan server <span class="font-normal text-ink-500">(opsional)</span></label>
                        <input type="text" id="pilihan_server" name="pilihan_server"
                               value="{{ old('pilihan_server', implode(', ', $game->pilihan_server ?? [])) }}"
                               placeholder="Asia, America, Europe" class="field mt-1.5">
                        <p class="mt-1.5 text-xs text-ink-500">Pisahkan dengan koma. Jika diisi, pembeli memilih dari daftar.</p>
                    </div>
                </div>
                <x-input-error :messages="$errors->get('pilihan_server')" class="mt-1.5" />
                <x-input-error :messages="$errors->get('pilihan_server.*')" class="mt-1.5" />
            </fieldset>

            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <label for="urutan" class="label">Urutan tampil</label>
                    <input type="number" id="urutan" name="urutan" value="{{ old('urutan', $game->urutan ?? 0) }}" min="0" max="999" class="field mt-1.5">
                    <p class="mt-1.5 text-xs text-ink-500">Angka kecil tampil lebih dulu di beranda.</p>
                    <x-input-error :messages="$errors->get('urutan')" class="mt-1.5" />
                </div>
                <label class="flex items-start gap-3 sm:pt-7">
                    <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $game->is_active)) class="mt-1 rounded border-ink-300 text-ink-900 focus:ring-ink-900">
                    <span>
                        <span class="block text-sm font-semibold">Aktif</span>
                        <span class="text-xs text-ink-500">Game nonaktif tidak tampil di toko.</span>
                    </span>
                </label>
            </div>

            <div class="flex gap-3 border-t border-ink-100 pt-5">
                <button type="submit" class="btn-ink">Simpan</button>
                <a href="{{ route('admin.games.index') }}" class="btn-ghost">Batal</a>
            </div>
        </div>

        <div class="card p-6">
            <p class="label">Foto game</p>
            <x-game-cover :game="$game->exists ? $game : new \App\Models\Game(['nama_game' => 'Nama Game', 'slug' => 'baru'])"
                          class="slot mt-2 aspect-square" />
            <input type="file" id="gambar" name="gambar" accept="image/png,image/jpeg,image/webp"
                   class="mt-4 block w-full text-sm file:mr-3 file:rounded-lg file:border-0 file:bg-ink-900 file:px-3 file:py-2 file:text-sm file:font-semibold file:text-white">
            <p class="mt-2 text-xs text-ink-600">JPG, PNG, atau WebP, maks. 2 MB. Bentuk persegi, ideal 512 x 512 piksel. Pakai foto resmi game yang boleh kamu gunakan.</p>
            @if ($game->exists && ! $game->gambar)
                <p class="mt-2 text-xs text-ink-600">
                    Tanpa unggahan, toko memakai file <code class="rounded bg-ink-100 px-1">public/{{ \App\Models\Game::FOLDER_FOTO }}/{{ $game->slug }}.webp</code> (boleh juga .jpg atau .png) kalau ada.
                </p>
            @endif
            <x-input-error :messages="$errors->get('gambar')" class="mt-1.5" />
            @if ($game->gambar)
                <label class="mt-3 flex items-center gap-2 text-sm">
                    <input type="checkbox" name="hapus_gambar" value="1" class="rounded border-ink-300 text-rose-600 focus:ring-rose-600">
                    Hapus foto yang diunggah
                </label>
            @endif
        </div>
    </form>
@endsection
