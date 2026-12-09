@extends('layouts.public')

@section('title', 'Riwayat pesanan')

@section('content')
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-2xl font-extrabold tracking-[-0.02em]">Riwayat pesanan</h1>
            <p class="mt-1 text-sm text-ink-600">Semua top up yang pernah kamu buat.</p>
        </div>

        <form method="GET" action="{{ route('riwayat.index') }}" class="flex w-full flex-wrap gap-2 sm:w-auto">
            <label class="min-w-0 flex-1 sm:w-56 sm:flex-none">
                <span class="sr-only">Cari pesanan</span>
                <input type="search" name="search" value="{{ request('search') }}" placeholder="Kode pesanan / ID akun" class="field py-2">
            </label>
            <label>
                <span class="sr-only">Status pembayaran</span>
                <select name="status_pembayaran" class="field py-2 pr-9">
                    <option value="">Semua status</option>
                    @foreach ($daftarStatus as $status)
                        <option value="{{ $status->value }}" @selected(request('status_pembayaran') === $status->value)>{{ $status->label() }}</option>
                    @endforeach
                </select>
            </label>
            <button type="submit" class="btn-ink btn-sm">Terapkan</button>
        </form>
    </div>

    <ul class="mt-6 space-y-3">
        @forelse ($transaksis as $t)
            @php
                // Tampilkan satu status yang paling penting bagi pembeli
                $statusUtama = $t->status_pembayaran === \App\Enums\StatusPembayaran::Paid ? $t->status_pesanan : $t->status_pembayaran;
            @endphp
            <li>
                <a href="{{ route('riwayat.show', $t) }}" class="card flex items-center gap-4 p-4 transition hover:border-ink-900">
                    <x-game-cover :game="$t->produk->game" kecil class="h-12 w-12 shrink-0 rounded-xl sm:h-14 sm:w-14" />
                    <div class="min-w-0 flex-1">
                        <p class="truncate font-bold">{{ $t->produk->game->nama_game }}</p>
                        <p class="truncate text-sm text-ink-600">{{ $t->produk->nama_paket }}</p>
                        <p class="mt-0.5 flex flex-wrap gap-x-3 text-xs text-ink-500">
                            <span class="font-mono">{{ $t->kode_transaksi }}</span>
                            <span>{{ $t->created_at->translatedFormat('d M Y, H:i') }}</span>
                        </p>
                    </div>
                    <div class="shrink-0 text-right">
                        <p class="font-bold">Rp {{ number_format($t->total_harga, 0, ',', '.') }}</p>
                        <x-status-badge :status="$statusUtama" class="mt-1" />
                    </div>
                </a>
            </li>
        @empty
            <li class="card flex flex-col items-center p-10 text-center">
                <x-logo-mark class="h-16 w-16" />
                @if (request()->hasAny(['search', 'status_pembayaran']))
                    <p class="mt-4 font-bold">Tidak ada pesanan yang cocok.</p>
                    <a href="{{ route('riwayat.index') }}" class="link mt-2 text-sm">Tampilkan semua pesanan</a>
                @else
                    <p class="mt-4 font-bold">Belum ada pesanan.</p>
                    <p class="mt-1 text-sm text-ink-600">Pesanan yang kamu buat akan muncul di sini.</p>
                    <a href="{{ route('home') }}#game" class="btn-sobat mt-5">Pilih game</a>
                @endif
            </li>
        @endforelse
    </ul>

    <div class="mt-6">{{ $transaksis->links() }}</div>
@endsection
