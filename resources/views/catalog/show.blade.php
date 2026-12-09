@extends('layouts.public')

@section('title', 'Top up '.$game->nama_game)

@section('hero')
    <section class="border-b border-ink-200 bg-white">
        <div class="mx-auto flex max-w-6xl items-center gap-4 px-4 py-6 sm:gap-5 sm:px-6">
            <x-game-cover :game="$game" kecil class="h-16 w-16 shrink-0 rounded-2xl ring-2 ring-ink-900 sm:h-20 sm:w-20" />
            <div class="min-w-0">
                <a href="{{ route('home') }}#game" class="text-sm text-ink-500 hover:text-ink-900">Semua game</a>
                <h1 class="text-2xl font-extrabold tracking-[-0.03em] sm:text-3xl">Top up {{ $game->nama_game }}</h1>
                @if ($game->publisher)
                    <p class="text-sm text-ink-600">{{ $game->publisher }}</p>
                @endif
            </div>
        </div>
    </section>
@endsection

@section('content')
    @php
        $dataProduk = $produks->map(fn ($p) => ['id' => $p->id, 'nama' => $p->nama_paket, 'harga' => $p->harga_jual])->values();
        $labelMetode = collect(\App\Enums\MetodeBayar::cases())->mapWithKeys(fn ($m) => [$m->value => $m->label()]);
        $daftarServer = $game->daftarServer();
    @endphp

    <form method="POST" action="{{ route('order.store') }}"
          class="grid gap-6 pb-28 lg:grid-cols-[minmax(0,1fr)_340px] lg:items-start lg:pb-0"
          x-data="{
              produks: @js($dataProduk),
              labelMetode: @js($labelMetode),
              produkId: @js(old('produk_id') ? (int) old('produk_id') : null),
              metode: @js(old('metode_bayar')),
              akun: @js(old('target_user_id', '')),
              server: @js(old('target_server_id', '')),
              get produk() { return this.produks.find((p) => p.id === this.produkId) ?? null },
              rupiah(angka) { return 'Rp ' + Number(angka || 0).toLocaleString('id-ID') },
          }">
        @csrf

        <div class="min-w-0 space-y-6">
            @if ($errors->any())
                <div class="rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-800" role="alert">
                    <p class="font-bold">Pesanan belum bisa dibuat.</p>
                    <p>Periksa bagian yang ditandai merah di bawah.</p>
                </div>
            @endif

            {{-- Langkah 1: akun --}}
            <section class="card p-5 sm:p-6" aria-labelledby="langkah-1">
                <h2 id="langkah-1" class="flex items-center gap-3 text-lg font-extrabold tracking-[-0.02em]">
                    <span class="flex h-8 w-8 items-center justify-center rounded-full border-2 border-ink-900 bg-sobat-500 text-sm">1</span>
                    Masukkan data akun
                </h2>

                <div @class(['mt-5 grid gap-4', 'sm:grid-cols-2' => $game->butuh_server])>
                    <div>
                        <label for="target_user_id" class="label">{{ $game->label_akun_tampil }}</label>
                        <input id="target_user_id" name="target_user_id" type="text" required maxlength="50" autocomplete="off"
                               x-model="akun" value="{{ old('target_user_id') }}"
                               placeholder="Masukkan {{ $game->label_akun_tampil }}" class="field mt-1.5">
                        @error('target_user_id')
                            <p class="field-error">{{ $message }}</p>
                        @enderror
                    </div>

                    @if ($game->butuh_server)
                        <div>
                            <label for="target_server_id" class="label">{{ $game->label_server_tampil }}</label>
                            @if ($daftarServer)
                                <select id="target_server_id" name="target_server_id" required x-model="server" class="field mt-1.5">
                                    <option value="">Pilih {{ mb_strtolower($game->label_server_tampil) }}</option>
                                    @foreach ($daftarServer as $server)
                                        <option value="{{ $server }}" @selected(old('target_server_id') === $server)>{{ $server }}</option>
                                    @endforeach
                                </select>
                            @else
                                <input id="target_server_id" name="target_server_id" type="text" required maxlength="50" autocomplete="off"
                                       x-model="server" value="{{ old('target_server_id') }}"
                                       placeholder="Masukkan {{ $game->label_server_tampil }}" class="field mt-1.5">
                            @endif
                            @error('target_server_id')
                                <p class="field-error">{{ $message }}</p>
                            @enderror
                        </div>
                    @endif
                </div>

                @if ($game->petunjuk_id)
                    <details class="mt-4 rounded-xl bg-ink-50 px-4 py-3 text-sm">
                        <summary class="cursor-pointer font-semibold">Cara menemukan {{ $game->label_akun_tampil }}</summary>
                        <p class="mt-2 leading-relaxed text-ink-600">{{ $game->petunjuk_id }}</p>
                    </details>
                @endif
            </section>

            {{-- Langkah 2: nominal --}}
            <section class="card p-5 sm:p-6" aria-labelledby="langkah-2">
                <div class="flex flex-wrap items-baseline justify-between gap-2">
                    <h2 id="langkah-2" class="flex items-center gap-3 text-lg font-extrabold tracking-[-0.02em]">
                        <span class="flex h-8 w-8 items-center justify-center rounded-full border-2 border-ink-900 bg-sobat-500 text-sm">2</span>
                        Pilih nominal
                    </h2>
                    <p class="text-sm text-ink-500">{{ $produks->count() }} pilihan</p>
                </div>

                @if ($produks->isEmpty())
                    <p class="mt-5 rounded-xl bg-ink-50 p-4 text-sm text-ink-600">Nominal untuk game ini sedang disiapkan. Cek lagi nanti, ya.</p>
                @else
                    <div class="mt-5 grid grid-cols-2 gap-3 sm:grid-cols-3" role="radiogroup" aria-labelledby="langkah-2">
                        @foreach ($produks as $produk)
                            <label class="block">
                                <input type="radio" name="produk_id" value="{{ $produk->id }}" x-model.number="produkId"
                                       class="peer sr-only" @checked((int) old('produk_id') === $produk->id)>
                                <span class="pick flex min-h-[5.25rem] flex-col justify-between gap-2">
                                    @if ($produk->label)
                                        <span class="absolute -top-2.5 right-2 rounded-full bg-ink-900 px-2 py-0.5 text-[11px] font-bold text-white">{{ $produk->label }}</span>
                                    @endif
                                    <span class="text-sm font-bold leading-snug">{{ $produk->nama_paket }}</span>
                                    <span class="text-sm text-ink-600">Rp {{ number_format($produk->harga_jual, 0, ',', '.') }}</span>
                                </span>
                            </label>
                        @endforeach
                    </div>
                @endif

                @error('produk_id')
                    <p class="field-error">{{ $message }}</p>
                @enderror
            </section>

            {{-- Langkah 3: pembayaran --}}
            <section class="card p-5 sm:p-6" aria-labelledby="langkah-3">
                <h2 id="langkah-3" class="flex items-center gap-3 text-lg font-extrabold tracking-[-0.02em]">
                    <span class="flex h-8 w-8 items-center justify-center rounded-full border-2 border-ink-900 bg-sobat-500 text-sm">3</span>
                    Pilih pembayaran
                </h2>

                <div class="mt-5 space-y-5">
                    @foreach ($metodePerGrup as $grup => $daftarMetode)
                        <fieldset>
                            <legend class="text-sm font-bold">{{ $grup }}</legend>
                            <p class="text-xs text-ink-500">{{ $daftarMetode[0]->keterangan() }}</p>
                            <div class="mt-2.5 grid grid-cols-2 gap-3 sm:grid-cols-4">
                                @foreach ($daftarMetode as $metode)
                                    <label class="block">
                                        <input type="radio" name="metode_bayar" value="{{ $metode->value }}" x-model="metode"
                                               class="peer sr-only" @checked(old('metode_bayar') === $metode->value)>
                                        <span class="pick flex items-center justify-center py-3.5 text-center text-sm font-bold">
                                            {{ $metode->labelPendek() }}
                                        </span>
                                    </label>
                                @endforeach
                            </div>
                        </fieldset>
                    @endforeach
                </div>

                @error('metode_bayar')
                    <p class="field-error">{{ $message }}</p>
                @enderror
            </section>
        </div>

        {{-- Ringkasan --}}
        <aside class="lg:sticky lg:top-24" aria-labelledby="ringkasan">
            <div class="card p-5 sm:p-6">
                <h2 id="ringkasan" class="text-lg font-extrabold tracking-[-0.02em]">Ringkasan pesanan</h2>

                <dl class="mt-4 space-y-3 text-sm">
                    <div class="flex justify-between gap-4">
                        <dt class="text-ink-500">Game</dt>
                        <dd class="text-right font-semibold">{{ $game->nama_game }}</dd>
                    </div>
                    <div class="flex justify-between gap-4">
                        <dt class="text-ink-500">Akun</dt>
                        <dd class="min-w-0 break-all text-right font-semibold"
                            x-text="akun ? (akun + (server ? ' (' + server + ')' : '')) : 'Belum diisi'">Belum diisi</dd>
                    </div>
                    <div class="flex justify-between gap-4">
                        <dt class="text-ink-500">Item</dt>
                        <dd class="text-right font-semibold" x-text="produk ? produk.nama : 'Belum dipilih'">Belum dipilih</dd>
                    </div>
                    <div class="flex justify-between gap-4">
                        <dt class="text-ink-500">Pembayaran</dt>
                        <dd class="text-right font-semibold" x-text="metode ? labelMetode[metode] : 'Belum dipilih'">Belum dipilih</dd>
                    </div>
                </dl>

                <div class="mt-4 flex items-baseline justify-between gap-4 border-t border-dashed border-ink-300 pt-4">
                    <span class="text-sm font-semibold">Total bayar</span>
                    <span class="text-2xl font-extrabold tracking-[-0.03em]" x-text="rupiah(produk?.harga)">Rp 0</span>
                </div>

                <div class="mt-5 hidden lg:block">
                    @auth
                        <button type="submit" class="btn-sobat w-full py-3.5 text-base">Beli sekarang</button>
                    @else
                        <a href="{{ route('login') }}" class="btn-sobat w-full py-3.5 text-base">Masuk untuk membeli</a>
                        <p class="mt-3 text-center text-sm text-ink-600">Belum punya akun? <a href="{{ route('register') }}" class="link">Daftar gratis</a></p>
                    @endauth
                </div>

                <p class="mt-4 text-xs leading-relaxed text-ink-500">
                    Cek lagi ID akunmu sebelum membayar. Item yang sudah terkirim ke ID yang salah tidak bisa ditarik kembali.
                </p>
            </div>
        </aside>

        {{-- Bilah beli di HP --}}
        <div class="fixed inset-x-0 bottom-0 z-20 border-t border-ink-200 bg-white/95 px-4 py-3 backdrop-blur lg:hidden">
            <div class="mx-auto flex max-w-6xl items-center gap-3">
                <div class="min-w-0 flex-1">
                    <p class="truncate text-xs text-ink-500" x-text="produk ? produk.nama : 'Belum pilih nominal'">Belum pilih nominal</p>
                    <p class="text-lg font-extrabold tracking-[-0.03em]" x-text="rupiah(produk?.harga)">Rp 0</p>
                </div>
                @auth
                    <button type="submit" class="btn-sobat">Beli sekarang</button>
                @else
                    <a href="{{ route('login') }}" class="btn-sobat">Masuk untuk membeli</a>
                @endauth
            </div>
        </div>
    </form>
@endsection
