@extends('layouts.admin')

@section('title', 'Detail Webhook')

@section('content')
    <a href="{{ route('admin.webhook-logs.index') }}" class="text-sm text-indigo-600 hover:underline">&larr; Log webhook</a>
    <h1 class="mb-5 mt-2 text-2xl font-bold">Detail webhook #{{ $log->id }}</h1>

    <div class="grid gap-6 lg:grid-cols-3">
        <dl class="space-y-3 rounded-lg bg-white p-5 text-sm shadow">
            <div><dt class="text-gray-500">Waktu diterima</dt><dd class="font-medium">{{ $log->created_at->format('d M Y H:i:s') }}</dd></div>
            <div><dt class="text-gray-500">Kode HTTP dibalas</dt><dd class="font-mono font-semibold">{{ $log->status_code }}</dd></div>
            <div><dt class="text-gray-500">Keterangan</dt><dd>{{ $log->keterangan }}</dd></div>
            <div><dt class="text-gray-500">Event ID</dt><dd class="break-all font-mono text-xs">{{ $log->event_id ?? '-' }}</dd></div>
            <div><dt class="text-gray-500">Sumber</dt><dd>{{ $log->source }}</dd></div>
            <div>
                <dt class="text-gray-500">Transaksi</dt>
                <dd>
                    @if ($log->transaksi)
                        <a href="{{ route('admin.transaksi.show', $log->transaksi) }}" class="font-mono text-indigo-600 hover:underline">{{ $log->transaksi->kode_transaksi }}</a>
                    @else
                        -
                    @endif
                </dd>
            </div>
        </dl>

        <div class="rounded-lg bg-white p-5 shadow lg:col-span-2">
            <h2 class="mb-3 font-semibold">Payload (isi kiriman)</h2>
            {{-- {{ }} meng-escape isi payload, jadi payload berisi HTML/script tetap aman ditampilkan --}}
            <pre class="overflow-x-auto rounded bg-gray-900 p-4 text-xs leading-relaxed text-green-200">{{ $payloadRapi }}</pre>
        </div>
    </div>
@endsection
