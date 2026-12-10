@extends('layouts.public')

@section('title', 'Top up game sat-set')

@section('hero')
    <section class="overflow-hidden bg-ink-900 text-white">
        <div class="mx-auto grid max-w-6xl items-center gap-10 px-4 py-12 sm:px-6 md:grid-cols-[1.35fr_1fr] md:py-16">
            <div>
                <h1 class="text-[2.5rem] font-extrabold leading-[1.02] tracking-[-0.04em] sm:text-6xl">
                    Top up game, <span class="whitespace-nowrap">sat-set.</span>
                </h1>
                <p class="mt-5 max-w-lg text-base leading-relaxed text-ink-200 sm:text-lg">
                    Diamond dan UC langsung masuk ke akun game-mu. Kode voucher Steam Wallet atau Roblox langsung dikirim ke email.
                    Bayar pakai QRIS, e-wallet, virtual account, atau di gerai retail.
                </p>
                <div class="mt-8 flex flex-wrap gap-3">
                    <a href="#game" class="btn-sobat px-6">Mulai top up</a>
                    @auth
                        <a href="{{ route('riwayat.index') }}" class="btn px-6 text-white ring-1 ring-inset ring-white/30 hover:bg-white/10">Lihat pesananku</a>
                    @else
                        <a href="{{ route('pesanan.cari') }}" class="btn px-6 text-white ring-1 ring-inset ring-white/30 hover:bg-white/10">Cek pesanan</a>
                    @endauth
                </div>
                <ul class="mt-10 grid gap-3 text-sm text-ink-200 sm:grid-cols-3">
                    @foreach (['Tanpa daftar akun', 'Diproses otomatis setelah bayar', 'Status bisa dicek kapan saja'] as $poin)
                        <li class="flex items-start gap-2">
                            <svg viewBox="0 0 20 20" class="mt-0.5 h-4 w-4 shrink-0 text-sobat-500" aria-hidden="true"><path fill="currentColor" d="M8.2 14.6 3.8 10.2l1.4-1.4 3 3 6.6-6.6 1.4 1.4z"/></svg>
                            {{ $poin }}
                        </li>
                    @endforeach
                </ul>
            </div>

            {{-- Maskot: si permata yang mengedipkan mata --}}
            <div class="relative mx-auto hidden w-full max-w-xs md:block" aria-hidden="true">
                <div class="absolute -top-2 left-0 rounded-2xl rounded-bl-sm bg-white px-4 py-3 text-sm font-bold text-ink-900 shadow-arcade">
                    Mau top up apa hari ini, sob?
                </div>
                <x-logo-mark class="mx-auto mt-12 w-64 rotate-[-8deg]" kilau="#FFC83D" stiker />
            </div>
        </div>
    </section>
@endsection

