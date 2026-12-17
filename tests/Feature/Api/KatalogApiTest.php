<?php

namespace Tests\Feature\Api;

use App\Models\Game;
use App\Models\Produk;
use App\Models\Transaksi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KatalogApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_daftar_game_hanya_yang_dijual_tanpa_harga_modal(): void
    {
        $dijual = Game::factory()->create(['nama_game' => 'Mobile Legends', 'slug' => 'mobile-legends']);
        Produk::factory()->for($dijual)->create(['harga_modal' => 1234, 'harga_jual' => 1500]);
        Produk::factory()->for($dijual)->create(['harga_jual' => 21000]);
        Produk::factory()->for($dijual)->inactive()->create(['harga_jual' => 500]);
        Produk::factory()->for(Game::factory()->inactive()->create(['slug' => 'game-nonaktif']))->create();
        Game::factory()->create(['slug' => 'tanpa-nominal']);

        $this->getJson('/api/v1/games')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.slug', 'mobile-legends')
            ->assertJsonPath('data.0.nama', 'Mobile Legends')
            ->assertJsonPath('data.0.harga_mulai', 1500)
            ->assertJsonMissingPath('data.0.produk')
            ->assertDontSee('1234')
            ->assertDontSee('harga_modal');
    }

    public function test_daftar_game_menyertakan_yang_paling_sering_dibeli(): void
    {
        foreach (['laris' => 4, 'sedang' => 2, 'pelan' => 1] as $slug => $terjual) {
            $produk = Produk::factory()->for(Game::factory()->create(['slug' => $slug]))->create();
            Transaksi::factory()->count($terjual)->for($produk)->success()->create();
        }

        $this->getJson('/api/v1/games')
            ->assertOk()
            ->assertJsonPath('populer', ['laris', 'sedang', 'pelan']);
    }

    public function test_detail_game_berisi_nominal_urut_harga_dan_aturan_isian(): void
    {
        $game = Game::factory()->create([
            'slug' => 'genshin-impact',
            'butuh_server' => true,
            'label_akun' => 'UID',
            'pilihan_server' => ['Asia', 'America'],
        ]);
        Produk::factory()->for($game)->create(['nama_paket' => 'Besar', 'harga_jual' => 50000]);
        Produk::factory()->for($game)->create(['nama_paket' => 'Kecil', 'harga_jual' => 16000, 'label' => 'Hemat']);
        Produk::factory()->for($game)->inactive()->create(['nama_paket' => 'Lama']);

        $this->getJson('/api/v1/games/genshin-impact')
            ->assertOk()
            ->assertJsonPath('data.isian.label_akun', 'UID')
            ->assertJsonPath('data.isian.butuh_server', true)
            ->assertJsonPath('data.isian.pilihan_server', ['Asia', 'America'])
            ->assertJsonCount(2, 'data.produk')
            ->assertJsonPath('data.produk.0.nama', 'Kecil')
            ->assertJsonPath('data.produk.0.label', 'Hemat')
            ->assertJsonPath('data.produk.0.harga', 16000)
            ->assertJsonMissingPath('data.produk.0.harga_modal');
    }

    public function test_game_nonaktif_atau_tidak_ada_dibalas_404_berbahasa_indonesia(): void
    {
        Produk::factory()->for(Game::factory()->inactive()->create(['slug' => 'nonaktif']))->create();

        $this->getJson('/api/v1/games/nonaktif')->assertNotFound()->assertJsonPath('message', 'Game tidak ditemukan.');
        $this->getJson('/api/v1/games/tidak-ada')->assertNotFound()->assertJsonPath('message', 'Game tidak ditemukan.');
        $this->getJson('/api/v1/alamat-ngawur')->assertNotFound()->assertJsonPath('message', 'Alamat API tidak ditemukan.');
    }

    public function test_daftar_metode_bayar_lengkap_dengan_grupnya(): void
    {
        $this->getJson('/api/v1/metode-bayar')
            ->assertOk()
            ->assertJsonFragment(['kode' => 'qris', 'nama' => 'QRIS', 'grup' => 'QRIS']);
    }
}
