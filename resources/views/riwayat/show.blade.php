@extends('layouts.public')

@section('title', 'Transaksi '.$transaksi->kode_transaksi)

@section('content')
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
    @endphp

    <a href="{{ route('riwayat.index') }}" class="text-sm text-ink-500 hover:text-ink-900">Riwayat pesanan</a>

    <div class="mt-2 grid gap-6 lg:grid-cols-[minmax(0,1fr)_340px] lg:items-start">
        <div class="min-w-0 space-y-6">
            <section class="card p-5 sm:p-6">
                <div class="flex items-start gap-4">
                    <x-game-cover :game="$transaksi->produk->game" kecil class="h-14 w-14 shrink-0 rounded-xl ring-2 ring-ink-900" />
                    <div class="min-w-0 flex-1">
                        <h1 class="text-xl font-extrabold tracking-[-0.02em]">{{ $transaksi->produk->nama_paket }}</h1>
                        <p class="text-sm text-ink-600">{{ $transaksi->produk->game->nama_game }}</p>
                        <p class="mt-1 font-mono text-xs text-ink-500">{{ $transaksi->kode_transaksi }}</p>
                    </div>
                    <x-status-badge :status="$bayar === \App\Enums\StatusPembayaran::Paid ? $pesanan : $bayar" class="hidden shrink-0 sm:inline-block" />
                </div>

                {{-- Pelacak status --}}
                <ol class="mt-6 grid grid-cols-4 gap-2" aria-label="Status pesanan">
                    @foreach ($langkah as $i => $nama)
                        @php
                            $sudah = $i < $selesai;
                            $macet = $gagal && $i === $selesai;
                        @endphp
                        <li class="text-center">
                            <span @class([
                                'block h-1.5 rounded-full',
                                'bg-ink-900' => $sudah,
                                'bg-rose-500' => $macet,
                                'bg-ink-200' => ! $sudah && ! $macet,
                            ])></span>
                            <span @class([
                                'mt-2 block text-[11px] leading-tight sm:text-xs',
                                'font-bold text-ink-900' => $sudah,
                                'font-bold text-rose-700' => $macet,
                                'text-ink-400' => ! $sudah && ! $macet,
                            ])>{{ $macet ? ($menungguBayar ? $nama : 'Gagal') : $nama }}</span>
                        </li>
                    @endforeach
                </ol>

                @if ($menungguBayar)
                    <div class="mt-6 rounded-xl bg-sobat-50 p-4 text-sm text-sobat-900 ring-1 ring-inset ring-sobat-300">
                        <p class="font-bold">Menunggu pembayaran lewat {{ $metode }}.</p>
                        <p class="mt-1">Status akan berubah otomatis setelah pembayaran terverifikasi.</p>
                    </div>
                @elseif ($sedangDiproses)
                    <div class="mt-6 rounded-xl bg-sky-50 p-4 text-sm text-sky-900 ring-1 ring-inset ring-sky-200">
                        <p class="font-bold">Pembayaran diterima.</p>
                        <p class="mt-1">Top up sedang diproses otomatis. Biasanya hanya butuh beberapa saat.</p>
                    </div>
                @elseif ($berhasil)
                    <div class="mt-6 rounded-xl bg-emerald-50 p-4 text-sm text-emerald-900 ring-1 ring-inset ring-emerald-200">
                        <p class="font-bold">Top up berhasil dikirim ke akun tujuan.</p>
                        <p class="mt-1">Buka game-mu untuk mengecek. Simpan serial number di bawah sebagai bukti.</p>
                    </div>
                @else
                    <div class="mt-6 rounded-xl bg-rose-50 p-4 text-sm text-rose-900 ring-1 ring-inset ring-rose-200">
                        <p class="font-bold">Transaksi tidak berhasil.</p>
                        <p class="mt-1">Jika saldo kamu sudah terpotong, kirim catatan di bawah supaya admin bisa membantu.</p>
                    </div>
                @endif

                @if ($menungguBayar || $sedangDiproses)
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

            {{-- Catatan / komplain ke admin --}}
            <section class="card p-5 sm:p-6" aria-labelledby="judul-catatan">
                <h2 id="judul-catatan" class="text-lg font-extrabold tracking-[-0.02em]">Catatan</h2>
                <ul class="mt-4 space-y-3 text-sm">
                    @forelse ($transaksi->catatanTransaksis as $catatan)
                        <li @class([
                            'rounded-xl p-3.5',
                            'bg-sobat-50 ring-1 ring-inset ring-sobat-200' => $catatan->user->isAdmin(),
                            'bg-ink-50' => ! $catatan->user->isAdmin(),
                        ])>
                            <p class="flex flex-wrap gap-x-2 text-xs text-ink-500">
                                <span class="font-bold text-ink-800">{{ $catatan->user->isAdmin() ? 'Admin Sobat Top Up' : $catatan->user->name }}</span>
                                <span>{{ $catatan->created_at->format('d M Y, H:i') }}</span>
                            </p>
                            <p class="mt-1 whitespace-pre-line">{{ $catatan->isi_catatan }}</p>
                        </li>
                    @empty
                        <li class="text-ink-500">Belum ada catatan. Ada kendala dengan pesanan ini? Tulis di bawah.</li>
                    @endforelse
                </ul>

                <form method="POST" action="{{ route('catatan.store', $transaksi) }}" class="mt-4">
                    @csrf
                    <label for="isi_catatan" class="sr-only">Catatan</label>
                    <textarea id="isi_catatan" name="isi_catatan" rows="3" required minlength="3" maxlength="1000"
                              placeholder="Mis. diamond belum masuk ke akun saya" class="field">{{ old('isi_catatan') }}</textarea>
                    <x-input-error :messages="$errors->get('isi_catatan')" class="mt-1.5" />
                    <button type="submit" class="btn-ink btn-sm mt-3">Kirim catatan</button>
                </form>
            </section>
        </div>

        <aside class="card p-5 sm:p-6 lg:sticky lg:top-24" aria-labelledby="rincian">
            <h2 id="rincian" class="text-lg font-extrabold tracking-[-0.02em]">Rincian</h2>
            <dl class="mt-4 space-y-3 text-sm">
                <div class="flex justify-between gap-4">
                    <dt class="text-ink-500">Akun tujuan</dt>
                    <dd class="break-all text-right font-semibold">{{ $transaksi->target_user_id }}@if ($transaksi->target_server_id) ({{ $transaksi->target_server_id }})@endif</dd>
                </div>
                <div class="flex justify-between gap-4">
                    <dt class="text-ink-500">Pembayaran</dt>
                    <dd class="text-right font-semibold">{{ $metode }}</dd>
                </div>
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
                @if ($transaksi->serial_number)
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
                <a href="{{ route('catalog.show', $transaksi->produk->game) }}" class="btn-ink mt-5 w-full">Top up lagi</a>
            @endif
        </aside>
    </div>
@endsection
