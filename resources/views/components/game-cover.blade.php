@props(['game', 'kecil' => false])

{{--
    Sampul game. Kalau admin sudah mengunggah gambar, gambar itu yang tampil.
    Kalau belum, dibuat sampul tipografi otomatis (warna dipilih dari id game).
--}}
@php
    $palet = ['#3B2CB8', '#0F766E', '#B4235A', '#1D4ED8', '#9A3412', '#047857', '#6D28D9', '#334155', '#2C2750'];
    $warna = $palet[($game->id ?? crc32($game->slug)) % count($palet)];
    $inisial = collect(preg_split('/[\s:\-]+/', $game->nama_game))
        ->filter()
        ->take(2)
        ->map(fn ($kata) => mb_strtoupper(mb_substr($kata, 0, 1)))
        ->implode('');
@endphp

<div {{ $attributes->merge(['class' => 'relative overflow-hidden']) }} style="background-color: {{ $warna }}">
    @if ($game->gambar_url)
        <img src="{{ $game->gambar_url }}" alt="{{ $game->nama_game }}" loading="lazy" class="absolute inset-0 h-full w-full object-cover">
    @else
        @if ($game->isVoucher())
            {{-- voucher: siluet tiket bertakik, supaya beda dari game --}}
            <svg viewBox="0 0 64 64" aria-hidden="true" class="absolute -bottom-[12%] -right-[20%] h-[85%] w-[85%] rotate-[-14deg] text-white/15">
                <path d="M10 14H54a4 4 0 0 1 4 4v9a5 5 0 0 0 0 10v9a4 4 0 0 1-4 4H10a4 4 0 0 1-4-4v-9a5 5 0 0 0 0-10v-9a4 4 0 0 1 4-4Z" fill="currentColor"/>
            </svg>
        @else
            {{-- siluet permata besar sebagai motif --}}
            <svg viewBox="0 0 64 64" aria-hidden="true" class="absolute -bottom-[18%] -right-[22%] h-[85%] w-[85%] rotate-[-14deg] text-white/15">
                <path d="M17 13H47L59 27L32 58L5 27Z" fill="currentColor"/>
            </svg>
        @endif
        @if ($kecil)
            <span class="absolute inset-0 flex items-center justify-center text-lg font-extrabold tracking-tight text-white" aria-hidden="true">{{ $inisial }}</span>
        @else
            <span class="absolute inset-x-3 bottom-3 text-lg font-extrabold leading-tight tracking-[-0.02em] text-white sm:text-xl" aria-hidden="true">{{ $game->nama_game }}</span>
        @endif
    @endif
</div>
