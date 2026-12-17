@extends('layouts.public')

@section('title', 'Top up game dan voucher')

@section('hero')
    {{-- Pita gelap ringkas: langsung ke pencarian. Kolom cari mengirim kata kunci ke daftar game di bawah. --}}
    <section class="bg-ink-900 text-white">
        <div class="mx-auto flex max-w-6xl items-center justify-between gap-8 px-4 pb-6 pt-6 sm:px-6 md:pb-9 md:pt-10">
            <div class="min-w-0 flex-1">
                <div class="flex items-center justify-between gap-3">
                    <h1 class="font-pixel text-[34px] font-bold leading-[1.05] sm:text-5xl md:text-[52px]">Mau top up apa?</h1>
                    <x-logo-mark class="h-[70px] w-[86px] shrink-0 md:hidden" kilau="#FFC83D" stiker />
                </div>
                <p class="mt-3 max-w-xl text-sm leading-relaxed text-ink-200 sm:text-base">
                    Diamond, UC, dan item game langsung masuk ke akunmu. Kode voucher dikirim ke email.
                </p>
                <label class="relative mt-5 block max-w-xl" x-data>
                    <span class="sr-only">Cari game atau voucher</span>
                    <svg viewBox="0 0 24 24" class="pointer-events-none absolute left-3.5 top-1/2 h-5 w-5 -translate-y-1/2 text-ink-500" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/></svg>
                    <input type="search" placeholder="Cari game atau voucher"
                           @input="$dispatch('cari-game', $event.target.value)"
                           class="block h-12 w-full rounded-lg border-0 bg-white pl-11 pr-4 text-[15px] text-ink-900 placeholder:text-ink-500 focus:ring-0 sm:h-[52px]">
                </label>
                <p class="mt-4 text-sm text-ink-200">
                    Lebih praktis dari HP?
                    <a href="{{ route('aplikasi') }}" class="font-semibold text-white underline decoration-sobat-500 decoration-2 underline-offset-[3px] hover:decoration-white">Unduh aplikasi Android</a>
                </p>
            </div>

            <div class="hidden shrink-0 flex-col items-center gap-2.5 md:flex" aria-hidden="true">
                <x-logo-mark class="h-[162px] w-[198px]" kilau="#FFC83D" stiker />
                <span class="h-2 w-28 bg-ink-800"></span>
            </div>
        </div>
    </section>
@endsection

