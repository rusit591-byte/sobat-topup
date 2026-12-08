@extends('layouts.public')

@section('title', 'Riwayat Transaksi')

@section('content')
    <h1 class="mb-4 text-2xl font-bold">Riwayat Transaksi</h1>

    <form method="GET" action="{{ route('riwayat.index') }}" class="mb-4 flex flex-wrap gap-2">
        <input type="text" name="search" value="{{ request('search') }}"
               placeholder="Cari kode / ID akun" class="rounded border-gray-300 text-sm">

        <select name="status_pembayaran" class="rounded border-gray-300 text-sm">
            <option value="">Semua status bayar</option>
            @foreach ($daftarStatus as $status)
                <option value="{{ $status->value }}" @selected(request('status_pembayaran') === $status->value)>
                    {{ $status->label() }}
                </option>
            @endforeach
        </select>

        <button type="submit" class="rounded bg-gray-800 px-4 py-1.5 text-sm text-white">Filter</button>
    </form>

    <div class="overflow-x-auto rounded-lg bg-white shadow">
        <table class="min-w-full divide-y divide-gray-200 text-sm">
            <thead class="bg-gray-50 text-left text-xs uppercase text-gray-500">
                <tr>
                    <th class="px-4 py-3">Kode</th>
                    <th class="px-4 py-3">Game / Paket</th>
                    <th class="px-4 py-3">Akun tujuan</th>
                    <th class="px-4 py-3">Total</th>
                    <th class="px-4 py-3">Pembayaran</th>
                    <th class="px-4 py-3">Pesanan</th>
                    <th class="px-4 py-3">Tanggal</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse ($transaksis as $t)
                    <tr>
                        <td class="px-4 py-3">
                            <a href="{{ route('riwayat.show', $t) }}" class="font-medium text-indigo-600 hover:underline">
                                {{ $t->kode_transaksi }}
                            </a>
                        </td>
                        <td class="px-4 py-3">
                            {{ $t->produk->game->nama_game }}<br>
                            <span class="text-gray-500">{{ $t->produk->nama_paket }}</span>
                        </td>
                        <td class="px-4 py-3">
                            {{ $t->target_user_id }}@if ($t->target_server_id) ({{ $t->target_server_id }})@endif
                        </td>
                        <td class="px-4 py-3">Rp {{ number_format($t->total_harga, 0, ',', '.') }}</td>
                        <td class="px-4 py-3"><x-status-badge :status="$t->status_pembayaran" /></td>
                        <td class="px-4 py-3"><x-status-badge :status="$t->status_pesanan" /></td>
                        <td class="px-4 py-3 text-gray-500">{{ $t->created_at->format('d M Y H:i') }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="px-4 py-8 text-center text-gray-500">Belum ada transaksi.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $transaksis->links() }}</div>
@endsection
