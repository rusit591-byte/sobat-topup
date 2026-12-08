<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan Transaksi - {{ config('app.name') }}</title>
    {{-- DomPDF tidak bisa membaca Tailwind/Vite -> pakai CSS biasa di sini --}}
    <style>
        * { font-family: DejaVu Sans, sans-serif; }
        body { font-size: 9px; color: #111827; margin: 0; }
        h1 { font-size: 16px; margin: 0 0 2px; }
        .muted { color: #6b7280; }
        .ringkasan { width: 100%; margin: 12px 0; border-collapse: collapse; }
        .ringkasan td { border: 1px solid #e5e7eb; padding: 6px 8px; width: 20%; }
        .ringkasan .angka { font-size: 12px; font-weight: bold; }
        table.data { width: 100%; border-collapse: collapse; }
        table.data th { background: #4338ca; color: #fff; text-align: left; padding: 5px; font-size: 8px; text-transform: uppercase; }
        table.data td { border-bottom: 1px solid #e5e7eb; padding: 4px 5px; vertical-align: top; }
        table.data tr:nth-child(even) td { background: #f9fafb; }
        .kanan { text-align: right; }
        .mono { font-family: DejaVu Sans Mono, monospace; }
        .peringatan { background: #fef3c7; padding: 6px; margin-bottom: 8px; }
        .footer { margin-top: 10px; }
    </style>
</head>
<body>
    <h1>Laporan Transaksi {{ config('app.name') }}</h1>
    <div class="muted">
        Dicetak {{ now()->format('d M Y H:i') }} WIB
        &middot; Periode: {{ isset($filters['dari']) ? \Illuminate\Support\Carbon::parse($filters['dari'])->format('d M Y') : 'awal' }}
        s/d {{ isset($filters['sampai']) ? \Illuminate\Support\Carbon::parse($filters['sampai'])->format('d M Y') : 'sekarang' }}
        @if ($game) &middot; Game: {{ $game->nama_game }} @endif
        @if (! empty($filters['status_pembayaran'])) &middot; Pembayaran: {{ \App\Enums\StatusPembayaran::from($filters['status_pembayaran'])->label() }} @endif
        @if (! empty($filters['status_pesanan'])) &middot; Pesanan: {{ \App\Enums\StatusPesanan::from($filters['status_pesanan'])->label() }} @endif
        @if (! empty($filters['search'])) &middot; Pencarian: "{{ $filters['search'] }}" @endif
    </div>

    <table class="ringkasan">
        <tr>
            <td><span class="muted">Jumlah transaksi</span><br><span class="angka">{{ number_format($ringkasan['jumlah'], 0, ',', '.') }}</span></td>
            <td><span class="muted">Pesanan berhasil</span><br><span class="angka">{{ number_format($ringkasan['berhasil'], 0, ',', '.') }}</span></td>
            <td><span class="muted">Omzet</span><br><span class="angka">Rp {{ number_format($ringkasan['omzet'], 0, ',', '.') }}</span></td>
            <td><span class="muted">Modal</span><br><span class="angka">Rp {{ number_format($ringkasan['modal'], 0, ',', '.') }}</span></td>
            <td><span class="muted">Profit</span><br><span class="angka">Rp {{ number_format($ringkasan['profit'], 0, ',', '.') }}</span></td>
        </tr>
    </table>

    @if ($terpotong)
        <div class="peringatan">Tabel hanya menampilkan {{ $maksBaris }} transaksi terbaru. Angka ringkasan di atas tetap dihitung dari semua transaksi. Persempit filter tanggal untuk melihat semua baris.</div>
    @endif

    <table class="data">
        <thead>
            <tr>
                <th>No</th>
                <th>Kode</th>
                <th>Tanggal</th>
                <th>Pembeli</th>
                <th>Game / Paket</th>
                <th>Akun tujuan</th>
                <th>Metode</th>
                <th class="kanan">Total</th>
                <th>Pembayaran</th>
                <th>Pesanan</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($transaksis as $trx)
                <tr>
                    <td>{{ $loop->iteration }}</td>
                    <td class="mono">{{ $trx->kode_transaksi }}</td>
                    <td>{{ $trx->created_at->format('d/m/Y H:i') }}</td>
                    <td>{{ $trx->user->name }}</td>
                    <td>{{ $trx->produk->game->nama_game }}<br><span class="muted">{{ $trx->produk->nama_paket }}</span></td>
                    <td class="mono">{{ $trx->target_user_id }}@if ($trx->target_server_id) ({{ $trx->target_server_id }})@endif</td>
                    <td>{{ \App\Enums\MetodeBayar::tryFrom($trx->metode_bayar)?->label() ?? $trx->metode_bayar }}</td>
                    <td class="kanan">Rp {{ number_format($trx->total_harga, 0, ',', '.') }}</td>
                    <td>{{ $trx->status_pembayaran->label() }}</td>
                    <td>{{ $trx->status_pesanan->label() }}</td>
                </tr>
            @empty
                <tr><td colspan="10" class="muted">Tidak ada transaksi untuk filter ini.</td></tr>
            @endforelse
        </tbody>
    </table>

    <p class="footer muted">Omzet & profit dihitung dari pesanan berstatus Berhasil, memakai harga saat transaksi dibuat.</p>
</body>
</html>
