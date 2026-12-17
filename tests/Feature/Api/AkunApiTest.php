<?php

namespace Tests\Feature\Api;

use App\Enums\UserRole;
use App\Models\Game;
use App\Models\Produk;
use App\Models\Transaksi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AkunApiTest extends TestCase
{
    use RefreshDatabase;

    /** Setiap permintaan di tes ini harus membaca ulang token, seperti aplikasi sungguhan. */
    private function pakaiToken(string $token): static
    {
        $this->app['auth']->forgetGuards();

        return $this->withToken($token);
    }

    public function test_daftar_memberi_token_yang_bisa_dipakai_membuka_akun(): void
    {
        $token = $this->postJson('/api/v1/auth/daftar', [
            'nama' => 'Sari',
            'email' => 'sari@contoh.com',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
            'perangkat' => 'HP Sari',
            'role' => 'admin',
        ])->assertCreated()->assertJsonPath('data.nama', 'Sari')->json('token');

        $this->assertSame(UserRole::User, User::firstWhere('email', 'sari@contoh.com')->role);

        $this->pakaiToken($token)->getJson('/api/v1/akun')
            ->assertOk()
            ->assertJsonPath('data.email', 'sari@contoh.com');
    }

    public function test_pesan_error_daftar_berbahasa_indonesia(): void
    {
        User::factory()->create(['email' => 'sari@contoh.com']);

        $this->postJson('/api/v1/auth/daftar', [
            'nama' => '',
            'email' => 'sari@contoh.com',
            'password' => 'rahasia123',
            'password_confirmation' => 'beda',
        ])
            ->assertUnprocessable()
            ->assertJsonPath('errors.nama.0', 'Nama wajib diisi.')
            ->assertJsonPath('errors.email.0', 'Email ini sudah dipakai.')
            ->assertJsonPath('errors.password.0', 'Konfirmasi kata sandi tidak cocok.');
    }

    public function test_masuk_dengan_password_salah_memberi_pesan_umum(): void
    {
        User::factory()->create(['email' => 'sari@contoh.com']);

        foreach (['sari@contoh.com', 'tidak@terdaftar.com'] as $email) {
            $this->postJson('/api/v1/auth/masuk', ['email' => $email, 'password' => 'salah-sekali'])
                ->assertUnprocessable()
                ->assertJsonPath('errors.email.0', 'Email atau password salah.');
        }
    }

    public function test_keluar_hanya_mencabut_token_perangkat_ini(): void
    {
        $user = User::factory()->create(['email' => 'sari@contoh.com']);
        $masuk = fn (string $perangkat) => $this->postJson('/api/v1/auth/masuk', [
            'email' => 'sari@contoh.com', 'password' => 'password', 'perangkat' => $perangkat,
        ])->assertOk()->json('token');
        $tokenHp = $masuk('HP');
        $tokenTablet = $masuk('Tablet');

        $this->pakaiToken($tokenHp)->postJson('/api/v1/auth/keluar')->assertOk();

        $this->pakaiToken($tokenHp)->getJson('/api/v1/akun')
            ->assertUnauthorized()
            ->assertJsonPath('message', 'Silakan masuk terlebih dahulu.');
        $this->pakaiToken($tokenTablet)->getJson('/api/v1/akun')->assertOk();
        $this->assertSame(1, $user->tokens()->count());
    }

    public function test_riwayat_hanya_berisi_pesanan_milik_sendiri(): void
    {
        $sari = User::factory()->create();
        $produk = Produk::factory()->for(Game::factory()->create())->create();
        $milikSari = Transaksi::factory()->for($sari)->for($produk)->create();
        $milikOrangLain = Transaksi::factory()->for($produk)->create();

        $this->getJson('/api/v1/riwayat')->assertUnauthorized();

        Sanctum::actingAs($sari);

        $this->getJson('/api/v1/riwayat')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.kode', $milikSari->kode_transaksi)
            ->assertJsonPath('meta.total', 1);

        $this->getJson("/api/v1/riwayat/{$milikOrangLain->kode_transaksi}")
            ->assertForbidden()
            ->assertJsonPath('message', 'Kamu tidak punya akses ke data ini.');
    }

    public function test_pemilik_melihat_kode_voucher_lengkap_di_riwayat(): void
    {
        $sari = User::factory()->create();
        $voucher = Produk::factory()->for(Game::factory()->voucher()->create())->create();
        $transaksi = Transaksi::factory()->for($sari)->for($voucher)->success()
            ->create(['serial_number' => 'ABCD-EFGH-JKLM-NPQR']);

        Sanctum::actingAs($sari);

        $this->getJson("/api/v1/riwayat/{$transaksi->kode_transaksi}")
            ->assertOk()
            ->assertJsonPath('data.kode_voucher', 'ABCD-EFGH-JKLM-NPQR')
            ->assertJsonPath('data.email', $transaksi->email_kontak);
    }

    public function test_percobaan_masuk_dibatasi(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/v1/auth/masuk', ['email' => 'a@b.com', 'password' => 'salah'])->assertUnprocessable();
        }

        $this->postJson('/api/v1/auth/masuk', ['email' => 'a@b.com', 'password' => 'salah'])
            ->assertStatus(429)
            ->assertJsonPath('message', 'Terlalu banyak percobaan. Tunggu sebentar, lalu coba lagi.');
    }
}
