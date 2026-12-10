<?php

namespace Database\Factories;

use App\Enums\KategoriGame;
use App\Models\Game;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Game>
 */
class GameFactory extends Factory
{
    public function definition(): array
    {
        $nama = fake()->unique()->words(2, true);

        return [
            'nama_game' => Str::title($nama),
            'slug' => Str::slug($nama),
            'kategori' => KategoriGame::Mobile,
            'butuh_server' => fake()->boolean(40),
            'gambar' => null,
            'is_active' => true,
        ];
    }

    /** Voucher / gift card: tanpa ID akun, tanpa server. */
    public function voucher(): static
    {
        return $this->state(fn (array $attributes) => [
            'kategori' => KategoriGame::Voucher,
            'butuh_server' => false,
            'cara_pakai' => 'Tukarkan kode di halaman redeem resmi.',
        ]);
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_active' => false,
        ]);
    }
}
