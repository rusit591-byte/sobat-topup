@props(['game', 'kecil' => false])

{{--
    Foto game. Urutannya: foto yang diunggah admin, lalu foto bawaan di public/img/game/{slug}.webp|jpg|png.
    Kalau keduanya belum ada, tampil bingkai kosong netral (bukan gambar pengganti),
    supaya jelas bahwa fotonya belum dipasang.
    Nama game selalu tertulis di sebelah foto, jadi fotonya cukup dekoratif (alt kosong).
--}}
<div {{ $attributes->merge(['class' => 'relative overflow-hidden bg-ink-100']) }}>
    @if ($game->gambar_url)
        <img src="{{ $game->gambar_url }}" alt="" loading="lazy" class="absolute inset-0 h-full w-full object-cover">
    @else
        <svg viewBox="0 0 24 24" @class(['absolute inset-0 m-auto text-ink-400', 'h-1/2 w-1/2' => $kecil, 'h-1/4 w-1/4' => ! $kecil]) fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <rect x="3" y="4" width="18" height="16" rx="2"/><circle cx="9" cy="10" r="2"/><path d="m21 17-5-5-9 8"/>
        </svg>
    @endif
</div>
