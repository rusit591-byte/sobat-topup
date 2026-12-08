<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class RoleMiddlewareTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Route sementara khusus pengujian middleware (tidak ada di aplikasi asli).
        Route::middleware(['web', 'auth', 'role:admin'])
            ->get('/_uji/admin', fn () => 'halaman admin');
    }

    public function test_tamu_diarahkan_ke_halaman_login(): void
    {
        $this->get('/_uji/admin')->assertRedirect(route('login'));
    }

    public function test_user_biasa_ditolak_dengan_403(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/_uji/admin')->assertForbidden();
    }

    public function test_admin_boleh_masuk(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->get('/_uji/admin')
            ->assertOk()
            ->assertSee('halaman admin');
    }
}
