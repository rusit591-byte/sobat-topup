<?php

namespace App\Providers;

use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Hosting HTTPS: semua link & aset dibuat https://, supaya browser tidak memblokir
        // CSS/JS sebagai "mixed content".
        if (str_starts_with((string) config('app.url'), 'https://')) {
            URL::forceScheme('https');
        }

        // Di belakang proxy hosting, IP & protokol asli pembeli ada di header X-Forwarded-*.
        // Tanpa ini, semua pembeli terlihat ber-IP sama -> batas percobaan (throttle) jadi bersama.
        if ($proxies = config('app.trusted_proxies')) {
            TrustProxies::at($proxies === '*' ? '*' : array_map('trim', explode(',', $proxies)));
        }
    }
}
