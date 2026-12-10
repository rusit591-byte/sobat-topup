<x-mail::message>
@if ($transaksi->isVoucher())
# Kode vouchermu sudah siap

Halo sob! Pembayaran untuk **{{ $transaksi->produk->nama_paket }}** sudah kami terima. Ini kode vouchermu:

<x-mail::panel>
<span style="font-family: monospace; font-size: 20px; font-weight: bold; letter-spacing: 1px;">{{ $transaksi->serial_number }}</span>
</x-mail::panel>

@if ($transaksi->produk->game->cara_pakai)
**Cara pakai:** {{ $transaksi->produk->game->cara_pakai }}
@endif

Jaga kode ini seperti uang tunai. Jangan bagikan ke siapa pun, termasuk orang yang mengaku admin.
@else
# Top up berhasil

Halo sob! **{{ $transaksi->produk->nama_paket }}** sudah dikirim ke akun {{ $transaksi->tujuan_tampil }}. Buka game-mu untuk mengecek.

Serial number: **{{ $transaksi->serial_number }}**
@endif

<x-mail::table>
| | |
| :--- | :--- |
| Kode pesanan | **{{ $transaksi->kode_transaksi }}** |
| Item | {{ $transaksi->produk->game->nama_game }}, {{ $transaksi->produk->nama_paket }} |
| Total | Rp {{ number_format($transaksi->total_harga, 0, ',', '.') }} |
</x-mail::table>

<x-mail::button :url="$tautan">
Lihat pesanan
</x-mail::button>

Salam,<br>
Tim {{ config('app.name') }}
</x-mail::message>
