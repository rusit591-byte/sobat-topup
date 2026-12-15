@extends('halaman.dokumen')

@section('title', 'Syarat & Ketentuan')
@section('judul', 'Syarat & Ketentuan')
@section('diperbarui', '15 Desember 2026')

@section('isi')
    <p class="!mt-0">Dengan membeli di {{ config('app.name') }}, kamu menyetujui ketentuan berikut.</p>

    <section>
        <h2>1. Tentang layanan</h2>
        <p>{{ config('app.name') }} menjual top up item game dan voucher digital. {{ config('app.name') }} bukan bagian resmi dari penerbit game mana pun.</p>
        @if (config('app.mode_uji_coba'))
            <p>Saat ini website berjalan dalam <strong>mode uji coba</strong>: pembayaran memakai Midtrans Sandbox (uang mainan) dan item yang dikirim hanya simulasi.</p>
        @endif
    </section>

    <section>
        <h2>2. Data pesanan</h2>
        <p>Kamu bertanggung jawab atas kebenaran ID akun, server atau zone, dan email yang kamu isi. Item yang sudah terkirim ke ID yang salah tidak bisa dibatalkan atau ditarik kembali.</p>
    </section>

    <section>
        <h2>3. Harga dan pembayaran</h2>
        <ul>
            <li>Semua harga dalam Rupiah. Harga yang berlaku adalah harga saat pesanan dibuat.</li>
            <li>Pembayaran harus diselesaikan dalam {{ (int) config('services.midtrans.expiry_menit', 60) }} menit. Lewat dari itu, pesanan dibatalkan otomatis.</li>
            <li>Pembayaran diproses oleh Midtrans. Status pembayaran mengikuti konfirmasi dari Midtrans.</li>
        </ul>
    </section>

    <section>
        <h2>4. Pengiriman</h2>
        <p>Item diproses otomatis setelah pembayaran terverifikasi. Jika pengiriman gagal, admin akan mengecek dan memproses ulang pesanan.</p>
    </section>

    <section>
        <h2>5. Kode voucher</h2>
        <p>Kode voucher dikirim ke email pembeli. Setelah kode diterima atau dibuka, menjaga kerahasiaan kode menjadi tanggung jawab pembeli.</p>
    </section>

    <section>
        <h2>6. Penggunaan yang dilarang</h2>
        <p>Layanan ini tidak boleh dipakai untuk penipuan atau dengan metode pembayaran milik orang lain tanpa izin. Pesanan yang terindikasi melanggar dapat ditolak.</p>
    </section>

    <section>
        <h2>7. Perubahan ketentuan</h2>
        <p>Ketentuan ini dapat diperbarui sewaktu-waktu. Versi terbaru selalu ada di halaman ini.</p>
    </section>
@endsection
