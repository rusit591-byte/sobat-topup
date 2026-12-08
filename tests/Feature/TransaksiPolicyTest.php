<?php

namespace Tests\Feature;

use App\Models\Transaksi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TransaksiPolicyTest extends TestCase
{
    use RefreshDatabase;

    public function test_pemilik_boleh_melihat_transaksinya(): void
    {
        $pemilik = User::factory()->create();
        $transaksi = Transaksi::factory()->for($pemilik)->create();

        $this->assertTrue($pemilik->can('view', $transaksi));
    }

    public function test_user_lain_tidak_boleh_melihat_transaksi_orang_lain(): void
    {
        $pemilik = User::factory()->create();
        $penyusup = User::factory()->create();
        $transaksi = Transaksi::factory()->for($pemilik)->create();

        $this->assertFalse($penyusup->can('view', $transaksi));
    }

    public function test_admin_boleh_melihat_semua_transaksi(): void
    {
        $admin = User::factory()->admin()->create();
        $transaksi = Transaksi::factory()->create();

        $this->assertTrue($admin->can('view', $transaksi));
    }

    public function test_hanya_admin_boleh_override_status(): void
    {
        $admin = User::factory()->admin()->create();
        $pemilik = User::factory()->create();
        $transaksi = Transaksi::factory()->for($pemilik)->create();

        $this->assertTrue($admin->can('overrideStatus', $transaksi));
        $this->assertFalse($pemilik->can('overrideStatus', $transaksi));
    }

    public function test_transaksi_tidak_boleh_dihapus_siapa_pun(): void
    {
        $admin = User::factory()->admin()->create();
        $pemilik = User::factory()->create();
        $transaksi = Transaksi::factory()->for($pemilik)->create();

        $this->assertFalse($admin->can('delete', $transaksi));
        $this->assertFalse($pemilik->can('delete', $transaksi));
    }
}
