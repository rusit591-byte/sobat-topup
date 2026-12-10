{{-- Layout halaman masuk / daftar / lupa kata sandi --}}
<!DOCTYPE html>
<html lang="id">
<head>
    <title>{{ config('app.name') }}</title>
    @include('layouts.partials.head')
</head>
<body>
    @include('layouts.partials.pita-uji-coba')
    <div class="flex min-h-screen flex-col items-center px-4 py-10 sm:justify-center">
        <a href="{{ route('home') }}" class="rounded-lg">
            <x-logo />
        </a>

        <div class="card mt-8 w-full max-w-md p-6 sm:p-8">
            {{ $slot }}
        </div>

        <a href="{{ route('home') }}" class="mt-6 text-sm text-ink-600 hover:text-ink-900">Kembali ke toko</a>
    </div>
</body>
</html>
