<?php

namespace Tests\Feature;

use App\Models\Game;
use App\Models\Produk;
use App\Models\Transaksi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CatalogTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_katalog_hanya_menampilkan_game_aktif(): void
    {
        Produk::factory()->for(Game::factory()->create(['nama_game' => 'Game Aktif']))->create();
        Produk::factory()->for(Game::factory()->inactive()->create(['nama_game' => 'Game Rahasia']))->create();

        $this->get('/')
            ->assertOk()
            ->assertSee('Game Aktif')
            ->assertDontSee('Game Rahasia');
    }

    public function test_game_tanpa_nominal_aktif_tidak_tampil_di_beranda(): void
    {
        Produk::factory()->inactive()->for(Game::factory()->create(['nama_game' => 'Game Kosong']))->create();

        $this->get('/')->assertOk()->assertDontSee('Game Kosong');
    }

    public function test_beranda_menampilkan_harga_termurah(): void
    {
        $game = Game::factory()->create();
        Produk::factory()->for($game)->create(['harga_modal' => 1000, 'harga_jual' => 1500]);
        Produk::factory()->for($game)->create(['harga_modal' => 19000, 'harga_jual' => 21000]);
        // produk nonaktif yang lebih murah tidak boleh dihitung
        Produk::factory()->inactive()->for($game)->create(['harga_modal' => 100, 'harga_jual' => 500]);

        $this->get('/')->assertOk()->assertSee('Rp 1.500')->assertDontSee('Rp 500');
    }

    /** Membuat game dengan sejumlah pesanan berhasil (dan satu pesanan gagal yang tidak boleh dihitung). */
    private function gameTerjual(string $nama, int $berhasil): Game
    {
        $produk = Produk::factory()->for(Game::factory()->create(['nama_game' => $nama]))->create();
        Transaksi::factory()->count($berhasil)->for($produk)->success()->create();
        Transaksi::factory()->for($produk)->expired()->create();

        return $produk->game;
    }

    public function test_beranda_menampilkan_game_paling_sering_dibeli_urut_jumlah_terjual(): void
    {
        $this->gameTerjual('Game Sedang', 2);
        $this->gameTerjual('Game Laris', 5);
        $this->gameTerjual('Game Pelan', 1);
        $this->gameTerjual('Game Sepi', 0);

        $this->get('/')
            ->assertOk()
            ->assertSee('Paling sering dibeli')
            ->assertSeeInOrder(['Paling sering dibeli', 'Game Laris', 'Game Sedang', 'Game Pelan', 'Semua game dan voucher']);
    }

    public function test_bagian_paling_sering_dibeli_disembunyikan_kalau_datanya_belum_cukup(): void
    {
        $this->gameTerjual('Game Laris', 5);
        $this->gameTerjual('Game Sedang', 2);
        $this->gameTerjual('Game Sepi', 0);

        $this->get('/')->assertOk()->assertDontSee('Paling sering dibeli');
    }

    public function test_foto_game_memakai_unggahan_admin_lalu_foto_bawaan(): void
    {
        Storage::fake('public');
        $game = Game::factory()->create(['slug' => 'game-uji-foto-'.uniqid()]);
        Produk::factory()->for($game)->create();
        $fotoBawaan = public_path(Game::FOLDER_FOTO."/{$game->slug}.png");

        // Belum ada foto sama sekali: bingkai kosong, tanpa <img>
        $this->assertNull($game->gambar_url);

        File::ensureDirectoryExists(dirname($fotoBawaan));
        File::put($fotoBawaan, 'bukan-gambar-asli');

        try {
            $this->assertSame(asset(Game::FOLDER_FOTO."/{$game->slug}.png"), $game->fresh()->gambar_url);
            $this->get('/')->assertSee(Game::FOLDER_FOTO."/{$game->slug}.png", false);

            // Foto unggahan admin lebih diutamakan daripada foto bawaan
            $game->update(['gambar' => 'games/unggahan.webp']);
            $this->assertSame(Storage::disk('public')->url('games/unggahan.webp'), $game->fresh()->gambar_url);
        } finally {
            File::delete($fotoBawaan);
        }
    }

    public function test_halaman_game_menampilkan_nominal_urut_harga_beserta_label(): void
    {
        $game = Game::factory()->create();
        Produk::factory()->for($game)->create(['nama_paket' => '172 Diamonds', 'harga_modal' => 38000, 'harga_jual' => 41500]);
        Produk::factory()->for($game)->create(['nama_paket' => '86 Diamonds', 'label' => 'Terlaris', 'harga_modal' => 19500, 'harga_jual' => 21000]);
        Produk::factory()->inactive()->for($game)->create(['nama_paket' => 'Paket Lama']);

        $this->get(route('catalog.show', $game))
            ->assertOk()
            ->assertSeeInOrder(['86 Diamonds', '172 Diamonds'])
            ->assertSee('Terlaris')
            ->assertDontSee('Paket Lama');
    }

    public function test_langkah_di_halaman_beli_bernomor_urut(): void
    {
        $game = Game::factory()->create();
        Produk::factory()->for($game)->create();

        $this->get(route('catalog.show', $game))
            ->assertOk()
            ->assertSeeInOrder([
                '">1</span>', 'Masukkan data akun',
                '">2</span>', 'Pilih nominal',
                '">3</span>', 'Pilih pembayaran',
                '">4</span>', 'Kirim bukti pesanan ke',
            ], false);
    }

    public function test_game_dengan_pilihan_server_menampilkan_dropdown(): void
    {
        $game = Game::factory()->create([
            'butuh_server' => true,
            'label_server' => 'Server',
            'pilihan_server' => ['Asia', 'Europe'],
        ]);
        Produk::factory()->for($game)->create();

        $this->get(route('catalog.show', $game))
            ->assertOk()
            ->assertSee('<select id="target_server_id"', false)
            ->assertSee('<option value="Europe"', false);
    }

    public function test_tamu_diarahkan_kembali_ke_game_setelah_login(): void
    {
        $game = Game::factory()->create();
        Produk::factory()->for($game)->create();
        $user = User::factory()->create();

        // Tamu melihat kolom email (beli tanpa login) dan tautan masuk
        $this->get(route('catalog.show', $game))
            ->assertSee('name="email_pembeli"', false)
            ->assertSee('supaya pesanan tersimpan di Riwayat');

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect(route('catalog.show', $game));
    }

    public function test_halaman_game_nonaktif_menghasilkan_404(): void
    {
        $game = Game::factory()->inactive()->create();

        $this->get(route('catalog.show', $game))->assertNotFound();
    }
}