@section('content')
    @php
        $jumlahVoucher = $games->filter->isVoucher()->count();
        $jumlahGame = $games->count() - $jumlahVoucher;
        $kategoriAda = $games->pluck('kategori')->unique()->sortBy(fn ($k) => array_search($k, \App\Enums\KategoriGame::cases(), true))->values();
        $kategoriAwal = in_array(request('kategori'), $kategoriAda->map->value->all(), true) ? request('kategori') : 'semua';
        $teksCari = fn ($g) => mb_strtolower($g->nama_game.' '.$g->publisher.' '.$g->kategori?->label());
    @endphp

    <section id="game" class="scroll-mt-24"
             x-data="{
                 cari: '',
                 kategori: @js($kategoriAwal),
                 semua: @js($games->map(fn ($g) => ['teks' => $teksCari($g), 'kategori' => $g->kategori?->value])->values()),
                 cocok(teks, kategori) {
                     return teks.includes(this.cari.toLowerCase().trim())
                         && (this.kategori === 'semua' || this.kategori === kategori)
                 },
                 get adaHasil() { return this.semua.some((g) => this.cocok(g.teks, g.kategori)) },
             }">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <h2 class="text-2xl font-extrabold tracking-[-0.02em]">Mau top up apa?</h2>
                <p class="mt-1 text-sm text-ink-600">
                    {{ $jumlahGame }} game{{ $jumlahVoucher ? " dan {$jumlahVoucher} voucher" : '' }} siap dibeli.
                </p>
            </div>
            <label class="relative w-full sm:w-72">
                <span class="sr-only">Cari game atau voucher</span>
                <svg viewBox="0 0 20 20" class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-ink-400" aria-hidden="true"><path fill="currentColor" d="M8.5 3a5.5 5.5 0 0 1 4.38 8.83l4.15 4.14-1.06 1.06-4.14-4.15A5.5 5.5 0 1 1 8.5 3Zm0 1.5a4 4 0 1 0 0 8 4 4 0 0 0 0-8Z"/></svg>
                <input type="search" x-model="cari" placeholder="Cari mis. Mobile Legends, Steam" class="field py-2.5 pl-10">
            </label>
        </div>

        @if ($kategoriAda->count() > 1)
            <div class="-mx-4 mt-5 flex gap-2 overflow-x-auto px-4 pb-1 sm:mx-0 sm:px-0" role="group" aria-label="Filter kategori">
                @foreach (collect([['semua', 'Semua']])->merge($kategoriAda->map(fn ($k) => [$k->value, $k->labelPendek()])) as [$nilai, $label])
                    <button type="button" @click="kategori = @js($nilai)" :aria-pressed="kategori === @js($nilai)"
                            :class="kategori === @js($nilai) ? 'border-ink-900 bg-ink-900 text-white' : 'border-ink-200 bg-white text-ink-700 hover:border-ink-900'"
                            class="shrink-0 rounded-full border-2 px-4 py-1.5 text-sm font-bold transition">
                        {{ $label }}
                    </button>
                @endforeach
            </div>
        @endif

        <ul class="mt-5 grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-4">
            @forelse ($games as $game)
                <li x-show="cocok(@js($teksCari($game)), @js($game->kategori?->value))">
                    <a href="{{ route('catalog.show', $game) }}"
                       class="card group block h-full overflow-hidden transition hover:-translate-y-0.5 hover:border-ink-900 hover:shadow-arcade">
                        <x-game-cover :game="$game" class="aspect-[4/3]" />
                        <div class="p-3.5 sm:p-4">
                            <h3 class="font-bold leading-snug">{{ $game->nama_game }}</h3>
                            <p class="text-xs text-ink-500">{{ $game->isVoucher() ? 'Voucher' : $game->publisher }}</p>
                            @if ($game->harga_mulai)
                                <p class="mt-2 text-sm text-ink-600">
                                    Mulai <span class="font-bold text-ink-900">Rp {{ number_format($game->harga_mulai, 0, ',', '.') }}</span>
                                </p>
                            @endif
                        </div>
                    </a>
                </li>
            @empty
                <li class="col-span-full card p-8 text-center text-ink-600">Belum ada produk yang dijual. Tambahkan lewat panel admin.</li>
            @endforelse
        </ul>

        <p x-show="! adaHasil" x-cloak class="card mt-6 p-8 text-center text-ink-600">
            <template x-if="cari">
                <span>"<span class="font-semibold text-ink-900" x-text="cari"></span>" belum tersedia di kategori ini. Coba kata kunci lain atau pilih Semua.</span>
            </template>
            <template x-if="! cari">
                <span>Belum ada produk di kategori ini.</span>
            </template>
        </p>
    </section>

    <section class="mt-16" aria-labelledby="cara-top-up">
        <h2 id="cara-top-up" class="text-2xl font-extrabold tracking-[-0.02em]">Cara top up</h2>
        <ol class="mt-6 grid gap-4 md:grid-cols-3">
            @foreach ([
                ['Pilih game atau voucher', 'Untuk top up game, isi ID dan server dengan benar. Voucher tidak butuh ID akun.'],
                ['Pilih nominal, lalu bayar', 'Isi email untuk bukti pesanan, lalu bayar lewat QRIS, e-wallet, virtual account, atau gerai retail.'],
                ['Terkirim otomatis', 'Begitu pembayaran terverifikasi, item masuk ke akunmu, atau kode voucher dikirim ke email.'],
            ] as [$judul, $isi])
                <li class="card flex gap-4 p-5">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full border-2 border-ink-900 bg-sobat-500 font-extrabold">{{ $loop->iteration }}</span>
                    <div>
                        <h3 class="font-bold">{{ $judul }}</h3>
                        <p class="mt-1 text-sm leading-relaxed text-ink-600">{{ $isi }}</p>
                    </div>
                </li>
            @endforeach
        </ol>
    </section>
@endsection
