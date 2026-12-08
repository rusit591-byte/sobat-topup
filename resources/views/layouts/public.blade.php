<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', config('app.name')) - {{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-gray-100 text-gray-900 antialiased">
    <nav class="bg-white shadow">
        <div class="mx-auto flex max-w-6xl items-center justify-between px-4 py-3">
            <a href="{{ route('home') }}" class="text-lg font-bold text-indigo-600">Sobat Top Up</a>

            <div class="flex items-center gap-4 text-sm">
                @auth
                    @if (auth()->user()->isAdmin())
                        <a href="{{ route('admin.dashboard') }}" class="font-semibold text-indigo-600 hover:underline">Panel Admin</a>
                    @endif
                    <a href="{{ route('riwayat.index') }}" class="hover:text-indigo-600">Riwayat</a>
                    <a href="{{ route('profile.edit') }}" class="hover:text-indigo-600">{{ auth()->user()->name }}</a>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="text-red-600 hover:underline">Keluar</button>
                    </form>
                @else
                    <a href="{{ route('login') }}" class="hover:text-indigo-600">Masuk</a>
                    <a href="{{ route('register') }}" class="rounded bg-indigo-600 px-3 py-1.5 text-white hover:bg-indigo-700">Daftar</a>
                @endauth
            </div>
        </div>
    </nav>

    <main class="mx-auto max-w-6xl px-4 py-8">
        @if (session('status'))
            <div class="mb-4 rounded bg-green-100 p-3 text-sm text-green-800">{{ session('status') }}</div>
        @endif

        @yield('content')
    </main>
</body>
</html>
