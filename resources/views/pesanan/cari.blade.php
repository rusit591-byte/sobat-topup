@extends('layouts.public')

@section('title', 'Cek pesanan')

@section('content')
    <div class="mx-auto max-w-lg">
        <div class="card p-6 sm:p-8">
            <x-logo-mark class="h-14 w-14" />
            <h1 class="mt-4 text-2xl font-extrabold tracking-[-0.03em]">Cek pesanan</h1>
            <p class="mt-1 text-sm leading-relaxed text-ink-600">
                Masukkan kode pesanan dari email konfirmasimu untuk melihat status pembayaran dan pengiriman.
            </p>

            <form method="GET" action="{{ route('pesanan.cari') }}" class="mt-6">
                <label for="kode" class="label">Kode pesanan</label>
                <input id="kode" name="kode" type="text" required maxlength="40" autocomplete="off" autofocus
                       value="{{ old('kode') }}" placeholder="TRX-261209-AB12CD"
                       class="field mt-1.5 font-mono uppercase placeholder:normal-case">
                @error('kode')
                    <p class="field-error">{{ $message }}</p>
                @enderror
                <button type="submit" class="btn-sobat btn-sobat-penuh mt-5">Cek status</button>
            </form>
        </div>

        <p class="mt-6 text-center text-sm text-ink-600">
            @auth
                Pesanan dari akunmu juga tersimpan di <a href="{{ route('riwayat.index') }}" class="link">Riwayat</a>.
            @else
                Punya akun? <a href="{{ route('login') }}" class="link">Masuk</a> untuk melihat semua pesananmu.
            @endauth
        </p>
    </div>
@endsection
