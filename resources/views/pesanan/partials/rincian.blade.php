{{-- Rincian pesanan (kolom kanan). $publik = true menyamarkan email. --}}
<aside class="card p-5 sm:p-6 lg:sticky lg:top-24" aria-labelledby="rincian">
    <h2 id="rincian" class="text-lg font-extrabold tracking-[-0.02em]">Rincian</h2>
    <dl class="mt-4 space-y-3 text-sm">
        <div class="flex justify-between gap-4">
            <dt class="text-ink-500">{{ $transaksi->isVoucher() ? 'Dikirim sebagai' : 'Akun tujuan' }}</dt>
            <dd class="break-all text-right font-semibold">{{ $transaksi->tujuan_tampil }}</dd>
        </div>
        <div class="flex justify-between gap-4">
            <dt class="text-ink-500">Pembayaran</dt>
            <dd class="text-right font-semibold">{{ \App\Enums\MetodeBayar::tryFrom($transaksi->metode_bayar)?->label() ?? $transaksi->metode_bayar }}</dd>
        </div>
        @if ($transaksi->email_kontak)
            <div class="flex justify-between gap-4">
                <dt class="text-ink-500">Bukti dikirim ke</dt>
                <dd class="break-all text-right font-semibold">{{ ($publik ?? false) ? $transaksi->email_samaran : $transaksi->email_kontak }}</dd>
            </div>
        @endif
        <div class="flex justify-between gap-4">
            <dt class="text-ink-500">Dibuat</dt>
            <dd class="text-right font-semibold">{{ $transaksi->created_at->format('d M Y, H:i') }}</dd>
        </div>
        @if ($transaksi->paid_at)
            <div class="flex justify-between gap-4">
                <dt class="text-ink-500">Dibayar</dt>
                <dd class="text-right font-semibold">{{ $transaksi->paid_at->format('d M Y, H:i') }}</dd>
            </div>
        @endif
        @if ($transaksi->serial_number && ! $transaksi->isVoucher())
            <div class="flex justify-between gap-4">
                <dt class="text-ink-500">Serial number</dt>
                <dd class="break-all text-right font-mono font-semibold">{{ $transaksi->serial_number }}</dd>
            </div>
        @endif
    </dl>
    <div class="mt-4 flex items-baseline justify-between gap-4 border-t border-dashed border-ink-300 pt-4">
        <span class="text-sm font-semibold">Total bayar</span>
        <span class="text-2xl font-extrabold tracking-[-0.03em]">Rp {{ number_format($transaksi->total_harga, 0, ',', '.') }}</span>
    </div>

    @if ($transaksi->produk->game->is_active)
        <a href="{{ route('catalog.show', $transaksi->produk->game) }}" class="btn-ink mt-5 w-full">{{ $transaksi->isVoucher() ? 'Beli lagi' : 'Top up lagi' }}</a>
    @endif
</aside>
