<?php

namespace Tests\Feature\Admin;

use App\Models\Game;
use App\Models\Produk;
use App\Models\Transaksi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminGameProdukTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->admin = User::factory()->admin()->create();
    }

    public function test_admin_bisa_menambah_game_dengan_slug_otomatis(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.games.store'), ['nama_game' => 'Honor of Kings', 'butuh_server' => '1', 'is_active' => '1'])
            ->assertRedirect(route('admin.games.index'));

        $this->assertDatabaseHas('games', ['nama_game' => 'Honor of Kings', 'slug' => 'honor-of-kings', 'butuh_server' => true]);
    }

    public function test_checkbox_tidak_dicentang_berarti_nonaktif(): void
    {
        $game = Game::factory()->create(['is_active' => true]);

        $this->actingAs($this->admin)
            ->put(route('admin.games.update', $game), ['nama_game' => $game->nama_game, 'slug' => $game->slug])
            ->assertRedirect();

        $this->assertFalse($game->fresh()->is_active);
    }

    public function test_slug_game_harus_unik(): void
    {
        Game::factory()->create(['slug' => 'free-fire']);

        $this->actingAs($this->admin)
            ->post(route('admin.games.store'), ['nama_game' => 'Free Fire'])
            ->assertSessionHasErrors('slug');
    }

    public function test_game_yang_punya_produk_tidak_bisa_dihapus(): void
    {
        $produk = Produk::factory()->create();

        $this->actingAs($this->admin)
            ->delete(route('admin.games.destroy', $produk->game))
            ->assertSessionHas('error');

        $this->assertModelExists($produk->game);
    }

    public function test_admin_bisa_menambah_produk(): void
    {
        $game = Game::factory()->create();

        $this->actingAs($this->admin)
            ->post(route('admin.produks.store'), [
                'game_id' => $game->id,
                'nama_paket' => '100 Diamonds',
                'kode_sku' => 'hok-100',
                'harga_modal' => 15000,
                'harga_jual' => 16500,
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.produks.index'));

        // SKU otomatis jadi huruf besar
        $this->assertDatabaseHas('produks', ['kode_sku' => 'HOK-100', 'harga_jual' => 16500]);
    }

    public function test_harga_jual_di_bawah_modal_ditolak(): void
    {
        $game = Game::factory()->create();

        $this->actingAs($this->admin)
            ->post(route('admin.produks.store'), [
                'game_id' => $game->id,
                'nama_paket' => 'Paket Rugi',
                'kode_sku' => 'RUGI-1',
                'harga_modal' => 20000,
                'harga_jual' => 15000,
            ])
            ->assertSessionHasErrors('harga_jual');

        $this->assertDatabaseCount('produks', 0);
    }

    public function test_ubah_harga_tidak_mengubah_transaksi_lama(): void
    {
        $produk = Produk::factory()->create(['harga_modal' => 10000, 'harga_jual' => 12000]);
        $transaksi = Transaksi::factory()->for($produk)->create();

        $this->actingAs($this->admin)->put(route('admin.produks.update', $produk), [
            'game_id' => $produk->game_id,
            'nama_paket' => $produk->nama_paket,
            'kode_sku' => $produk->kode_sku,
            'harga_modal' => 20000,
            'harga_jual' => 25000,
        ])->assertRedirect();

        $this->assertSame(25000, $produk->fresh()->harga_jual);
        $this->assertEquals(12000, $transaksi->fresh()->total_harga);
    }

    public function test_produk_yang_sudah_ada_transaksinya_tidak_bisa_dihapus(): void
    {
        $transaksi = Transaksi::factory()->create();

        $this->actingAs($this->admin)
            ->delete(route('admin.produks.destroy', $transaksi->produk))
            ->assertSessionHas('error');

        $this->assertModelExists($transaksi->produk);
    }

    public function test_pembeli_tidak_bisa_menambah_produk(): void
    {
        $game = Game::factory()->create();

        $this->actingAs(User::factory()->create())
            ->post(route('admin.produks.store'), ['game_id' => $game->id, 'nama_paket' => 'X', 'kode_sku' => 'X-1', 'harga_modal' => 1, 'harga_jual' => 2])
            ->assertForbidden();

        $this->assertDatabaseCount('produks', 0);
    }

    public function test_halaman_daftar_dan_form_bisa_dibuka(): void
    {
        $produk = Produk::factory()->create();

        $this->actingAs($this->admin);
        $this->get(route('admin.games.index'))->assertOk()->assertSee($produk->game->nama_game);
        $this->get(route('admin.games.create'))->assertOk();
        $this->get(route('admin.games.edit', $produk->game))->assertOk();
        $this->get(route('admin.produks.index'))->assertOk()->assertSee($produk->kode_sku);
        $this->get(route('admin.produks.create'))->assertOk();
        $this->get(route('admin.produks.edit', $produk))->assertOk();
    }

    /** PNG 1x1 asli, supaya test tidak butuh ekstensi GD. */
    private function gambarPng(string $nama = 'sampul.png'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent(
            $nama,
            base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8/x8AAwMCAO+ip1sAAAAASUVORK5CYII=')
        );
    }

    public function test_pilihan_server_dipisah_koma_dan_otomatis_butuh_server(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.games.store'), [
                'nama_game' => 'Genshin Impact',
                'pilihan_server' => 'Asia,  Europe , , Asia',
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.games.index'));

        $game = Game::firstWhere('slug', 'genshin-impact');
        $this->assertSame(['Asia', 'Europe'], $game->pilihan_server);
        $this->assertTrue($game->butuh_server);
    }

    public function test_admin_bisa_upload_dan_mengganti_gambar_sampul(): void
    {
        Storage::fake('public');

        $this->actingAs($this->admin)->post(route('admin.games.store'), [
            'nama_game' => 'Free Fire',
            'gambar' => $this->gambarPng(),
        ])->assertSessionHasNoErrors();

        $game = Game::firstWhere('slug', 'free-fire');
        $gambarLama = $game->gambar;
        Storage::disk('public')->assertExists($gambarLama);

        $this->actingAs($this->admin)->put(route('admin.games.update', $game), [
            'nama_game' => 'Free Fire',
            'slug' => 'free-fire',
            'gambar' => $this->gambarPng('baru.png'),
        ])->assertSessionHasNoErrors();

        $game->refresh();
        $this->assertNotSame($gambarLama, $game->gambar);
        Storage::disk('public')->assertExists($game->gambar);
        Storage::disk('public')->assertMissing($gambarLama);
    }

    public function test_file_bukan_gambar_ditolak(): void
    {
        Storage::fake('public');

        $this->actingAs($this->admin)->post(route('admin.games.store'), [
            'nama_game' => 'Game Nakal',
            'gambar' => UploadedFile::fake()->createWithContent('virus.php', '<?php echo 1;'),
        ])->assertSessionHasErrors('gambar');

        $this->assertDatabaseCount('games', 0);
    }

    public function test_hapus_gambar_kembali_ke_sampul_otomatis(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('games/lama.png', 'x');
        $game = Game::factory()->create(['gambar' => 'games/lama.png']);

        $this->actingAs($this->admin)->put(route('admin.games.update', $game), [
            'nama_game' => $game->nama_game,
            'slug' => $game->slug,
            'hapus_gambar' => '1',
        ])->assertSessionHasNoErrors();

        $this->assertNull($game->fresh()->gambar);
        Storage::disk('public')->assertMissing('games/lama.png');
    }
}
