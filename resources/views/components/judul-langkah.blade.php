@props(['nomor'])
{{-- Judul langkah di halaman beli: nomor dalam kotak pixel kuning + judul berhuruf pixel. --}}
<h2 {{ $attributes->merge(['class' => 'flex items-center gap-3 font-pixel text-xl font-semibold leading-tight sm:gap-3.5 sm:text-[22px]']) }}>
    <span class="m-0.5 flex h-7 w-7 shrink-0 items-center justify-center bg-sobat-500 text-base font-bold shadow-pixel sm:h-8 sm:w-8 sm:text-[17px]">{{ $nomor }}</span>
    <span>{{ $slot }}</span>
</h2>
