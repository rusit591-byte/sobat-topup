{{-- Layout halaman akun (profil) bawaan Breeze, disamakan dengan tampilan toko --}}
<!DOCTYPE html>
<html lang="id">
<head>
    <title>Akun saya - {{ config('app.name') }}</title>
    @include('layouts.partials.head')
</head>
<body class="flex min-h-screen flex-col">
    @include('layouts.partials.pita-uji-coba')
    @include('layouts.partials.header')

    <main class="mx-auto w-full max-w-6xl flex-1 px-4 py-8 sm:px-6">
        @isset($header)
            <div class="mb-6">{{ $header }}</div>
        @endisset

        {{ $slot }}
    </main>

    @include('layouts.partials.footer')
</body>
</html>
