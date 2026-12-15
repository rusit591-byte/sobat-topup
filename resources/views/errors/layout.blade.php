{{--
    Tampilan semua halaman error. Sengaja berdiri sendiri (tanpa header, sesi, atau database),
    supaya tetap bisa tampil walaupun bagian lain website sedang bermasalah.
--}}
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#1B1736">
    <meta name="robots" content="noindex">
    @stack('meta')
    <title>@yield('title') - {{ config('app.name') }}</title>
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="48x48">
    @vite(['resources/css/app.css'])
</head>
<body class="flex min-h-screen flex-col bg-ink-50">
    <header class="border-b border-ink-200 bg-white">
        <div class="mx-auto flex h-16 max-w-6xl items-center px-4 sm:px-6">
            <a href="{{ url('/') }}" aria-label="Sobat Top Up, ke beranda"><x-logo /></a>
        </div>
    </header>

    <main class="flex flex-1 items-center justify-center px-4 py-12 sm:px-6">
        <div class="w-full max-w-md text-center">
            <x-logo-mark class="mx-auto h-[82px] w-[100px]" />
            <p class="mt-5 font-pixel text-6xl font-bold leading-none text-ink-900 sm:text-7xl" aria-hidden="true">@yield('code')</p>
            <h1 class="mt-4 text-2xl font-extrabold">@yield('title')</h1>
            <p class="mt-2 leading-relaxed text-ink-700">@yield('message')</p>

            <div class="mt-7 flex flex-wrap items-center justify-center gap-x-5 gap-y-3">
                @section('actions')
                    <a href="{{ url('/') }}" class="btn-sobat">Ke beranda</a>
                    <a href="{{ url('/cek-pesanan') }}" class="link text-sm">Cek pesanan</a>
                @show
            </div>
        </div>
    </main>

    <footer class="border-t border-ink-200 bg-white">
        <p class="mx-auto max-w-6xl px-4 py-5 text-xs text-ink-600 sm:px-6">&copy; {{ date('Y') }} {{ config('app.name') }}</p>
    </footer>
</body>
</html>
