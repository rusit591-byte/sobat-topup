<x-guest-layout>
    <h1 class="text-2xl font-extrabold tracking-[-0.03em]">Masuk</h1>
    <p class="mt-1 text-sm text-ink-600">Masuk untuk membeli dan memantau pesananmu.</p>

    <x-auth-session-status class="mt-4" :status="session('status')" />

    @include('auth.partials.login-sosial')

    <form method="POST" action="{{ route('login') }}" class="mt-6 space-y-4">
        @csrf

        <div>
            <x-input-label for="email" value="Email" />
            <x-text-input id="email" class="mt-1.5" type="email" name="email" :value="old('email')" required autofocus autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" class="mt-1.5" />
        </div>

        <div>
            <div class="flex items-center justify-between gap-2">
                <x-input-label for="password" value="Kata sandi" />
                @if (Route::has('password.request'))
                    <a class="text-sm text-ink-600 hover:text-ink-900" href="{{ route('password.request') }}">Lupa kata sandi?</a>
                @endif
            </div>
            <x-text-input id="password" class="mt-1.5" type="password" name="password" required autocomplete="current-password" />
            <x-input-error :messages="$errors->get('password')" class="mt-1.5" />
        </div>

        <label for="remember_me" class="flex items-center gap-2 text-sm text-ink-700">
            <input id="remember_me" type="checkbox" name="remember" class="rounded border-ink-300 text-ink-900 focus:ring-ink-900">
            Ingat saya di perangkat ini
        </label>

        <x-primary-button class="w-full py-3">Masuk</x-primary-button>
    </form>

    <p class="mt-6 text-center text-sm text-ink-600">
        Belum punya akun? <a href="{{ route('register') }}" class="link">Daftar gratis</a>
    </p>
</x-guest-layout>
