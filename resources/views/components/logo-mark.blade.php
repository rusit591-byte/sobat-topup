@props(['kilau' => '#1B1736', 'stiker' => false])
{{-- Maskot Sobat Top Up: permata kuning yang mengedipkan mata --}}
<svg viewBox="0 0 64 64" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" {{ $attributes }}>
@if ($stiker)
    {{-- garis tepi putih ala stiker, supaya maskot tetap jelas di latar gelap --}}
    <path d="M17 13H47L59 27L32 58L5 27Z" fill="#FFFFFF" stroke="#FFFFFF" stroke-width="10" stroke-linejoin="round"/>
@endif
<path d="M17 13H47L59 27L32 58L5 27Z" fill="#FFC83D"/>
<path d="M17 13H47L59 27H5Z" fill="#FFE38A"/>
<path d="M24 13L20 27M40 13L44 27" stroke="#1B1736" stroke-width="2.4" stroke-linecap="round"/>
<path d="M17 13H47L59 27L32 58L5 27Z" fill="none" stroke="#1B1736" stroke-width="4.5" stroke-linejoin="round"/>
<path d="M5 27H59" stroke="#1B1736" stroke-width="3" stroke-linecap="round"/>
<circle cx="25" cy="34.5" r="2.7" fill="#1B1736"/>
<path d="M36.6 35.4Q40 31.6 43.4 35.4" fill="none" stroke="#1B1736" stroke-width="3" stroke-linecap="round"/>
<path d="M26 41.5Q32 47 38 41.5" fill="none" stroke="#1B1736" stroke-width="3.2" stroke-linecap="round"/>
<path d="M55 2.5L56.6 7.4L61.5 9L56.6 10.6L55 15.5L53.4 10.6L48.5 9L53.4 7.4Z" fill="{{ $kilau }}"/>
</svg>
