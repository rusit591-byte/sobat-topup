{{--
    Kartu status pesanan: dipakai di Riwayat (login) dan Cek Pesanan (tamu). Butuh $transaksi.
    $kodeTerbuka = true -> kode voucher tampil utuh (pemilik akun, atau tamu yang sudah konfirmasi email).
--}}
@php
    $bayar = $transaksi->status_pembayaran;
    $pesanan = $transaksi->status_pesanan;
    $menungguBayar = $bayar === \App\Enums\StatusPembayaran::Pending;
    $sedangDiproses = $pesanan === \App\Enums\StatusPesanan::Processing;
    $berhasil = $pesanan === \App\Enums\StatusPesanan::Success;
    $gagal = ! $menungguBayar && ! $sedangDiproses && ! $berhasil;

    // Pelacak langkah: berapa langkah yang sudah selesai (0-4)
    $selesai = match (true) {
        $berhasil => 4,
        $sedangDiproses => 2,
        $bayar === \App\Enums\StatusPembayaran::Paid => 2, // dibayar tapi gagal dikirim
        default => 1,
    };
    $langkah = ['Pesanan dibuat', 'Pembayaran diterima', 'Sedang dikirim', 'Selesai'];
    $metode = \App\Enums\MetodeBayar::tryFrom($transaksi->metode_bayar)?->label() ?? $transaksi->metode_bayar;
    $voucher = $transaksi->isVoucher();
    $kodeTerbuka = $kodeTerbuka ?? false;
