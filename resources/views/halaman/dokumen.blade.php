{{-- Kerangka halaman teks panjang (Syarat & Ketentuan, Kebijakan Privasi). --}}
@extends('layouts.public')

@section('content')
    <article class="mx-auto max-w-3xl">
        <h1 class="judul-pixel text-[30px] sm:text-[40px]">@yield('judul')</h1>
        <p class="mt-2 text-sm text-ink-600">Terakhir diperbarui @yield('diperbarui')</p>

        <div class="card mt-6 space-y-7 p-5 text-[15px] leading-relaxed text-ink-800 sm:p-8 [&_h2]:text-lg [&_h2]:font-extrabold [&_h2]:text-ink-900 [&_li]:mt-1.5 [&_p]:mt-2 [&_ul]:mt-2 [&_ul]:list-disc [&_ul]:pl-5">
            @yield('isi')
        </div>

        <p class="mt-6 text-sm text-ink-700">
            Ada pertanyaan? Buka halaman <a href="{{ route('bantuan') }}" class="link">Bantuan</a>.
        </p>
    </article>
@endsection
