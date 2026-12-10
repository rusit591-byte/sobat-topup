<?php

namespace Tests\Feature;

use App\Enums\StatusPembayaran;
use App\Models\Game;
use App\Models\Produk;
use App\Models\Transaksi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderTest extends TestCase
{
    use RefreshDatabase;

    private function buatProduk(bool $butuhServer = true, bool $aktif = true): Produk
    {
        $game = Game::factory()->create(['butuh_server' => $butuhServer]);

        return Produk::factory()->for($game)->create([
            'is_active' => $aktif,
            'harga_modal' => 19500,
            'harga_jual' => 21000,
        ]);
    }

    private function payload(Produk $produk, array $override = []): array
    {
        return array_merge([
            'produk_id' => $produk->id,
            'target_user_id' => '12345678',
            'target_server_id' => '2001',
            'metode_bayar' => 'qris',
        ], $override);
    }

    public function test_pembeli_bisa_membuat_order(): void
    {
        $user = User::factory()->create();
        $produk = $this->buatProduk();

        $response = $this->actingAs($user)->post('/order', $this->payload($produk));

        $transaksi = Transaksi::firstOrFail();

        $response->assertRedirect(route('riwayat.show', $transaksi));
        $this->assertEquals($user->id, $transaksi->user_id);
        $this->assertSame(StatusPembayaran::Pending, $transaksi->status_pembayaran);
        $this->assertEquals(21000, $transaksi->total_harga);
        $this->assertEquals(19500, $transaksi->harga_modal_satuan);
    }

    public function test_harga_diambil_dari_server_bukan_dari_input(): void
    {
        $user = User::factory()->create();
        $produk = $this->buatProduk();

        // Penyerang mencoba mengirim harga sendiri
        $this->actingAs($user)->post('/order', $this->payload($produk, [
            'harga_satuan' => 1,
            'total_harga' => 1,
        ]));

        $this->assertEquals(21000, Transaksi::firstOrFail()->total_harga);
    }

    public function test_server_id_wajib_jika_game_butuh_server(): void
    {
        $user = User::factory()->create();
        $produk = $this->buatProduk(butuhServer: true);

        $this->actingAs($user)
            ->post('/order', $this->payload($produk, ['target_server_id' => '']))
            ->assertSessionHasErrors('target_server_id');

        $this->assertDatabaseCount('transaksis', 0);
    }

    public function test_server_id_diabaikan_jika_game_tidak_butuh_server(): void
    {
        $user = User::factory()->create();
        $produk = $this->buatProduk(butuhServer: false);

        $this->actingAs($user)->post('/order', $this->payload($produk, ['target_server_id' => '2001']));

        $this->assertNull(Transaksi::firstOrFail()->target_server_id);
    }

    public function test_produk_nonaktif_ditolak(): void
    {
        $user = User::factory()->create();
        $produk = $this->buatProduk(aktif: false);

        $this->actingAs($user)
            ->post('/order', $this->payload($produk))
            ->assertSessionHasErrors('produk_id');

        $this->assertDatabaseCount('transaksis', 0);
    }

    public function test_tamu_tanpa_email_tidak_bisa_order(): void
    {
        $produk = $this->buatProduk();

        // Tamu boleh membeli (lihat PembelianTamuTest), tapi wajib mengisi email.
        $this->post('/order', $this->payload($produk))->assertSessionHasErrors('email_pembeli');

        $this->assertDatabaseCount('transaksis', 0);
    }

    public function test_user_tidak_bisa_melihat_transaksi_orang_lain(): void
    {
        $penyusup = User::factory()->create();
        $transaksi = Transaksi::factory()->create();

        $this->actingAs($penyusup)
            ->get(route('riwayat.show', $transaksi))
            ->assertForbidden();
    }

    public function test_riwayat_hanya_menampilkan_transaksi_milik_sendiri(): void
    {
        $this->withoutVite();

        $saya = User::factory()->create();
        $orangLain = User::factory()->create();
        $milikSaya = Transaksi::factory()->for($saya)->create();
        $milikOrangLain = Transaksi::factory()->for($orangLain)->create();

        $this->actingAs($saya)
            ->get(route('riwayat.index'))
            ->assertOk()
            ->assertSee($milikSaya->kode_transaksi)
            ->assertDontSee($milikOrangLain->kode_transaksi);
    }

    public function test_server_harus_dari_daftar_jika_game_punya_pilihan_server(): void
    {
        $user = User::factory()->create();
        $game = Game::factory()->create(['butuh_server' => true, 'pilihan_server' => ['Asia', 'TW/HK/MO']]);
        $produk = Produk::factory()->for($game)->create();

        $this->actingAs($user)
            ->post('/order', $this->payload($produk, ['target_server_id' => 'Mars']))
            ->assertSessionHasErrors('target_server_id');

        $this->actingAs($user)
            ->post('/order', $this->payload($produk, ['target_server_id' => 'TW/HK/MO']))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('transaksis', ['target_server_id' => 'TW/HK/MO']);
    }

    public function test_metode_bayar_baru_diterima(): void
    {
        $user = User::factory()->create();
        $produk = $this->buatProduk();

        $this->actingAs($user)
            ->post('/order', $this->payload($produk, ['metode_bayar' => 'shopeepay']))
            ->assertSessionHasNoErrors();

        $this->actingAs($user)
            ->post('/order', $this->payload($produk, ['metode_bayar' => 'kartu_kredit']))
            ->assertSessionHasErrors('metode_bayar');
    }
}
