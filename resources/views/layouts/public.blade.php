<!DOCTYPE html>
<html lang="id">
<head>
    <title>@hasSection('title')@yield('title') - @endif{{ config('app.name') }}</title>
    @include('layouts.partials.head')
</head>
<body class="flex min-h-screen flex-col">
    <a href="#konten" class="sr-only focus:not-sr-only focus:absolute focus:left-4 focus:top-4 focus:z-50 focus:rounded-lg focus:bg-white focus:px-4 focus:py-2">Langsung ke konten</a>

    @include('layouts.partials.pita-uji-coba')
    @include('layouts.partials.header')

    {{-- Pita lebar penuh (hero beranda / banner game) --}}
    @yield('hero')

    <main id="konten" class="mx-auto w-full max-w-6xl flex-1 px-4 py-8 sm:px-6">
        @if (session('status'))
            <div class="mb-6 rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm font-medium text-emerald-800" role="status">{{ session('status') }}</div>
        @endif

        @yield('content')
    </main>

    @include('layouts.partials.footer')
</body>
</html>