@section('content')
    @php
        $kategoriAda = $games->pluck('kategori')->filter()->unique()->sortBy(fn ($k) => array_search($k, \App\Enums\KategoriGame::cases(), true))->values();
        $kategoriAwal = in_array(request('kategori'), $kategoriAda->map->value->all(), true) ? request('kategori') : 'semua';
        $tabs = collect([['semua', 'Semua', $games->count()]])
            ->merge($kategoriAda->map(fn ($k) => [$k->value, $k->labelPendek(), $games->where('kategori', $k)->count()]));
        $teksCari = fn ($g) => mb_strtolower($g->nama_game.' '.$g->publisher.' '.$g->kategori?->label());
        $rupiah = fn ($angka) => 'Rp '.number_format((int) $angka, 0, ',', '.');
    @endphp

    <div x-data="{
             cari: '',
             kategori: @js($kategoriAwal),
             semua: @js($games->map(fn ($g) => ['teks' => $teksCari($g), 'kategori' => $g->kategori?->value])->values()),
             cocok(teks, kategori) {
                 return teks.includes(this.cari.toLowerCase().trim())
                     && (this.kategori === 'semua' || this.kategori === kategori)
             },
             get adaHasil() { return this.semua.some((g) => this.cocok(g.teks, g.kategori)) },
         }"
         @cari-game.window="cari = $event.detail">

        {{-- Diisi otomatis dari pesanan yang berhasil (lihat CatalogController). Disembunyikan saat sedang mencari. --}}
        @if ($populer->isNotEmpty())
            <section x-show="! cari.trim()" class="mb-11" aria-labelledby="sering-dibeli">
                <h2 id="sering-dibeli" class="judul-pixel text-[21px] sm:text-[26px]">Paling sering dibeli</h2>
                <ul class="-mx-4 mt-3 flex gap-2.5 overflow-x-auto px-4 pb-1 sm:mx-0 sm:mt-4 sm:grid sm:grid-cols-2 sm:gap-3 sm:overflow-visible sm:px-0 lg:grid-cols-3">
                    @foreach ($populer as $game)
                        <li class="w-[214px] shrink-0 sm:w-auto">
                            <a href="{{ route('catalog.show', $game) }}" class="flex items-center gap-3 rounded-[10px] border border-ink-200 bg-white p-2.5 transition hover:border-ink-900 sm:gap-3.5 sm:p-3">
                                <x-game-cover :game="$game" kecil class="slot h-12 w-12 shrink-0 sm:h-[60px] sm:w-[60px]" style="--takik: 5px" />
                                <span class="min-w-0">
                                    <span class="block truncate text-sm font-bold sm:text-[15px]">{{ $game->nama_game }}</span>
                                    <span class="mt-0.5 block text-xs text-ink-600 sm:text-[13px]">Mulai {{ $rupiah($game->harga_mulai) }}</span>
                                </span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif

        <section id="game" class="scroll-mt-24" aria-labelledby="judul-semua">
            <div class="flex flex-wrap items-center justify-between gap-x-4 gap-y-3">
                <h2 id="judul-semua" class="judul-pixel text-[21px] sm:text-[26px]">Semua game dan voucher</h2>

                @if ($kategoriAda->count() > 1)
                    <div class="-mx-4 flex gap-3 overflow-x-auto px-[18px] py-1 sm:mx-0 sm:flex-wrap sm:overflow-visible sm:px-0.5" role="group" aria-label="Filter kategori">
                        @foreach ($tabs as [$nilai, $label, $jumlah])
                            <button type="button" @click="kategori = @js($nilai)" :aria-pressed="String(kategori === @js($nilai))"
                                    :class="kategori === @js($nilai) ? 'bg-ink-900 text-white shadow-pixel' : 'bg-white text-ink-900 shadow-pixel-pudar hover:shadow-pixel'"
                                    class="m-0.5 shrink-0 px-3.5 py-2 text-sm font-semibold">
                                {{ $label }} <span class="font-medium opacity-75">{{ $jumlah }}</span>
                            </button>
                        @endforeach
                    </div>
                @endif
            </div>

            <ul class="mt-5 grid grid-cols-3 gap-x-3 gap-y-[18px] sm:mt-6 sm:grid-cols-4 sm:gap-x-5 sm:gap-y-6 md:grid-cols-5 lg:grid-cols-7">
                @forelse ($games as $game)
                    <li x-show="cocok(@js($teksCari($game)), @js($game->kategori?->value))">
                        <a href="{{ route('catalog.show', $game) }}" class="group block">
                            <x-game-cover :game="$game" class="slot aspect-square transition group-hover:-translate-y-0.5" style="--takik: 7px" />
                            <span class="mt-2 block text-[13px] font-bold leading-snug group-hover:underline group-hover:decoration-sobat-500 group-hover:decoration-2 group-hover:underline-offset-[3px] sm:mt-2.5 sm:text-sm">{{ $game->nama_game }}</span>
                            @if ($game->harga_mulai)
                                <span class="mt-0.5 block text-xs text-ink-600">Mulai {{ $rupiah($game->harga_mulai) }}</span>
                            @endif
                        </a>
                    </li>
                @empty
                    <li class="card col-span-full p-8 text-center text-ink-600">Belum ada produk yang dijual. Tambahkan lewat panel admin.</li>
                @endforelse
            </ul>

            <p x-show="! adaHasil" x-cloak class="card mt-6 p-8 text-center text-ink-600">
                <template x-if="cari">
                    <span>"<span class="font-semibold text-ink-900" x-text="cari"></span>" belum ada di kategori ini. Coba kata lain, atau pilih Semua.</span>
                </template>
                <template x-if="! cari">
                    <span>Belum ada produk di kategori ini.</span>
                </template>
            </p>
        </section>
    </div>
@endsection
