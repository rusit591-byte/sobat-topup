@extends('layouts.public')

@section('title', 'Pesanan '.$transaksi->kode_transaksi)

@section('content')
    <a href="{{ route('pesanan.cari') }}" class="text-sm text-ink-500 hover:text-ink-900">Cek pesanan lain</a>

    <div class="mt-2 grid gap-6 lg:grid-cols-[minmax(0,1fr)_340px] lg:items-start">
        <div class="min-w-0 space-y-6">
            @if ($transaksi->email_samaran)
                {{-- Kode pesanan = "kunci" pembeli tamu, jadi selalu ditonjolkan --}}
                <section class="rounded-2xl border-2 border-ink-900 bg-sobat-100 p-5 shadow-arcade sm:p-6" aria-labelledby="simpan-kode">
                    <h2 id="simpan-kode" class="font-extrabold">Simpan kode pesananmu</h2>
                    <p class="mt-1 text-sm text-ink-700">Kode ini juga sudah dikirim ke {{ $transaksi->email_samaran }}. Pakai kode ini untuk cek status atau saat menghubungi admin.</p>
                    <div class="mt-4 flex flex-wrap items-center gap-3" x-data="{ tersalin: false }">
                        <code class="rounded-lg bg-white px-3 py-2 font-mono text-lg font-bold tracking-wide ring-1 ring-ink-900">{{ $transaksi->kode_transaksi }}</code>
                        <button type="button" class="btn-ink btn-sm"
                                @click="navigator.clipboard.writeText(@js($transaksi->kode_transaksi)); tersalin = true; setTimeout(() => tersalin = false, 2000)"
                                x-text="tersalin ? 'Tersalin' : 'Salin kode'">Salin kode</button>
                    </div>
                </section>
            @endif

            @include('pesanan.partials.status')

            <section class="card p-5 sm:p-6" aria-labelledby="bantuan">
                <h2 id="bantuan" class="text-lg font-extrabold tracking-[-0.02em]">Butuh bantuan?</h2>
                <p class="mt-1 text-sm leading-relaxed text-ink-600">
                    Kalau item belum masuk setelah status Berhasil, atau pembayaranmu terpotong tapi status tidak berubah, hubungi admin dan sebutkan kode pesanan di atas.
                </p>
                <div class="mt-4 flex flex-wrap gap-3">
                    @if (config('services.cs.whatsapp'))
                        <a href="https://wa.me/{{ config('services.cs.whatsapp') }}?text={{ rawurlencode('Halo admin, saya butuh bantuan untuk pesanan '.$transaksi->kode_transaksi) }}"
                           target="_blank" rel="noopener" class="btn-ink btn-sm">Chat admin di WhatsApp</a>
                    @endif
                    @guest
                        <a href="{{ route('register') }}" class="btn-ghost btn-sm ring-1 ring-inset ring-ink-200">Buat akun supaya pesanan tersimpan</a>
                    @endguest
                </div>
            </section>
        </div>

        @include('pesanan.partials.rincian', ['publik' => true])
    </div>
@endsection
