@props(['kilau' => '#1B1736', 'stiker' => false])
{{--
    Maskot Sobat Top Up: permata kuning yang mengedipkan mata, digambar sebagai pixel art (20 x 16 kotak).
    stiker=true menambah garis tepi putih, supaya tetap jelas di latar gelap.
--}}
<svg viewBox="{{ $stiker ? '0 0 22 18' : '1 1 20 16' }}" xmlns="http://www.w3.org/2000/svg" shape-rendering="crispEdges" aria-hidden="true" {{ $attributes }}>
    @if ($stiker)
    <path fill="#FFFFFF" d="M6 0h10v1h-10zM5 1h1v1h-1zM16 1h1v1h-1zM4 2h1v1h-1zM17 2h1v1h-1zM3 3h1v1h-1zM18 3h1v1h-1zM2 4h1v1h-1zM19 4h1v1h-1zM1 5h1v1h-1zM20 5h1v1h-1zM1 6h1v1h-1zM20 6h1v1h-1zM1 7h1v1h-1zM20 7h1v1h-1zM2 8h1v1h-1zM19 8h1v1h-1zM2 9h1v1h-1zM19 9h1v1h-1zM3 10h1v1h-1zM18 10h1v1h-1zM4 11h1v1h-1zM17 11h1v1h-1zM5 12h1v1h-1zM16 12h1v1h-1zM6 13h1v1h-1zM15 13h1v1h-1zM7 14h1v1h-1zM14 14h1v1h-1zM8 15h1v1h-1zM13 15h1v1h-1zM9 16h1v1h-1zM12 16h1v1h-1zM10 17h2v1h-2z"/>
    @endif
    <path fill="#1B1736" d="M6 1h10v1h-10zM5 2h1v1h-1zM16 2h1v1h-1zM4 3h1v1h-1zM17 3h1v1h-1zM3 4h1v1h-1zM18 4h1v1h-1zM2 5h18v1h-18zM2 6h1v1h-1zM19 6h1v1h-1zM2 7h1v1h-1zM7 7h2v1h-2zM13 7h2v1h-2zM19 7h1v1h-1zM3 8h1v1h-1zM7 8h2v1h-2zM12 8h1v1h-1zM15 8h1v1h-1zM18 8h1v1h-1zM3 9h1v1h-1zM18 9h1v1h-1zM4 10h1v1h-1zM8 10h1v1h-1zM13 10h1v1h-1zM17 10h1v1h-1zM5 11h1v1h-1zM9 11h4v1h-4zM16 11h1v1h-1zM6 12h1v1h-1zM15 12h1v1h-1zM7 13h1v1h-1zM14 13h1v1h-1zM8 14h1v1h-1zM13 14h1v1h-1zM9 15h1v1h-1zM12 15h1v1h-1zM10 16h2v1h-2z"/>
    <path fill="#FFFFFF" d="M6 2h1v1h-1z"/>
    <path fill="#FFE38A" d="M7 2h2v1h-2zM10 2h2v1h-2zM13 2h3v1h-3zM5 3h3v1h-3zM9 3h4v1h-4zM14 3h3v1h-3zM4 4h3v1h-3zM8 4h6v1h-6zM15 4h3v1h-3zM4 6h1v1h-1zM4 7h1v1h-1zM5 8h1v1h-1zM5 9h1v1h-1z"/>
    <path fill="#FFC83D" d="M9 2h1v1h-1zM12 2h1v1h-1zM8 3h1v1h-1zM13 3h1v1h-1zM7 4h1v1h-1zM14 4h1v1h-1zM3 6h1v1h-1zM5 6h11v1h-11zM3 7h1v1h-1zM5 7h2v1h-2zM9 7h4v1h-4zM15 7h1v1h-1zM4 8h1v1h-1zM6 8h1v1h-1zM9 8h3v1h-3zM13 8h2v1h-2zM4 9h1v1h-1zM6 9h9v1h-9zM5 10h3v1h-3zM9 10h4v1h-4zM14 10h1v1h-1zM6 11h3v1h-3zM13 11h1v1h-1zM7 12h5v1h-5zM8 13h4v1h-4zM9 14h2v1h-2zM10 15h1v1h-1z"/>
    <path fill="#F0AD12" d="M16 6h3v1h-3zM16 7h3v1h-3zM16 8h2v1h-2zM15 9h3v1h-3zM15 10h2v1h-2zM14 11h2v1h-2zM12 12h3v1h-3zM12 13h2v1h-2zM11 14h2v1h-2zM11 15h1v1h-1z"/>
    <path fill="{{ $kilau }}" d="M19 1h1v1h-1zM18 2h3v1h-3zM19 3h1v1h-1z"/>
</svg>
