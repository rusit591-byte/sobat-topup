{{-- Tombol "Lanjut dengan Google/Facebook". Hanya muncul untuk penyedia yang sudah diatur di .env --}}
@php($penyediaAktif = \App\Http\Controllers\Auth\SocialLoginController::penyediaAktif())

@if ($errors->has('sosial'))
    <p class="mt-4 rounded-xl border border-rose-200 bg-rose-50 p-3 text-sm font-medium text-rose-800" role="alert">{{ $errors->first('sosial') }}</p>
@endif

@if ($penyediaAktif)
    <div class="mt-6 grid gap-3">
        @foreach ($penyediaAktif as $penyedia)
            <a href="{{ route('sosial.redirect', $penyedia) }}"
               class="btn w-full border border-ink-200 bg-white py-3 text-ink-900 hover:border-ink-900 hover:bg-ink-50">
                Lanjut dengan {{ \Illuminate\Support\Str::ucfirst($penyedia) }}
            </a>
        @endforeach
    </div>

    <div class="mt-6 flex items-center gap-3 text-xs text-ink-500">
        <span class="h-px flex-1 bg-ink-200"></span>
        atau pakai email
        <span class="h-px flex-1 bg-ink-200"></span>
    </div>
@endif
