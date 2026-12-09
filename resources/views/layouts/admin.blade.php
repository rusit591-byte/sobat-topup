<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <title>@yield('title', 'Admin') - Admin {{ config('app.name') }}</title>
    @include('layouts.partials.head')
</head>
<body>
    @php
        $menu = [
            ['label' => 'Dashboard', 'route' => 'admin.dashboard', 'aktif' => 'admin.dashboard'],
            ['label' => 'Transaksi', 'route' => 'admin.transaksi.index', 'aktif' => 'admin.transaksi.*'],
            ['label' => 'Game', 'route' => 'admin.games.index', 'aktif' => 'admin.games.*'],
            ['label' => 'Produk', 'route' => 'admin.produks.index', 'aktif' => 'admin.produks.*'],
            ['label' => 'Log Webhook', 'route' => 'admin.webhook-logs.index', 'aktif' => 'admin.webhook-logs.*'],
        ];
    @endphp

    <header class="bg-ink-900 text-white">
        <div class="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-2 px-4 py-3">
            <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-2 rounded-lg">
                <x-logo gelap />
                <span class="rounded-md bg-sobat-500 px-1.5 py-0.5 text-xs font-extrabold text-ink-900">admin</span>
            </a>
            <div class="flex items-center gap-4 text-sm">
                <a href="{{ route('home') }}" class="text-ink-200 hover:text-white">Lihat toko</a>
                <span class="hidden text-ink-300 sm:inline">{{ auth()->user()->name }}</span>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="text-ink-200 hover:text-white">Keluar</button>
                </form>
            </div>
        </div>
        <nav class="mx-auto max-w-7xl overflow-x-auto px-4" aria-label="Menu admin">
            <ul class="flex gap-1 text-sm">
                @foreach ($menu as $item)
                    <li>
                        <a href="{{ route($item['route']) }}"
                           @class([
                               'block whitespace-nowrap rounded-t-lg px-3.5 py-2.5',
                               'bg-ink-50 font-bold text-ink-900' => request()->routeIs($item['aktif']),
                               'text-ink-200 hover:bg-ink-800 hover:text-white' => ! request()->routeIs($item['aktif']),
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
            <div class="mb-4 rounded-xl border border-emerald-200 bg-emerald-50 p-3 text-sm font-medium text-emerald-800">{{ session('status') }}</div>
        @endif
        @if (session('error'))
            <div class="mb-4 rounded-xl border border-rose-200 bg-rose-50 p-3 text-sm text-rose-800">{{ session('error') }}</div>
        @endif
        @if ($errors->any())
            <div class="mb-4 rounded-xl border border-rose-200 bg-rose-50 p-3 text-sm text-rose-800">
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
