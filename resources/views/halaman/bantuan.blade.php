@extends('layouts.public')

@section('title', 'Bantuan')

@section('content')
    @php
        $batasBayar = (int) config('services.midtrans.expiry_menit', 60);
        $whatsappCs = config('services.cs.whatsapp');
        $pertanyaan = [
            [
                'Bagaimana cara top up?',
                'Pilih game di beranda, isi ID akun (dan server atau zone kalau diminta), pilih nominal dan metode pembayaran, isi email, lalu klik "Beli sekarang". Setelah membayar di halaman pembayaran, item masuk otomatis ke akunmu.',
            ],
            [
                'Apakah harus punya akun?',
                'Tidak. Kamu bisa membeli tanpa daftar. Akun hanya berguna untuk menyimpan riwayat pesanan dan mengirim catatan ke admin.',
            ],
            [
                'Berapa lama item masuk ke akun?',
                'Biasanya hanya beberapa menit setelah pembayaran terverifikasi. Kamu bisa memantau prosesnya di halaman pesanan.',
            ],
            [
                'Bagaimana cara cek status pesanan?',
                'Buka menu "Cek pesanan" lalu masukkan kode pesanan (contoh: TRX-261215-AB12CD). Kode ini tampil setelah kamu membuat pesanan dan juga dikirim ke email.',
            ],
            [
                'Berapa lama batas waktu pembayaran?',
                "{$batasBayar} menit sejak pesanan dibuat. Kalau lewat, pesanan otomatis dibatalkan dan kamu bisa membuat pesanan baru.",
            ],
            [
                'Sudah bayar, tapi status belum berubah?',
                'Tunggu beberapa menit lalu muat ulang halaman pesanan. Website akan menanyakan status pembayaran ke Midtrans. Kalau setelah 30 menit belum berubah, hubungi CS dengan menyebutkan kode pesanan.',
            ],
            [
                'Saya salah memasukkan ID akun. Bagaimana?',
                'Kalau belum membayar, biarkan saja pesanannya kedaluwarsa lalu buat pesanan baru. Item yang sudah terkirim ke ID yang salah tidak bisa ditarik kembali, jadi selalu cek ulang ID sebelum membayar.',
            ],
            [
                'Di mana kode voucher saya?',
                'Kode voucher dikirim ke email. Di halaman pesanan, kode disamarkan dan baru terbuka setelah kamu memasukkan email yang dipakai saat membeli. Kalau membeli dengan akun, kode langsung terlihat di Riwayat.',
            ],
            [
                'Pesanan saya gagal setelah membayar?',
                'Hubungi CS dengan menyebutkan kode pesanan. Admin akan mengecek dan memproses ulang pesananmu.',
            ],
        ];
    @endphp

    <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_320px] lg:items-start">
        <div class="min-w-0">
            <h1 class="judul-pixel text-[32px] sm:text-[40px]">Bantuan</h1>
            <p class="mt-2 max-w-2xl text-ink-700">Jawaban untuk pertanyaan yang paling sering ditanyakan pembeli.</p>

            @if (config('app.mode_uji_coba'))
                <p class="mt-5 rounded-[10px] border-2 border-ink-900 bg-sobat-100 p-4 text-sm leading-relaxed">
                    <span class="font-bold">Website ini masih mode uji coba.</span>
                    Pembayaran memakai Midtrans Sandbox (uang mainan), dan item yang dikirim hanya simulasi.
                </p>
            @endif

            <div class="card mt-6 divide-y divide-ink-200">
                @foreach ($pertanyaan as [$tanya, $jawab])
                    <details class="group px-4 py-4 sm:px-6" @if ($loop->first) open @endif>
                        <summary class="flex cursor-pointer list-none items-start justify-between gap-4 font-bold [&::-webkit-details-marker]:hidden">
                            <span>{{ $tanya }}</span>
                            <span class="mt-0.5 shrink-0 font-pixel text-lg leading-none text-ink-500 group-open:hidden" aria-hidden="true">+</span>
                            <span class="mt-0.5 hidden shrink-0 font-pixel text-lg leading-none text-ink-500 group-open:inline" aria-hidden="true">&minus;</span>
                        </summary>
                        <p class="mt-2 leading-relaxed text-ink-700">{{ $jawab }}</p>
                    </details>
                @endforeach

                <details class="group px-4 py-4 sm:px-6">
                    <summary class="flex cursor-pointer list-none items-start justify-between gap-4 font-bold [&::-webkit-details-marker]:hidden">
                        <span>Metode pembayaran apa saja yang tersedia?</span>
                        <span class="mt-0.5 shrink-0 font-pixel text-lg leading-none text-ink-500 group-open:hidden" aria-hidden="true">+</span>
                        <span class="mt-0.5 hidden shrink-0 font-pixel text-lg leading-none text-ink-500 group-open:inline" aria-hidden="true">&minus;</span>
                    </summary>
                    <ul class="mt-3 space-y-2 text-ink-700">
                        @foreach (\App\Enums\MetodeBayar::perGrup() as $grup => $daftar)
                            @php($nama = collect($daftar)->map->labelPendek())
                            <li>
                                <span class="font-semibold text-ink-900">{{ $grup }}:</span>
                                {{ $nama->all() === [$grup] ? mb_strtolower($daftar[0]->keterangan()) : $nama->join(', ', ', dan ') }}
                            </li>
                        @endforeach
                    </ul>
                    <p class="mt-2 text-sm text-ink-600">DANA dan OVO dibayar dengan scan QRIS dari aplikasinya.</p>
                </details>
            </div>
        </div>

        <aside class="rounded-[10px] border-2 border-ink-900 bg-white p-5 sm:p-6 lg:sticky lg:top-24" aria-labelledby="masih-butuh">
            <h2 id="masih-butuh" class="judul-pixel text-xl sm:text-[22px]">Masih butuh bantuan?</h2>
            @if ($whatsappCs)
                <p class="mt-2 text-sm leading-relaxed text-ink-700">Chat CS lewat WhatsApp dan sebutkan kode pesananmu supaya cepat dicek.</p>
                <a href="https://wa.me/{{ $whatsappCs }}" target="_blank" rel="noopener" class="btn-sobat btn-sobat-penuh mt-5">Chat CS di WhatsApp</a>
            @else
                <p class="mt-2 text-sm leading-relaxed text-ink-700">
                    Kalau kamu membeli dengan akun, kirim catatan ke admin dari halaman detail pesanan di Riwayat.
                </p>
                <a href="{{ route('riwayat.index') }}" class="btn-sobat btn-sobat-penuh mt-5">Buka riwayat</a>
            @endif
            <p class="mt-4 text-center text-sm text-ink-700">
                Atau <a href="{{ route('pesanan.cari') }}" class="link">cek status pesanan</a>
            </p>
        </aside>
    </div>
@endsection
