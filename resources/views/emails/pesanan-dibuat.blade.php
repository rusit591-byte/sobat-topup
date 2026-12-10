<x-mail::message>
# Pesananmu sudah kami terima

Halo sob! Ini detail pesananmu di {{ config('app.name') }}.

<x-mail::table>
| | |
| :--- | :--- |
| Kode pesanan | **{{ $transaksi->kode_transaksi }}** |
| Item | {{ $transaksi->produk->game->nama_game }}, {{ $transaksi->produk->nama_paket }} |
| {{ $transaksi->isVoucher() ? 'Dikirim sebagai' : 'Akun tujuan' }} | {{ $transaksi->tujuan_tampil }} |
| Pembayaran | {{ $metode }} |
| Total | Rp {{ number_format($transaksi->total_harga, 0, ',', '.') }} |
</x-mail::table>

Selesaikan pembayaran, lalu {{ $transaksi->isVoucher() ? 'kode voucher dikirim otomatis ke email ini' : 'item akan dikirim otomatis' }}. Kamu bisa memantau statusnya kapan saja lewat tombol di bawah.

<x-mail::button :url="$tautan">
Cek status pesanan
</x-mail::button>

Simpan kode pesanan ini. Kode ini dibutuhkan kalau kamu menghubungi admin.

Salam,<br>
Tim {{ config('app.name') }}
</x-mail::message>
