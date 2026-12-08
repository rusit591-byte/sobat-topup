<?php

namespace Tests\Feature\Admin;

use App\Models\Produk;
use App\Models\Transaksi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminDashboardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_pembeli_tidak_bisa_membuka_panel_admin(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('admin.dashboard'))
            ->assertForbidden();
    }

    public function test_admin_diarahkan_ke_panel_admin_setelah_login(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->get(route('dashboard'))
            ->assertRedirect(route('admin.dashboard'));
    }

    public function test_omzet_dan_profit_hanya_dari_pesanan_berhasil(): void
    {
        $produk = Produk::factory()->create(['harga_modal' => 19500, 'harga_jual' => 21000]);

        // 2 berhasil -> omzet 42.000, profit 3.000
        Transaksi::factory()->count(2)->success()->for($produk)->create(['paid_at' => now()]);
        // dibayar tapi gagal & belum dibayar -> tidak dihitung sebagai omzet
        Transaksi::factory()->paid()->for($produk)->create(['paid_at' => now(), 'status_pesanan' => 'failed']);
        Transaksi::factory()->for($produk)->create();

        $this->actingAs(User::factory()->admin()->create())
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertViewHas('hariIni', fn (array $r) => $r['omzet'] === 42000 && $r['profit'] === 3000 && $r['berhasil'] === 2)
            ->assertViewHas('perluTindakan', 1)
            ->assertSee('Rp 42.000');
    }
}
