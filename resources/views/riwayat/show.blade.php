@extends('layouts.public')

@section('title', 'Transaksi '.$transaksi->kode_transaksi)

@section('content')
    <a href="{{ route('riwayat.index') }}" class="text-sm text-indigo-600 hover:underline">&larr; Riwayat</a>

    <div class="mt-3 rounded-lg bg-white p-6 shadow">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h1 class="text-xl font-bold">{{ $transaksi->kode_transaksi }}</h1>
            <div class="flex gap-2">
                <x-status-badge :status="$transaksi->status_pembayaran" />
                <x-status-badge :status="$transaksi->status_pesanan" />
            </div>
        </div>

        <dl class="mt-5 grid gap-x-6 gap-y-4 text-sm md:grid-cols-2">
            <div>
                <dt class="text-gray-500">Game</dt>
                <dd class="font-medium">{{ $transaksi->produk->game->nama_game }}</dd>
            </div>
            <div>
                <dt class="text-gray-500">Paket</dt>
                <dd class="font-medium">{{ $transaksi->produk->nama_paket }}</dd>
            </div>
            <div>
                <dt class="text-gray-500">Akun tujuan</dt>
                <dd class="font-medium">
                    {{ $transaksi->target_user_id }}@if ($transaksi->target_server_id) ({{ $transaksi->target_server_id }})@endif
                </dd>
            </div>
            <div>
                <dt class="text-gray-500">Metode pembayaran</dt>
                <dd class="font-medium">{{ \App\Enums\MetodeBayar::tryFrom($transaksi->metode_bayar)?->label() ?? $transaksi->metode_bayar }}</dd>
            </div>
            <div>
                <dt class="text-gray-500">Total bayar</dt>
                <dd class="font-medium">Rp {{ number_format($transaksi->total_harga, 0, ',', '.') }}</dd>
            </div>
            <div>
                <dt class="text-gray-500">Dibuat</dt>
                <dd class="font-medium">{{ $transaksi->created_at->format('d M Y H:i') }}</dd>
            </div>
            @if ($transaksi->paid_at)
                <div>
                    <dt class="text-gray-500">Dibayar</dt>
                    <dd class="font-medium">{{ $transaksi->paid_at->format('d M Y H:i') }}</dd>
                </div>
            @endif
            @if ($transaksi->serial_number)
                <div>
                    <dt class="text-gray-500">Serial number</dt>
                    <dd class="font-mono font-medium">{{ $transaksi->serial_number }}</dd>
                </div>
            @endif
        </dl>

        @php
            $menungguBayar = $transaksi->status_pembayaran === \App\Enums\StatusPembayaran::Pending;
            $sedangDiproses = $transaksi->status_pesanan === \App\Enums\StatusPesanan::Processing;
        @endphp

        @if ($menungguBayar)
            <p class="mt-5 rounded bg-yellow-50 p-3 text-sm text-yellow-800">
                Menunggu pembayaran. Status akan berubah otomatis setelah pembayaran terverifikasi.
            </p>
        @elseif ($sedangDiproses)
            <p class="mt-5 rounded bg-blue-50 p-3 text-sm text-blue-800">
                Pembayaran diterima. Top up sedang diproses otomatis.
            </p>
        @elseif ($transaksi->status_pesanan === \App\Enums\StatusPesanan::Success)
            <p class="mt-5 rounded bg-green-50 p-3 text-sm text-green-800">
                Top up berhasil dikirim ke akun tujuan.
            </p>
        @else
            <p class="mt-5 rounded bg-red-50 p-3 text-sm text-red-800">
                Transaksi tidak berhasil. Jika saldo kamu sudah terpotong, kirim catatan di bawah supaya admin bisa membantu.
            </p>
        @endif

        @if ($menungguBayar || $sedangDiproses)
            {{-- Muat ulang berkala supaya pembeli melihat status berubah tanpa klik apa pun. --}}
            <p class="mt-2 text-xs text-gray-500">Halaman ini diperbarui otomatis setiap 5 detik.</p>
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
    </div>

    {{-- Catatan / komplain ke admin --}}
    <div class="mt-6 rounded-lg bg-white p-6 shadow">
        <h2 class="mb-3 font-semibold">Catatan</h2>
        <ul class="space-y-3 text-sm">
            @forelse ($transaksi->catatanTransaksis as $catatan)
                <li @class([
                    'rounded-md p-3',
                    'bg-indigo-50' => $catatan->user->isAdmin(),
                    'bg-gray-50' => ! $catatan->user->isAdmin(),
                ])>
                    <p class="text-xs text-gray-500">
                        <span class="font-semibold text-gray-800">{{ $catatan->user->isAdmin() ? 'Admin Sobat Top Up' : $catatan->user->name }}</span>
                        &middot; {{ $catatan->created_at->format('d M Y H:i') }}
                    </p>
                    <p class="mt-1 whitespace-pre-line">{{ $catatan->isi_catatan }}</p>
                </li>
            @empty
                <li class="text-gray-500">Belum ada catatan. Ada kendala dengan pesanan ini? Tulis di bawah.</li>
            @endforelse
        </ul>

        <form method="POST" action="{{ route('catatan.store', $transaksi) }}" class="mt-4">
            @csrf
            <label for="isi_catatan" class="sr-only">Catatan</label>
            <textarea id="isi_catatan" name="isi_catatan" rows="3" required minlength="3" maxlength="1000"
                      placeholder="Mis. diamond belum masuk ke akun saya"
                      class="w-full rounded-md border-gray-300 text-sm">{{ old('isi_catatan') }}</textarea>
            <x-input-error :messages="$errors->get('isi_catatan')" class="mt-1" />
            <button type="submit" class="mt-2 rounded-md bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Kirim catatan</button>
        </form>
    </div>
@endsection
