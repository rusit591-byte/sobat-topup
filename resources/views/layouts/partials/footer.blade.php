<footer class="mt-16 border-t border-ink-200 bg-white">
    <div class="mx-auto grid max-w-6xl gap-8 px-4 py-10 sm:grid-cols-2 sm:px-6 lg:grid-cols-[2fr_1fr_1.6fr] lg:gap-10">
        <div class="max-w-sm">
            <x-logo />
            <p class="mt-3 text-sm leading-relaxed text-ink-600">
                Top up game dan voucher. Pesanan diproses otomatis setelah pembayaran terverifikasi, dan statusnya bisa dicek kapan saja.
            </p>
        </div>

        <div>
            <h2 class="text-sm font-bold">Bantuan</h2>
            <ul class="mt-3 space-y-2 text-sm text-ink-600">
                <li><a href="{{ route('pesanan.cari') }}" class="hover:text-ink-900">Cek pesanan</a></li>
                <li><a href="{{ route('riwayat.index') }}" class="hover:text-ink-900">Riwayat pesanan</a></li>
                <li><a href="{{ route('bantuan') }}" class="hover:text-ink-900">Bantuan &amp; FAQ</a></li>
                <li><a href="{{ route('aplikasi') }}" class="hover:text-ink-900">Aplikasi Android</a></li>
                @if (config('services.cs.whatsapp'))
                    <li><a href="https://wa.me/{{ config('services.cs.whatsapp') }}" target="_blank" rel="noopener" class="hover:text-ink-900">Hubungi CS lewat WhatsApp</a></li>
                @endif
            </ul>
        </div>

        <div>
            <h2 class="text-sm font-bold">Metode pembayaran</h2>
            <ul class="mt-3 flex flex-wrap gap-1.5 text-xs font-semibold text-ink-700">
                @foreach (\App\Enums\MetodeBayar::cases() as $metode)
                    <li class="rounded-md border border-ink-200 px-2 py-1">{{ $metode->labelPendek() }}</li>
                @endforeach
            </ul>
        </div>
    </div>

    <div class="border-t border-ink-100">
        <div class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-x-6 gap-y-2 px-4 py-5 text-xs text-ink-600 sm:px-6">
            <p>&copy; {{ date('Y') }} {{ config('app.name') }}. Nama dan merek game adalah milik pemiliknya masing-masing.</p>
            <p class="flex gap-4">
                <a href="{{ route('syarat') }}" class="hover:text-ink-900">Syarat &amp; Ketentuan</a>
                <a href="{{ route('privasi') }}" class="hover:text-ink-900">Kebijakan Privasi</a>
            </p>
        </div>
    </div>
</footer>
