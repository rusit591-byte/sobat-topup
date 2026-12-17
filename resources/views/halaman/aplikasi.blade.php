@extends('layouts.public')

@section('title', 'Aplikasi Android')

@section('content')
    @php
        $apk = config('services.aplikasi_android');
        $langkah = [
            [
                'Unduh file APK',
                'Ketuk tombol "Unduh APK" di atas. File sobat-topup.apk akan tersimpan di folder Download.',
            ],
            [
                'Izinkan pemasangan',
                'Buka file tersebut. Karena aplikasi ini belum ada di Play Store, Android akan meminta izin "Instal aplikasi tidak dikenal" untuk browser atau aplikasi File. Izinkan, lalu ketuk Instal.',
            ],
            [
                'Masuk atau langsung beli',
                'Pakai akun yang sama dengan di website supaya riwayat pesananmu ikut tampil. Tanpa akun pun kamu tetap bisa membeli.',
            ],
        ];
    @endphp

    <div class="grid gap-10 lg:grid-cols-[minmax(0,1fr)_300px] lg:items-start lg:gap-14">
        <div class="min-w-0">
            <h1 class="judul-pixel text-[32px] sm:text-[40px]">Aplikasi Android</h1>
            <p class="mt-3 max-w-xl leading-relaxed text-ink-700">
                Top up dari HP tanpa membuka browser. Katalog, harga, dan pesanannya sama dengan di website,
                jadi satu akun bisa dipakai di keduanya.
            </p>

            <div class="mt-6 flex flex-wrap items-center gap-x-6 gap-y-3">
                <a href="{{ $apk['url'] }}" class="btn-sobat text-[21px]">Unduh APK</a>
                <p class="text-sm leading-relaxed text-ink-600">
                    Versi {{ $apk['versi'] }}, {{ $apk['ukuran'] }}<br>
                    Untuk Android {{ $apk['android_minimal'] }} ke atas
                </p>
            </div>

            {{-- Di laptop: scan dengan kamera HP. Di HP tidak perlu, cukup ketuk tombol di atas. --}}
            <div class="mt-8 hidden items-center gap-5 sm:flex">
                <img src="{{ asset('img/aplikasi/qr.svg') }}" alt="Kode QR menuju halaman ini" width="116" height="116"
                     class="m-0.5 h-[116px] w-[116px] shrink-0 bg-white p-2.5 shadow-pixel">
                <p class="max-w-xs text-sm leading-relaxed text-ink-700">
                    <span class="font-bold text-ink-900">Sedang membuka dari laptop?</span>
                    Scan kode ini dengan kamera HP untuk membuka halaman ini di HP-mu, lalu ketuk "Unduh APK".
                </p>
            </div>

            @if (config('app.mode_uji_coba'))
                <p class="mt-8 max-w-xl rounded-[10px] border-2 border-ink-900 bg-sobat-100 p-4 text-sm leading-relaxed">
                    <span class="font-bold">Aplikasi ini terhubung ke website yang masih mode uji coba.</span>
                    Pembayaran memakai Midtrans Sandbox (uang mainan), dan item yang dikirim hanya simulasi.
                </p>
            @endif

            <section class="card mt-8 p-5 sm:p-6" aria-labelledby="cara-pasang">
                <h2 id="cara-pasang" class="judul-pixel text-2xl">Langkah memasang</h2>
                <ol class="mt-5 space-y-5">
                    @foreach ($langkah as [$judul, $isi])
                        <li class="flex gap-4">
                            <span class="m-0.5 flex h-8 w-8 shrink-0 items-center justify-center bg-sobat-500 font-pixel text-[17px] font-bold shadow-pixel" aria-hidden="true">{{ $loop->iteration }}</span>
                            <div class="min-w-0">
                                <h3 class="font-bold">{{ $judul }}</h3>
                                <p class="mt-1 text-sm leading-relaxed text-ink-700">{{ $isi }}</p>
                            </div>
                        </li>
                    @endforeach
                </ol>
                <p class="mt-6 border-t border-ink-200 pt-4 text-sm leading-relaxed text-ink-600">
                    Kalau Google Play Protect menampilkan peringatan, itu karena aplikasinya belum terdaftar di Play Store.
                    Pilih opsi untuk tetap menginstal.
                </p>
            </section>

            <section class="mt-8" aria-labelledby="isi-aplikasi">
                <h2 id="isi-aplikasi" class="judul-pixel text-2xl">Yang bisa dilakukan di aplikasi</h2>
                <ul class="mt-4 max-w-xl space-y-2.5 leading-relaxed text-ink-700">
                    <li class="flex gap-3"><x-centang-pixel class="mt-1.5 h-3 w-4 shrink-0" />Beli top up dan voucher, lalu bayar lewat Midtrans tanpa pindah aplikasi.</li>
                    <li class="flex gap-3"><x-centang-pixel class="mt-1.5 h-3 w-4 shrink-0" />Pantau status pesanan yang berubah sendiri sampai item masuk.</li>
                    <li class="flex gap-3"><x-centang-pixel class="mt-1.5 h-3 w-4 shrink-0" />Salin kode voucher dengan sekali ketuk.</li>
                    <li class="flex gap-3"><x-centang-pixel class="mt-1.5 h-3 w-4 shrink-0" />Lihat semua pesanan di Riwayat, termasuk yang dibeli dari website.</li>
                </ul>
            </section>
        </div>

        <figure class="mx-auto w-full max-w-[280px] lg:sticky lg:top-24">
            <div class="overflow-hidden rounded-[30px] border-[7px] border-ink-900 bg-ink-900">
                <img src="{{ asset('img/aplikasi/beranda.webp') }}" width="360" height="754" class="block h-auto w-full"
                     alt="Beranda aplikasi Sobat Top Up: kolom cari, game yang paling sering dibeli, dan daftar semua game">
            </div>
            <figcaption class="mt-3 text-center text-sm text-ink-600">Beranda aplikasi</figcaption>
        </figure>
    </div>
@endsection
