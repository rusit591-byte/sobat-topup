<?php

namespace Tests\Feature;

use App\Models\Transaksi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HalamanErrorTest extends TestCase
{
    use RefreshDatabase;

    public function test_halaman_tidak_ditemukan_berbahasa_indonesia(): void
    {
        $this->get('/game/game-yang-tidak-ada')
            ->assertNotFound()
            ->assertSee('Halaman tidak ditemukan')
            ->assertSee('Ke beranda');
    }

    public function test_akses_ditolak_berbahasa_indonesia(): void
    {
        $transaksi = Transaksi::factory()->create();

        $this->actingAs(User::factory()->create())
            ->get(route('riwayat.show', $transaksi))
            ->assertForbidden()
            ->assertSee('Kamu tidak punya akses');
    }

    public function test_saat_diperbarui_tampil_halaman_yang_memuat_ulang_sendiri(): void
    {
        $this->app->maintenanceMode()->activate([]);

        try {
            $this->get('/')
                ->assertStatus(503)
                ->assertSee('Sedang diperbarui')
                ->assertSee('<meta http-equiv="refresh" content="30">', false);
        } finally {
            $this->app->maintenanceMode()->deactivate();
        }
    }
}
