@extends('layouts.admin')

@section('title', 'Dashboard')

@section('content')
    <h1 class="mb-5 text-2xl font-bold">Dashboard</h1>

    {{-- Kartu angka utama --}}
    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div class="rounded-lg bg-white p-5 shadow">
            <p class="text-sm text-gray-500">Omzet bulan ini</p>
            <x-rupiah :value="$bulanIni['omzet']" class="mt-1 block text-2xl font-bold" />
            <p class="mt-1 text-xs text-gray-500">
                Profit <x-rupiah :value="$bulanIni['profit']" class="font-semibold text-green-700" /> dari {{ $bulanIni['berhasil'] }} pesanan
            </p>
        </div>
        <div class="rounded-lg bg-white p-5 shadow">
            <p class="text-sm text-gray-500">Omzet hari ini</p>
            <x-rupiah :value="$hariIni['omzet']" class="mt-1 block text-2xl font-bold" />
            <p class="mt-1 text-xs text-gray-500">
                Profit <x-rupiah :value="$hariIni['profit']" class="font-semibold text-green-700" />
            </p>
        </div>
        <div class="rounded-lg bg-white p-5 shadow">
            <p class="text-sm text-gray-500">Transaksi masuk hari ini</p>
            <p class="mt-1 text-2xl font-bold">{{ $transaksiHariIni }}</p>
            <p class="mt-1 text-xs text-gray-500">{{ $perStatus['pending'] }} menunggu pembayaran</p>
        </div>
        <a href="{{ route('admin.transaksi.index', ['status_pembayaran' => 'paid', 'status_pesanan' => 'failed']) }}"
           @class([
               'block rounded-lg p-5 shadow transition hover:shadow-md',
               'bg-red-50 ring-1 ring-red-200' => $perluTindakan > 0,
               'bg-white' => $perluTindakan === 0,
           ])>
            <p class="text-sm text-gray-500">Perlu tindakan</p>
            <p @class(['mt-1 text-2xl font-bold', 'text-red-700' => $perluTindakan > 0])>{{ $perluTindakan }}</p>
            <p class="mt-1 text-xs text-gray-500">Sudah dibayar tapi gagal dikirim</p>
        </a>
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-3">
        {{-- Grafik omzet 7 hari: batang CSS sederhana, tanpa library tambahan --}}
        <div class="rounded-lg bg-white p-5 shadow lg:col-span-2">
            <h2 class="font-semibold">Omzet 7 hari terakhir</h2>
            @php($tertinggi = max(1, $omzetHarian->max()))
            <div class="mt-4 flex h-48 items-end gap-2">
                @foreach ($omzetHarian as $tanggal => $omzet)
                    <div class="flex h-full flex-1 flex-col items-center justify-end">
                        <span class="mb-1 text-[10px] text-gray-500 sm:text-xs">
                            {{ $omzet > 0 ? number_format($omzet / 1000, 0, ',', '.').'rb' : '' }}
                        </span>
                        <div class="w-full rounded-t bg-indigo-500"
                             style="height: {{ max(2, round($omzet / $tertinggi * 100)) }}%"
                             title="{{ \Illuminate\Support\Carbon::parse($tanggal)->translatedFormat('d M') }}: Rp {{ number_format($omzet, 0, ',', '.') }}"></div>
                    </div>
                @endforeach
            </div>
            <div class="mt-2 flex gap-2 border-t pt-2">
                @foreach ($omzetHarian as $tanggal => $omzet)
                    <span class="flex-1 text-center text-[10px] text-gray-500 sm:text-xs">
                        {{ \Illuminate\Support\Carbon::parse($tanggal)->format('d/m') }}
                    </span>
                @endforeach
            </div>
        </div>

        {{-- Status pesanan --}}
        <div class="rounded-lg bg-white p-5 shadow">
            <h2 class="font-semibold">Status pesanan</h2>
            <ul class="mt-4 space-y-3 text-sm">
                @foreach (\App\Enums\StatusPesanan::cases() as $status)
                    <li class="flex items-center justify-between">
                        <x-status-badge :status="$status" />
                        <a href="{{ route('admin.transaksi.index', ['status_pesanan' => $status->value]) }}" class="font-semibold hover:text-indigo-600">
                            {{ $perStatus[$status->value] }}
                        </a>
                    </li>
                @endforeach
            </ul>
            @if ($webhookBermasalah > 0)
                <a href="{{ route('admin.webhook-logs.index') }}" class="mt-5 block rounded bg-yellow-50 p-3 text-xs text-yellow-800 hover:bg-yellow-100">
                    {{ $webhookBermasalah }} webhook ditolak/bermasalah dalam 7 hari terakhir. Lihat log &rarr;
                </a>
            @endif
        </div>
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-3">
        {{-- Game terlaris --}}
        <div class="rounded-lg bg-white p-5 shadow">
            <h2 class="font-semibold">Game terlaris</h2>
            <ol class="mt-4 space-y-3 text-sm">
                @forelse ($gameTerlaris as $game)
                    <li class="flex items-center justify-between gap-2">
                        <span>{{ $loop->iteration }}. {{ $game->nama_game }}</span>
                        <span class="text-right text-gray-500">
                            {{ $game->jumlah }}x &middot; <x-rupiah :value="$game->omzet" class="font-semibold text-gray-900" />
                        </span>
                    </li>
                @empty
                    <li class="text-gray-500">Belum ada pesanan berhasil.</li>
                @endforelse
            </ol>
        </div>

        {{-- Transaksi terbaru --}}
        <div class="rounded-lg bg-white p-5 shadow lg:col-span-2">
            <div class="flex items-center justify-between">
                <h2 class="font-semibold">Transaksi terbaru</h2>
                <a href="{{ route('admin.transaksi.index') }}" class="text-sm text-indigo-600 hover:underline">Lihat semua</a>
            </div>
            <div class="mt-3 overflow-x-auto">
                <table class="w-full text-sm">
                    <tbody class="divide-y">
                        @forelse ($transaksiTerbaru as $trx)
                            <tr>
                                <td class="py-2 pr-3">
                                    <a href="{{ route('admin.transaksi.show', $trx) }}" class="font-mono text-xs text-indigo-600 hover:underline">{{ $trx->kode_transaksi }}</a>
                                    <p class="text-xs text-gray-500">{{ $trx->user->name }}</p>
                                </td>
                                <td class="py-2 pr-3">{{ $trx->produk->game->nama_game }}<br><span class="text-xs text-gray-500">{{ $trx->produk->nama_paket }}</span></td>
                                <td class="whitespace-nowrap py-2 pr-3"><x-rupiah :value="$trx->total_harga" /></td>
                                <td class="py-2 text-right"><x-status-badge :status="$trx->status_pesanan" /></td>
                            </tr>
                        @empty
                            <tr><td class="py-4 text-gray-500">Belum ada transaksi.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
