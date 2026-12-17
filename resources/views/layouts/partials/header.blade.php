<header class="sticky top-0 z-30 border-b border-ink-200 bg-white/95 backdrop-blur">
    <div class="mx-auto flex h-16 max-w-6xl items-center justify-between gap-2 px-4 sm:gap-3 sm:px-6">
        <a href="{{ route('home') }}" class="shrink-0" aria-label="Sobat Top Up, ke beranda">
            <x-logo />
        </a>

        <nav class="flex items-center gap-0.5 whitespace-nowrap text-sm sm:gap-1" aria-label="Navigasi utama">
            {{-- Di HP tautan ini ada di beranda (di bawah kolom cari), supaya header tidak penuh --}}
            <a href="{{ route('aplikasi') }}" @class(['btn-ghost btn-sm hidden md:inline-flex', 'bg-ink-100 text-ink-900' => request()->routeIs('aplikasi')])>Aplikasi</a>
            <a href="{{ route('pesanan.cari') }}" @class(['btn-ghost btn-sm px-2.5 sm:px-3.5', 'bg-ink-100 text-ink-900' => request()->routeIs('pesanan.*')])>Cek pesanan</a>
            @auth
                @if (auth()->user()->isAdmin())
                    <a href="{{ route('admin.dashboard') }}" class="btn-ghost btn-sm hidden sm:inline-flex">Panel admin</a>
                @endif
                <a href="{{ route('riwayat.index') }}" @class(['btn-ghost btn-sm hidden sm:inline-flex', 'bg-ink-100 text-ink-900' => request()->routeIs('riwayat.*')])>Riwayat</a>

                <div x-data="{ buka: false }" class="relative" @keydown.escape="buka = false">
                    <button type="button" @click="buka = ! buka" :aria-expanded="buka"
                            class="ml-1.5 mr-0.5 flex h-9 w-9 items-center justify-center bg-sobat-500 font-pixel text-base font-bold text-ink-900 shadow-pixel"
                            aria-label="Menu akun">
                        {{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}
                    </button>
                    <div x-show="buka" x-cloak @click.outside="buka = false" x-transition.opacity
                         class="absolute right-0 mt-2 w-56 overflow-hidden rounded-[10px] border border-ink-200 bg-white text-sm shadow-lg">
                        <div class="border-b border-ink-100 px-4 py-3">
                            <p class="truncate font-semibold">{{ auth()->user()->name }}</p>
                            <p class="truncate text-xs text-ink-500">{{ auth()->user()->email }}</p>
                        </div>
                        @if (auth()->user()->isAdmin())
                            <a href="{{ route('admin.dashboard') }}" class="block px-4 py-2.5 hover:bg-ink-50 sm:hidden">Panel admin</a>
                        @endif
                        <a href="{{ route('riwayat.index') }}" class="block px-4 py-2.5 hover:bg-ink-50">Riwayat pesanan</a>
                        <a href="{{ route('profile.edit') }}" class="block px-4 py-2.5 hover:bg-ink-50">Akun saya</a>
                        <form method="POST" action="{{ route('logout') }}" class="border-t border-ink-100">
                            @csrf
                            <button type="submit" class="block w-full px-4 py-2.5 text-left font-semibold text-rose-700 hover:bg-rose-50">Keluar</button>
                        </form>
                    </div>
                </div>
            @else
                <a href="{{ route('login') }}" class="btn-ghost btn-sm px-2.5 sm:px-3.5">Masuk</a>
                <a href="{{ route('register') }}" class="btn-ink btn-sm hidden sm:inline-flex">Daftar</a>
            @endauth
        </nav>
    </div>
</header>
