<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PersiapanDeployTest extends TestCase
{
    use RefreshDatabase;

    public function test_perintah_admin_buat_membuat_admin_terverifikasi(): void
    {
        $this->artisan('admin:buat', ['--nama' => 'Admin Sobat', '--email' => 'Admin@Contoh.com'])
            ->expectsQuestion('Password (minimal 8 karakter, tidak tampil saat diketik)', 'rahasia123')
            ->expectsQuestion('Ulangi password', 'rahasia123')
            ->assertSuccessful();

        $admin = User::where('email', 'admin@contoh.com')->firstOrFail();
        $this->assertSame(UserRole::Admin, $admin->role);
        $this->assertNotNull($admin->email_verified_at);
        $this->assertTrue(Hash::check('rahasia123', $admin->password));
    }

    public function test_password_tidak_sama_ditolak(): void
    {
        $this->artisan('admin:buat', ['--nama' => 'Admin', '--email' => 'admin@contoh.com'])
            ->expectsQuestion('Password (minimal 8 karakter, tidak tampil saat diketik)', 'rahasia123')
            ->expectsQuestion('Ulangi password', 'beda12345')
            ->assertFailed();

        $this->assertDatabaseCount('users', 0);
    }

    public function test_akun_lama_bisa_dijadikan_admin(): void
    {
        $user = User::factory()->create(['email' => 'sari@contoh.com']);

        $this->artisan('admin:buat', ['--nama' => 'Sari', '--email' => 'sari@contoh.com'])
            ->expectsConfirmation('Akun sari@contoh.com sudah ada. Jadikan admin?', 'yes')
            ->assertSuccessful();

        $this->assertSame(UserRole::Admin, $user->fresh()->role);
    }

    public function test_pita_mode_uji_coba_hanya_tampil_jika_dinyalakan(): void
    {
        $this->withoutVite();

        config(['app.mode_uji_coba' => true]);
        $this->get('/')->assertSee('Mode uji coba');
        $this->get('/login')->assertSee('Mode uji coba');

        config(['app.mode_uji_coba' => false]);
        $this->get('/')->assertDontSee('Mode uji coba');
    }
}
