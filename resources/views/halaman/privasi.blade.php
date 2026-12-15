@extends('halaman.dokumen')

@section('title', 'Kebijakan Privasi')
@section('judul', 'Kebijakan Privasi')
@section('diperbarui', '15 Desember 2026')

@section('isi')
    <p class="!mt-0">Halaman ini menjelaskan data apa yang disimpan {{ config('app.name') }}, untuk apa, dan bagaimana kamu bisa mengaturnya.</p>

    <section>
        <h2>1. Data yang kami simpan</h2>
        <ul>
            <li><strong>Saat membeli:</strong> email, nomor WhatsApp (opsional), ID akun game beserta server atau zone, dan rincian pesanan.</li>
            <li><strong>Jika membuat akun:</strong> nama, email, dan kata sandi. Kata sandi disimpan dalam bentuk acak (hash) sehingga tidak bisa dibaca siapa pun, termasuk admin. Jika masuk dengan Google, kami menyimpan ID akun Google-mu.</li>
            <li><strong>Pembayaran:</strong> diproses oleh Midtrans. Kami hanya menerima status dan nomor referensi pembayaran, bukan PIN atau kata sandi bank dan e-wallet-mu.</li>
        </ul>
    </section>

    <section>
        <h2>2. Untuk apa data dipakai</h2>
        <ul>
            <li>Memproses dan mengirim pesananmu.</li>
            <li>Mengirim kode pesanan, bukti pembelian, dan kode voucher ke email.</li>
            <li>Membantu saat ada kendala pada pesanan.</li>
        </ul>
    </section>

    <section>
        <h2>3. Dengan siapa data dibagikan</h2>
        <p>Data tidak dijual. Data hanya dibagikan seperlunya kepada pihak yang memproses pesanan: Midtrans untuk pembayaran, dan penyedia item game untuk mengirim item ke ID akunmu.</p>
    </section>

    <section>
        <h2>4. Keamanan</h2>
        <ul>
            <li>Website memakai koneksi terenkripsi (HTTPS).</li>
            <li>Di halaman pesanan yang bisa dibuka dengan kode, email ditampilkan tersamar.</li>
            <li>Kode voucher baru terbuka setelah email pembeli dicocokkan.</li>
        </ul>
    </section>

    <section>
        <h2>5. Cookie</h2>
        <p>Kami hanya memakai cookie yang dibutuhkan agar login dan formulir berjalan aman. Tidak ada cookie iklan atau pelacak.</p>
    </section>

    <section>
        <h2>6. Hak kamu</h2>
        <ul>
            <li>Nama dan email akun bisa diubah di halaman Profil.</li>
            <li>Akun bisa dihapus kapan saja dari halaman Profil. Riwayat pesanan tetap disimpan untuk catatan transaksi, tetapi tidak lagi terhubung ke akunmu.</li>
        </ul>
    </section>
@endsection
