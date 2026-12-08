<?php

namespace Tests\Feature;

use App\Models\Transaksi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CatatanTest extends TestCase
{
    use RefreshDatabase;

    public function test_pembeli_bisa_mengirim_catatan_ke_transaksinya(): void
    {
        $transaksi = Transaksi::factory()->create();

        $this->actingAs($transaksi->user)
            ->from(route('riwayat.show', $transaksi))
            ->post(route('catatan.store', $transaksi), ['isi_catatan' => 'Diamond belum masuk, mohon dicek'])
            ->assertRedirect(route('riwayat.show', $transaksi));

        $this->assertDatabaseHas('catatan_transaksis', [
            'transaksi_id' => $transaksi->id,
            'user_id' => $transaksi->user_id,
            'isi_catatan' => 'Diamond belum masuk, mohon dicek',
        ]);
    }

    public function test_tidak_bisa_mengirim_catatan_ke_transaksi_orang_lain(): void
    {
        $transaksi = Transaksi::factory()->create();

        $this->actingAs(User::factory()->create())
            ->post(route('catatan.store', $transaksi), ['isi_catatan' => 'Iseng'])
            ->assertForbidden();

        $this->assertDatabaseCount('catatan_transaksis', 0);
    }

    public function test_catatan_kosong_ditolak(): void
    {
        $transaksi = Transaksi::factory()->create();

        $this->actingAs($transaksi->user)
            ->post(route('catatan.store', $transaksi), ['isi_catatan' => ''])
            ->assertSessionHasErrors('isi_catatan');
    }

    public function test_catatan_berisi_html_ditampilkan_aman(): void
    {
        $this->withoutVite();
        $transaksi = Transaksi::factory()->create();
        $transaksi->catatanTransaksis()->create([
            'user_id' => $transaksi->user_id,
            'isi_catatan' => '<img src=x onerror=alert(1)>',
        ]);

        $this->actingAs($transaksi->user)
            ->get(route('riwayat.show', $transaksi))
            ->assertOk()
            ->assertDontSee('<img src=x onerror=alert(1)>', false)
            ->assertSee('&lt;img src=x onerror=alert(1)&gt;', false);
    }
}
