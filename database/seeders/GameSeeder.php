<?php

namespace Database\Seeders;

use App\Models\Game;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class GameSeeder extends Seeder
{
    public function run(): void
    {
        // Harga hanya contoh untuk data dummy.
        // Format produk: [nama_paket, kode_sku, harga_modal, harga_jual]
        $katalog = [
            [
                'nama_game' => 'Mobile Legends',
                'butuh_server' => true,
                'produk' => [
                    ['86 Diamonds', 'ML-86', 19500, 21000],
                    ['172 Diamonds', 'ML-172', 38500, 41500],
                    ['257 Diamonds', 'ML-257', 57500, 61500],
                    ['706 Diamonds', 'ML-706', 155000, 163000],
                ],
            ],
            [
                'nama_game' => 'Free Fire',
                'butuh_server' => false,
                'produk' => [
                    ['70 Diamonds', 'FF-70', 9500, 10500],
                    ['140 Diamonds', 'FF-140', 19000, 20500],
                    ['355 Diamonds', 'FF-355', 47500, 50500],
                    ['720 Diamonds', 'FF-720', 95000, 99500],
                ],
            ],
            [
                'nama_game' => 'Genshin Impact',
                'butuh_server' => true,
                'produk' => [
                    ['60 Genesis Crystals', 'GI-60', 14500, 16000],
                    ['330 Genesis Crystals', 'GI-330', 72000, 76000],
                    ['1090 Genesis Crystals', 'GI-1090', 230000, 240000],
                ],
            ],
            [
                'nama_game' => 'Valorant',
                'butuh_server' => false,
                'produk' => [
                    ['475 VP', 'VAL-475', 52000, 55000],
                    ['1000 VP', 'VAL-1000', 105000, 110000],
                ],
            ],
        ];

        foreach ($katalog as $item) {
            $game = Game::updateOrCreate(
                ['slug' => Str::slug($item['nama_game'])],
                [
                    'nama_game' => $item['nama_game'],
                    'butuh_server' => $item['butuh_server'],
                    'is_active' => true,
                ],
            );

            foreach ($item['produk'] as [$namaPaket, $sku, $modal, $jual]) {
                $game->produks()->updateOrCreate(
                    ['kode_sku' => $sku],
                    [
                        'nama_paket' => $namaPaket,
                        'harga_modal' => $modal,
                        'harga_jual' => $jual,
                        'is_active' => true,
                    ],
                );
            }
        }
    }
}
