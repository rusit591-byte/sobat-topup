@extends('layouts.admin')

@section('title', 'Transaksi')

@section('content')
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-2xl font-bold">Transaksi</h1>
        <a href="{{ route('admin.transaksi.export-pdf', request()->query()) }}"
           class="rounded-md bg-gray-800 px-4 py-2 text-sm font-semibold text-white hover:bg-gray-900">
            Export PDF (sesuai filter)
        </a>
    </div>

    {{-- Filter: memakai scopeFilter() di model Transaksi --}}
    <form method="GET" class="mb-4 grid gap-3 rounded-lg bg-white p-4 shadow sm:grid-cols-2 lg:grid-cols-6">
        <div class="lg:col-span-2">
            <label class="text-xs text-gray-500">Cari</label>
            <input type="text" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Kode TRX / ID akun / ref bayar"
                   class="mt-1 w-full rounded-md border-gray-300 text-sm">
        </div>
        <div>
            <label class="text-xs text-gray-500">Pembayaran</label>
            <select name="status_pembayaran" class="mt-1 w-full rounded-md border-gray-300 text-sm">
                <option value="">Semua</option>
                @foreach (\App\Enums\StatusPembayaran::cases() as $s)
                    <option value="{{ $s->value }}" @selected(($filters['status_pembayaran'] ?? '') === $s->value)>{{ $s->label() }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="text-xs text-gray-500">Pesanan</label>
            <select name="status_pesanan" class="mt-1 w-full rounded-md border-gray-300 text-sm">
                <option value="">Semua</option>
                @foreach (\App\Enums\StatusPesanan::cases() as $s)
                    <option value="{{ $s->value }}" @selected(($filters['status_pesanan'] ?? '') === $s->value)>{{ $s->label() }}</option>
                @endforeach
            </select>
        </div>
        <div class="lg:col-span-2">
            <label class="text-xs text-gray-500">Game</label>
            <select name="game_id" class="mt-1 w-full rounded-md border-gray-300 text-sm">
                <option value="">Semua game</option>
                @foreach ($games as $g)
                    <option value="{{ $g->id }}" @selected(($filters['game_id'] ?? '') == $g->id)>{{ $g->nama_game }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="text-xs text-gray-500">Dari tanggal</label>
            <input type="date" name="dari" value="{{ $filters['dari'] ?? '' }}" class="mt-1 w-full rounded-md border-gray-300 text-sm">
        </div>
        <div>
            <label class="text-xs text-gray-500">Sampai tanggal</label>
            <input type="date" name="sampai" value="{{ $filters['sampai'] ?? '' }}" class="mt-1 w-full rounded-md border-gray-300 text-sm">
        </div>
        <div class="flex items-end gap-2 sm:col-span-2 lg:col-span-4">
            <button type="submit" class="rounded-md bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Terapkan filter</button>
            <a href="{{ route('admin.transaksi.index') }}" class="rounded-md px-4 py-2 text-sm text-gray-600 hover:bg-gray-100">Reset</a>
        </div>
    </form>

    {{-- Ringkasan sesuai filter --}}
    <div class="mb-4 grid gap-3 text-sm sm:grid-cols-4">
        <div class="rounded-lg bg-white p-3 shadow"><span class="text-gray-500">Jumlah transaksi</span><p class="text-lg font-bold">{{ $ringkasan['jumlah'] }}</p></div>
        <div class="rounded-lg bg-white p-3 shadow"><span class="text-gray-500">Pesanan berhasil</span><p class="text-lg font-bold">{{ $ringkasan['berhasil'] }}</p></div>
        <div class="rounded-lg bg-white p-3 shadow"><span class="text-gray-500">Omzet</span><x-rupiah :value="$ringkasan['omzet']" class="block text-lg font-bold" /></div>
        <div class="rounded-lg bg-white p-3 shadow"><span class="text-gray-500">Profit</span><x-rupiah :value="$ringkasan['profit']" class="block text-lg font-bold text-green-700" /></div>
    </div>

    <div class="overflow-x-auto rounded-lg bg-white shadow">
        <table class="w-full min-w-[48rem] text-left text-sm">
            <thead class="bg-gray-50 text-xs uppercase text-gray-500">
                <tr>
                    <th class="px-4 py-3">Kode</th>
                    <th class="px-4 py-3">Pembeli</th>
                    <th class="px-4 py-3">Produk</th>
                    <th class="px-4 py-3">Akun tujuan</th>
                    <th class="px-4 py-3 text-right">Total</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3">Dibuat</th>
                </tr>
            </thead>
            <tbody class="divide-y">
                @forelse ($transaksis as $trx)
                    <tr class="hover:bg-gray-50">
                        <td class="px-4 py-3">
                            <a href="{{ route('admin.transaksi.show', $trx) }}" class="whitespace-nowrap font-mono text-xs font-semibold text-indigo-600 hover:underline">{{ $trx->kode_transaksi }}</a>
                        </td>
                        <td class="px-4 py-3">{{ $trx->user->name }}</td>
                        <td class="px-4 py-3">{{ $trx->produk->game->nama_game }}<br><span class="text-xs text-gray-500">{{ $trx->produk->nama_paket }}</span></td>
                        <td class="px-4 py-3 font-mono text-xs">{{ $trx->target_user_id }}@if ($trx->target_server_id) ({{ $trx->target_server_id }})@endif</td>
                        <td class="whitespace-nowrap px-4 py-3 text-right"><x-rupiah :value="$trx->total_harga" /></td>
                        <td class="space-y-1 px-4 py-3">
                            <x-status-badge :status="$trx->status_pembayaran" />
                            <x-status-badge :status="$trx->status_pesanan" />
                        </td>
                        <td class="whitespace-nowrap px-4 py-3 text-xs text-gray-500">{{ $trx->created_at->format('d M Y H:i') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-4 py-6 text-center text-gray-500">Tidak ada transaksi yang cocok dengan filter.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $transaksis->links() }}</div>
@endsection
