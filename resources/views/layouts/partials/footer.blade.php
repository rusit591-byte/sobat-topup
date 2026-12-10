<footer class="mt-16 border-t border-ink-200 bg-white">
    <div class="mx-auto grid max-w-6xl gap-8 px-4 py-10 sm:grid-cols-2 sm:px-6 lg:grid-cols-[2fr_1fr_1.5fr]">
        <div class="max-w-sm">
            <x-logo />
            <p class="mt-3 text-sm leading-relaxed text-ink-600">
                Top up game sat-set. Pesanan diproses otomatis begitu pembayaranmu terverifikasi, dan statusnya bisa kamu pantau kapan saja.
            </p>
        </div>

        <div>
            <h2 class="text-sm font-bold">Belanja</h2>
            <ul class="mt-3 space-y-2 text-sm text-ink-600">
                <li><a href="{{ route('home') }}#game" class="hover:text-ink-900">Semua game</a></li>
                <li><a href="{{ route('pesanan.cari') }}" class="hover:text-ink-900">Cek pesanan</a></li>
                <li><a href="{{ route('riwayat.index') }}" class="hover:text-ink-900">Riwayat pesanan</a></li>
                <li><a href="{{ route('profile.edit') }}" class="hover:text-ink-900">Akun saya</a></li>
                @if (config('services.cs.whatsapp'))
                    <li><a href="https://wa.me/{{ config('services.cs.whatsapp') }}" target="_blank" rel="noopener" class="hover:text-ink-900">Hubungi CS (WhatsApp)</a></li>
                @endif
            </ul>
        </div>

        <div>
            <h2 class="text-sm font-bold">Bayar pakai</h2>
            <ul class="mt-3 flex flex-wrap gap-2 text-xs font-semibold text-ink-700">
                @foreach (array_keys(\App\Enums\MetodeBayar::perGrup()) as $grup)
                    <li class="rounded-lg border border-ink-200 px-2.5 py-1.5">{{ $grup }}</li>
                @endforeach
            </ul>
        </div>
    </div>

    <div class="border-t border-ink-100">
        <p class="mx-auto max-w-6xl px-4 py-5 text-xs text-ink-500 sm:px-6">
            &copy; {{ date('Y') }} {{ config('app.name') }}. Nama dan merek game adalah milik pemiliknya masing-masing.
        </p>
    </div>
</footer>
