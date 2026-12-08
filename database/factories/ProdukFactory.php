<?php

namespace Database\Factories;

use App\Models\Game;
use App\Models\Produk;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Produk>
 */
class ProdukFactory extends Factory
{
    public function definition(): array
    {
        $modal = fake()->numberBetween(5, 500) * 1000;

        return [
            'game_id' => Game::factory(),
            'nama_paket' => fake()->numberBetween(10, 1000).' Diamonds',
            'kode_sku' => strtoupper(fake()->unique()->bothify('SKU-????-####')),
            'harga_modal' => $modal,
            'harga_jual' => (int) round($modal * 1.08, -2), // margin 8%
            'is_active' => true,
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_active' => false,
        ]);
    }
}