@endphp
@inject('midtrans', 'App\Services\MidtransService')
<section class="card p-5 sm:p-6">
    <div class="flex items-start gap-4">
        <x-game-cover :game="$transaksi->produk->game" kecil class="slot h-14 w-14 shrink-0" style="--takik: 5px" />
        <div class="min-w-0 flex-1">
            <h1 class="font-pixel text-2xl font-bold leading-tight">{{ $transaksi->produk->nama_paket }}</h1>
            <p class="text-sm text-ink-600">{{ $transaksi->produk->game->nama_game }}</p>
            <p class="mt-1 font-mono text-xs text-ink-500">{{ $transaksi->kode_transaksi }}</p>
        </div>
        <x-status-badge :status="$bayar === \App\Enums\StatusPembayaran::Paid ? $pesanan : $bayar" class="hidden shrink-0 sm:inline-block" />
    </div>

    {{-- Pelacak status: bar bergaya loading game (hiasan), keterangannya di daftar di bawahnya --}}
    <div class="m-0.5 mt-6 grid grid-cols-4 gap-1 bg-white p-1 shadow-pixel" aria-hidden="true">
        @foreach ($langkah as $i => $nama)
            <span @class([
                'h-3',
                'bg-sobat-500' => $i < $selesai,
                'bg-rose-500' => $gagal && $i === $selesai,
                'bg-ink-100' => $i >= $selesai && ! ($gagal && $i === $selesai),
            ])></span>
        @endforeach
    </div>
    <ol class="mt-2.5 grid grid-cols-4 gap-1 px-1.5" aria-label="Status pesanan">
        @foreach ($langkah as $i => $nama)
            @php
                $sudah = $i < $selesai;
                $macet = $gagal && $i === $selesai;
            @endphp
            <li @class([
                'text-center text-[11px] leading-tight sm:text-xs',
                'font-bold text-ink-900' => $sudah,
                'font-bold text-rose-700' => $macet,
                'text-ink-500' => ! $sudah && ! $macet,
            ])>
                {{ $macet ? ($menungguBayar ? $nama : 'Gagal') : $nama }}
                <span class="sr-only">{{ $sudah ? '(selesai)' : ($macet ? '' : '(belum)') }}</span>
            </li>
        @endforeach
    </ol>

    @if ($menungguBayar)
        <div class="mt-6 rounded-lg bg-sobat-50 p-4 text-sm text-sobat-900 ring-1 ring-inset ring-sobat-300">
            <p class="font-bold">Menunggu pembayaran lewat {{ $metode }}.</p>
            @if ($midtrans->aktif())
                <p class="mt-1">
                    {{ $transaksi->payment_url
                        ? 'Lanjutkan di halaman pembayaran. Status di sini berubah otomatis setelah kamu membayar.'
                        : 'Buka halaman pembayaran untuk melihat kode QR atau nomor pembayaranmu.' }}
                    @if (in_array($transaksi->metode_bayar, ['dana', 'ovo'], true))
                        Pembayaran {{ $metode }} memakai QRIS: scan kodenya dari aplikasi {{ $metode }}.
                    @endif
                </p>
                <form method="POST" action="{{ route('pesanan.bayar', $transaksi) }}" class="mt-3">
                    @csrf
                    <button type="submit" class="btn-sobat btn-sm">Bayar sekarang</button>
                </form>
            @else
                <p class="mt-1">Status akan berubah otomatis setelah pembayaran terverifikasi.</p>
            @endif
            @error('bayar')
                <p class="field-error">{{ $message }}</p>
            @enderror
        </div>
    @elseif ($sedangDiproses)
        <div class="mt-6 rounded-lg bg-sky-50 p-4 text-sm text-sky-900 ring-1 ring-inset ring-sky-200">
            <p class="font-bold">Pembayaran diterima.</p>
            <p class="mt-1">{{ $voucher ? 'Kode voucher sedang disiapkan otomatis.' : 'Top up sedang diproses otomatis.' }} Biasanya hanya butuh beberapa saat.</p>
        </div>
    @elseif ($berhasil && $voucher)
        <div class="mt-6 rounded-lg bg-emerald-50 p-4 text-sm text-emerald-900 ring-1 ring-inset ring-emerald-200">
            <p class="font-bold">Kode voucher siap dipakai.</p>

            @if (! $transaksi->kode_voucher)
                <p class="mt-1">Kode voucher sedang dikirim admin. Cek lagi sebentar, atau hubungi admin dengan kode pesanan.</p>
            @elseif ($kodeTerbuka)
                <div class="mt-3 flex flex-wrap items-center gap-3" x-data="{ tersalin: false }">
                    <code class="break-all rounded-lg bg-white px-3 py-2 font-mono text-lg font-bold tracking-wide text-ink-900 ring-1 ring-ink-900">{{ $transaksi->kode_voucher }}</code>
                    <button type="button" class="btn-ink btn-sm"
                            @click="navigator.clipboard.writeText(@js($transaksi->kode_voucher)); tersalin = true; setTimeout(() => tersalin = false, 2000)"
                            x-text="tersalin ? 'Tersalin' : 'Salin kode'">Salin kode</button>
                </div>
                <p class="mt-3">Jaga kode ini seperti uang tunai. Jangan bagikan ke siapa pun, termasuk orang yang mengaku admin.</p>
                @if ($transaksi->produk->game->cara_pakai)
                    <p class="mt-3"><span class="font-bold">Cara pakai:</span> {{ $transaksi->produk->game->cara_pakai }}</p>
                @endif
            @else
                <p class="mt-1">Kode sudah dikirim ke {{ $transaksi->email_samaran }}. Untuk melihatnya di sini, ketik email yang kamu pakai saat membeli.</p>
                <p class="mt-3 font-mono text-lg font-bold tracking-wide text-ink-900">{{ $transaksi->kode_voucher_samaran }}</p>
                <form method="POST" action="{{ route('pesanan.buka-kode', $transaksi) }}" class="mt-3 flex flex-wrap gap-2">
                    @csrf
                    <label for="email_konfirmasi" class="sr-only">Email pembeli</label>
                    <input id="email_konfirmasi" name="email_konfirmasi" type="email" required autocomplete="email"
                           value="{{ old('email_konfirmasi') }}" placeholder="nama@email.com" class="field min-w-0 flex-1 bg-white py-2">
                    <button type="submit" class="btn-ink btn-sm">Tampilkan kode</button>
                </form>
                @error('email_konfirmasi')
                    <p class="field-error">{{ $message }}</p>
                @enderror
            @endif
        </div>
    @elseif ($berhasil)
        <div class="mt-6 rounded-lg bg-emerald-50 p-4 text-sm text-emerald-900 ring-1 ring-inset ring-emerald-200">
            <p class="font-bold">Top up berhasil dikirim ke akun tujuan.</p>
            <p class="mt-1">Buka game-mu untuk mengecek. Simpan serial number di bawah sebagai bukti.</p>
        </div>
    @else
        <div class="mt-6 rounded-lg bg-rose-50 p-4 text-sm text-rose-900 ring-1 ring-inset ring-rose-200">
            <p class="font-bold">Transaksi tidak berhasil.</p>
            <p class="mt-1">Jika saldo kamu sudah terpotong, kirim catatan di bawah supaya admin bisa membantu.</p>
        </div>
    @endif

    @if (($menungguBayar || $sedangDiproses) && ! $errors->has('bayar'))
        {{-- Muat ulang berkala supaya pembeli melihat status berubah tanpa klik apa pun. --}}
        <p class="mt-2 text-xs text-ink-500">Halaman ini diperbarui otomatis setiap 5 detik.</p>
        <script>
            // Jangan muat ulang saat pembeli sedang menulis catatan (isinya bisa hilang).
            setInterval(() => {
                const catatan = document.getElementById('isi_catatan');
                const sedangMenulis = catatan && (catatan.value.trim() !== '' || document.activeElement === catatan);
                if (! sedangMenulis) {
                    window.location.reload();
                }
            }, 5000);
        </script>
    @endif
</section>
