<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;
use Symfony\Component\HttpFoundation\RedirectResponse as SymfonyRedirect;
use Throwable;

/**
 * Masuk / daftar dengan akun Google atau Facebook (Laravel Socialite).
 *
 * Alur: tombol -> redirect() ke halaman login Google/Facebook
 *       -> pengguna setuju -> Google/Facebook memanggil callback()
 *       -> kita cari / buat akun -> login.
 */
class SocialLoginController extends Controller
{
    /** Penyedia yang didukung => nama kolom ID-nya di tabel users. */
    public const PENYEDIA = [
        'google' => 'google_id',
        'facebook' => 'facebook_id',
    ];

    /** Penyedia yang Client ID & Secret-nya sudah diisi di .env (untuk menampilkan tombol). */
    public static function penyediaAktif(): array
    {
        return array_values(array_filter(
            array_keys(self::PENYEDIA),
            fn (string $penyedia) => filled(config("services.{$penyedia}.client_id"))
                && filled(config("services.{$penyedia}.client_secret")),
        ));
    }

    public function redirect(string $penyedia): SymfonyRedirect
    {
        $this->pastikanAktif($penyedia);

        return Socialite::driver($penyedia)->redirect();
    }

    public function callback(Request $request, string $penyedia): RedirectResponse
    {
        $this->pastikanAktif($penyedia);
        $nama = Str::ucfirst($penyedia);

        // Pengguna menekan "Batal" di halaman Google/Facebook.
        if ($request->filled('error')) {
            return $this->gagal("Masuk dengan {$nama} dibatalkan.");
        }

        try {
            $akun = Socialite::driver($penyedia)->user();
        } catch (Throwable $e) {
            // Termasuk InvalidStateException (sesi habis / tautan dipakai ulang).
            Log::warning("Login {$penyedia} gagal.", ['alasan' => $e->getMessage()]);

            return $this->gagal("Gagal masuk dengan {$nama}. Coba lagi.");
        }

        $email = $akun->getEmail() ? Str::lower($akun->getEmail()) : null;

        if (! $email) {
            return $this->gagal("Akun {$nama}-mu tidak membagikan email. Daftar dengan email biasa, ya.");
        }

        // Google memberi tanda apakah email sudah diverifikasi. Email yang belum
        // terverifikasi tidak boleh dipakai untuk masuk ke akun yang sudah ada.
        if ($penyedia === 'google' && ($akun->getRaw()['email_verified'] ?? false) !== true) {
            return $this->gagal('Email Google-mu belum terverifikasi.');
        }

        $user = $this->cariAtauBuatUser($penyedia, (string) $akun->getId(), $email, $akun->getName());

        Auth::login($user, remember: true);
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard', absolute: false));
    }

    private function cariAtauBuatUser(string $penyedia, string $idPenyedia, string $email, ?string $nama): User
    {
        $kolom = self::PENYEDIA[$penyedia];

        // 1) Sudah pernah masuk dengan akun ini
        $user = User::where($kolom, $idPenyedia)->first();

        // 2) Sudah punya akun dengan email yang sama -> sambungkan
        $user ??= User::where('email', $email)->first();

        // 3) Belum punya akun -> buat baru
        if (! $user) {
            $user = new User([
                'name' => $nama ?: Str::before($email, '@'),
                'email' => $email,
                // Kata sandi acak: akun ini masuk lewat Google/Facebook.
                // Kalau ingin masuk dengan email, pakai "Lupa kata sandi".
                'password' => Str::password(32),
            ]);
            $user->forceFill(['email_verified_at' => now()]);
        }

        $user->forceFill([$kolom => $idPenyedia])->save();

        return $user;
    }

    private function pastikanAktif(string $penyedia): void
    {
        abort_unless(in_array($penyedia, self::penyediaAktif(), true), 404);
    }

    private function gagal(string $pesan): RedirectResponse
    {
        return redirect()->route('login')->withErrors(['sosial' => $pesan]);
    }
}
