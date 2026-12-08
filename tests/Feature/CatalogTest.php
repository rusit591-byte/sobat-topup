<?php

namespace Tests\Feature;

use App\Models\Game;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CatalogTest extends TestCase
{
    use RefreshDatabase;

    public function test_katalog_hanya_menampilkan_game_aktif(): void
    {
        $this->withoutVite();

        Game::factory()->create(['nama_game' => 'Game Aktif']);
        Game::factory()->inactive()->create(['nama_game' => 'Game Rahasia']);

        $this->get('/')
            ->assertOk()
            ->assertSee('Game Aktif')
            ->assertDontSee('Game Rahasia');
    }

    public function test_halaman_game_nonaktif_menghasilkan_404(): void
    {
        $game = Game::factory()->inactive()->create();

        $this->get(route('catalog.show', $game))->assertNotFound();
    }
}
