@extends('layouts.public')

@section('title', 'Top up game sat-set')

@section('hero')
    <section class="overflow-hidden bg-ink-900 text-white">
        <div class="mx-auto grid max-w-6xl items-center gap-10 px-4 py-12 sm:px-6 md:grid-cols-[1.35fr_1fr] md:py-16">
            <div>
                <h1 class="text-[2.5rem] font-extrabold leading-[1.02] tracking-[-0.04em] sm:text-6xl">
                    Top up game, sat-set.
                </h1>
                <p class="mt-5 max-w-lg text-base leading-relaxed text-ink-200 sm:text-lg">
                    Diamond, UC, dan voucher langsung dikirim ke akunmu begitu pembayaran terverifikasi.
                    Bayar pakai QRIS, e-wallet, virtual account, atau di gerai retail.
                </p>
                <div class="mt-8 flex flex-wrap gap-3">
                    <a href="#game" class="btn-sobat px-6">Pilih game</a>
                    @auth
                        <a href="{{ route('riwayat.index') }}" class="btn px-6 text-white ring-1 ring-inset ring-white/30 hover:bg-white/10">Lihat pesananku</a>
                    @endauth
                </div>
                <ul class="mt-10 grid gap-3 text-sm text-ink-200 sm:grid-cols-3">
                    @foreach (['Diproses otomatis setelah bayar', 'Status pesanan bisa dipantau', 'Bantuan admin di tiap pesanan'] as $poin)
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
    <section id="game" class="scroll-mt-24"
             x-data="{
                 cari: '',
                 semua: @js($games->map(fn ($g) => mb_strtolower($g->nama_game.' '.$g->publisher))->values()),
                 cocok(teks) { return teks.includes(this.cari.toLowerCase().trim()) },
                 get adaHasil() { return this.semua.some((teks) => this.cocok(teks)) },
             }">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <h2 class="text-2xl font-extrabold tracking-[-0.02em]">Pilih game</h2>
                <p class="mt-1 text-sm text-ink-600">{{ $games->count() }} game siap di-top up.</p>
            </div>
            <label class="relative w-full sm:w-72">
                <span class="sr-only">Cari game</span>
                <svg viewBox="0 0 20 20" class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-ink-400" aria-hidden="true"><path fill="currentColor" d="M8.5 3a5.5 5.5 0 0 1 4.38 8.83l4.15 4.14-1.06 1.06-4.14-4.15A5.5 5.5 0 1 1 8.5 3Zm0 1.5a4 4 0 1 0 0 8 4 4 0 0 0 0-8Z"/></svg>
                <input type="search" x-model="cari" placeholder="Cari game, mis. Mobile Legends" class="field py-2.5 pl-10">
            </label>
        </div>

        <ul class="mt-6 grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-4">
            @forelse ($games as $game)
                <li x-show="cocok(@js(mb_strtolower($game->nama_game.' '.$game->publisher)))">
                    <a href="{{ route('catalog.show', $game) }}"
                       class="card group block h-full overflow-hidden transition hover:-translate-y-0.5 hover:border-ink-900 hover:shadow-arcade">
                        <x-game-cover :game="$game" class="aspect-[4/3]" />
                        <div class="p-3.5 sm:p-4">
                            <h3 class="font-bold leading-snug">{{ $game->nama_game }}</h3>
                            @if ($game->publisher)
                                <p class="text-xs text-ink-500">{{ $game->publisher }}</p>
                            @endif
                            @if ($game->harga_mulai)
                                <p class="mt-2 text-sm text-ink-600">
                                    Mulai <span class="font-bold text-ink-900">Rp {{ number_format($game->harga_mulai, 0, ',', '.') }}</span>
                                </p>
                            @endif
                        </div>
                    </a>
                </li>
            @empty
                <li class="col-span-full card p-8 text-center text-ink-600">Belum ada game yang dijual. Tambahkan lewat panel admin.</li>
            @endforelse
        </ul>

        <p x-show="! adaHasil" x-cloak class="card mt-6 p-8 text-center text-ink-600">
            Game "<span class="font-semibold text-ink-900" x-text="cari"></span>" belum tersedia. Coba kata kunci lain.
        </p>
    </section>

    <section class="mt-16" aria-labelledby="cara-top-up">
        <h2 id="cara-top-up" class="text-2xl font-extrabold tracking-[-0.02em]">Cara top up</h2>
        <ol class="mt-6 grid gap-4 md:grid-cols-3">
            @foreach ([
                ['Pilih game, isi ID akun', 'Pastikan ID dan server sudah benar supaya item masuk ke akun yang tepat.'],
                ['Pilih nominal, lalu bayar', 'Bayar lewat QRIS, e-wallet, virtual account, atau gerai retail.'],
                ['Item masuk otomatis', 'Begitu pembayaran terverifikasi, pesanan langsung dikirim. Pantau statusnya di Riwayat.'],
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
