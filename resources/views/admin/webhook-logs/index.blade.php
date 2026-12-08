@extends('layouts.admin')

@section('title', 'Log Webhook')

@section('content')
    <h1 class="mb-2 text-2xl font-bold">Log Webhook</h1>
    <p class="mb-5 text-sm text-gray-500">Semua kiriman dari payment gateway: yang diterima, ditolak, maupun duplikat.</p>

    <form method="GET" class="mb-4 flex flex-wrap gap-2">
        <select name="status_code" class="rounded-md border-gray-300 text-sm">
            <option value="">Semua kode HTTP</option>
            @foreach ($daftarKode as $kode)
                <option value="{{ $kode }}" @selected(request('status_code') == $kode)>{{ $kode }}</option>
            @endforeach
        </select>
        <input type="text" name="search" value="{{ request('search') }}" placeholder="Event ID / kode TRX" class="w-full max-w-xs rounded-md border-gray-300 text-sm">
        <button type="submit" class="rounded-md bg-gray-800 px-4 text-sm text-white">Filter</button>
    </form>

    <div class="mb-4 rounded-lg bg-white p-4 text-xs text-gray-600 shadow">
        <span class="font-semibold">Arti kode:</span>
        200 diterima &middot; 401 signature palsu &middot; 404 kode transaksi tidak ada &middot;
        409 konflik status (perlu dicek) &middot; 422 nominal/payload salah &middot; 500 error server
    </div>

    <div class="overflow-x-auto rounded-lg bg-white shadow">
        <table class="w-full min-w-[48rem] text-left text-sm">
            <thead class="bg-gray-50 text-xs uppercase text-gray-500">
                <tr>
                    <th class="px-4 py-3">Waktu</th>
                    <th class="px-4 py-3">Kode</th>
                    <th class="px-4 py-3">Transaksi</th>
                    <th class="px-4 py-3">Event ID</th>
                    <th class="px-4 py-3">Keterangan</th>
                </tr>
            </thead>
            <tbody class="divide-y">
                @forelse ($logs as $log)
                    <tr class="hover:bg-gray-50">
                        <td class="whitespace-nowrap px-4 py-3 text-xs text-gray-500">
                            <a href="{{ route('admin.webhook-logs.show', $log) }}" class="text-indigo-600 hover:underline">{{ $log->created_at->format('d M Y H:i:s') }}</a>
                        </td>
                        <td class="px-4 py-3">
                            <span @class([
                                'rounded px-1.5 py-0.5 font-mono text-xs',
                                'bg-green-100 text-green-800' => $log->status_code < 300,
                                'bg-red-100 text-red-800' => $log->status_code >= 300,
                            ])>{{ $log->status_code }}</span>
                        </td>
                        <td class="px-4 py-3 font-mono text-xs">
                            @if ($log->transaksi)
                                <a href="{{ route('admin.transaksi.show', $log->transaksi) }}" class="text-indigo-600 hover:underline">{{ $log->transaksi->kode_transaksi }}</a>
                            @else
                                <span class="text-gray-400">-</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 font-mono text-xs text-gray-500">{{ $log->event_id ?? '-' }}</td>
                        <td class="px-4 py-3">{{ $log->keterangan }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-4 py-6 text-center text-gray-500">Belum ada webhook masuk.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $logs->links() }}</div>
@endsection
