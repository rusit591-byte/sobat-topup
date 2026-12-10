<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as AkunSosial;
use RuntimeException;
use Tests\TestCase;

class SocialLoginTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        config([
            'services.google.client_id' => 'id-uji',
            'services.google.client_secret' => 'rahasia-uji',
            'services.facebook.client_id' => null,
            'services.facebook.client_secret' => null,
        ]);
    }

    /** Pura-pura Google mengembalikan akun ini (tanpa menghubungi Google sungguhan). */
    private function googleMengembalikan(array $data, bool $emailTerverifikasi = true): void
    {
        $akun = (new AkunSosial)
            ->setRaw(['email_verified' => $emailTerverifikasi])
            ->map(array_merge(['id' => 'google-123', 'name' => 'Budi Santoso', 'email' => 'budi@gmail.com'], $data));

        Socialite::shouldReceive('driver->user')->andReturn($akun);
    }

    public function test_tombol_hanya_muncul_untuk_penyedia_yang_sudah_diatur(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('Lanjut dengan Google')
            ->assertDontSee('Lanjut dengan Facebook');
    }

    public function test_penyedia_yang_belum_diatur_menghasilkan_404(): void
    {
        $this->get(route('sosial.redirect', 'facebook'))->assertNotFound();
    }

    public function test_pengguna_baru_otomatis_dibuatkan_akun(): void
    {
        $this->googleMengembalikan([]);

        $this->get(route('sosial.callback', 'google'))->assertRedirect(route('dashboard', absolute: false));

        $user = User::firstWhere('email', 'budi@gmail.com');
        $this->assertNotNull($user);
        $this->assertSame('google-123', $user->google_id);
        $this->assertSame('Budi Santoso', $user->name);
        $this->assertNotNull($user->email_verified_at);
        $this->assertFalse($user->isAdmin());
        $this->assertAuthenticatedAs($user);
    }

    public function test_akun_lama_dengan_email_sama_disambungkan(): void
    {
        $lama = User::factory()->create(['email' => 'budi@gmail.com', 'name' => 'Budi Lama']);
        $this->googleMengembalikan(['email' => 'Budi@Gmail.com']);

        $this->get(route('sosial.callback', 'google'))->assertRedirect();

        $this->assertDatabaseCount('users', 1);
        $this->assertSame('google-123', $lama->fresh()->google_id);
        $this->assertSame('Budi Lama', $lama->fresh()->name);
        $this->assertAuthenticatedAs($lama);
    }

    public function test_masuk_lagi_memakai_id_google_meski_email_berubah(): void
    {
        $user = User::factory()->create(['email' => 'lama@gmail.com']);
        $user->forceFill(['google_id' => 'google-123'])->save();
        $this->googleMengembalikan(['email' => 'baru@gmail.com']);

        $this->get(route('sosial.callback', 'google'))->assertRedirect();

        $this->assertAuthenticatedAs($user);
        $this->assertDatabaseCount('users', 1);
    }

    public function test_email_google_belum_terverifikasi_ditolak(): void
    {
        User::factory()->create(['email' => 'budi@gmail.com']);
        $this->googleMengembalikan([], emailTerverifikasi: false);

        $this->get(route('sosial.callback', 'google'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('sosial');

        $this->assertGuest();
    }

    public function test_pengguna_membatalkan_di_halaman_google(): void
    {
        $this->get(route('sosial.callback', ['penyedia' => 'google', 'error' => 'access_denied']))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('sosial');

        $this->assertGuest();
    }

    public function test_kesalahan_dari_google_tidak_menampilkan_halaman_error(): void
    {
        Socialite::shouldReceive('driver->user')->andThrow(new RuntimeException('state tidak cocok'));

        $this->get(route('sosial.callback', 'google'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('sosial');

        $this->assertGuest();
    }

    public function test_setelah_masuk_kembali_ke_halaman_game(): void
    {
        $this->googleMengembalikan([]);
        $this->withSession(['url.intended' => url('/game/mobile-legends')]);

        $this->get(route('sosial.callback', 'google'))->assertRedirect(url('/game/mobile-legends'));
    }
}
