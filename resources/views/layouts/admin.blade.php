<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Admin') - Admin {{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-gray-100 text-gray-900 antialiased">
    @php
        $menu = [
            ['label' => 'Dashboard', 'route' => 'admin.dashboard', 'aktif' => 'admin.dashboard'],
            ['label' => 'Transaksi', 'route' => 'admin.transaksi.index', 'aktif' => 'admin.transaksi.*'],
            ['label' => 'Game', 'route' => 'admin.games.index', 'aktif' => 'admin.games.*'],
            ['label' => 'Produk', 'route' => 'admin.produks.index', 'aktif' => 'admin.produks.*'],
            ['label' => 'Log Webhook', 'route' => 'admin.webhook-logs.index', 'aktif' => 'admin.webhook-logs.*'],
        ];
    @endphp

    <header class="bg-indigo-700 text-white">
        <div class="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-2 px-4 py-3">
            <a href="{{ route('admin.dashboard') }}" class="text-lg font-bold">
                Sobat Top Up <span class="ml-1 rounded bg-indigo-500 px-1.5 py-0.5 text-xs font-semibold">ADMIN</span>
            </a>
            <div class="flex items-center gap-4 text-sm">
                <a href="{{ route('home') }}" class="text-indigo-100 hover:text-white">Lihat situs</a>
                <span class="hidden text-indigo-200 sm:inline">{{ auth()->user()->name }}</span>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="text-indigo-100 hover:text-white">Keluar</button>
                </form>
            </div>
        </div>
        <nav class="mx-auto max-w-7xl overflow-x-auto px-4">
            <ul class="flex gap-1 text-sm">
                @foreach ($menu as $item)
                    <li>
                        <a href="{{ route($item['route']) }}"
                           @class([
                               'block whitespace-nowrap rounded-t-md px-3 py-2',
                               'bg-gray-100 font-semibold text-indigo-700' => request()->routeIs($item['aktif']),
                               'text-indigo-100 hover:bg-indigo-600' => ! request()->routeIs($item['aktif']),
                           ])>
                            {{ $item['label'] }}
                        </a>
                    </li>
                @endforeach
            </ul>
        </nav>
    </header>

    <main class="mx-auto max-w-7xl px-4 py-6">
        @if (session('status'))
            <div class="mb-4 rounded-md border border-green-200 bg-green-50 p-3 text-sm text-green-800">{{ session('status') }}</div>
        @endif
        @if (session('error'))
            <div class="mb-4 rounded-md border border-red-200 bg-red-50 p-3 text-sm text-red-800">{{ session('error') }}</div>
        @endif
        @if ($errors->any())
            <div class="mb-4 rounded-md border border-red-200 bg-red-50 p-3 text-sm text-red-800">
                <p class="font-semibold">Periksa lagi isian berikut:</p>
                <ul class="mt-1 list-inside list-disc">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @yield('content')
    </main>
</body>
</html>
