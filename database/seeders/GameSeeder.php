<?php

namespace Database\Seeders;

use App\Models\Game;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Katalog contoh. Harga di sini HANYA contoh untuk demo,
 * sesuaikan dengan harga supplier sebelum toko dibuka.
 *
 * Format produk: [nama_paket, kode_sku, harga_jual, label (opsional)]
 * Harga modal dihitung otomatis: kira-kira 95% dari harga jual.
 */
class GameSeeder extends Seeder
{
    private const SERVER_HOYOVERSE = ['Asia', 'America', 'Europe', 'TW/HK/MO'];

    public function run(): void
    {
        $katalog = [
            [
                'nama_game' => 'Mobile Legends',
                'publisher' => 'Moonton',
                'label_akun' => 'User ID',
                'label_server' => 'Zone ID',
                'petunjuk_id' => 'Buka profil di game. User ID dan Zone ID ada di bawah nama, contoh 12345678 (1234). Isi angka dalam kurung di kolom Zone ID.',
                'produk' => [
                    ['5 Diamonds', 'ML-5', 1500], ['12 Diamonds', 'ML-12', 3400], ['19 Diamonds', 'ML-19', 5300],
                    ['28 Diamonds', 'ML-28', 7800], ['44 Diamonds', 'ML-44', 11900], ['59 Diamonds', 'ML-59', 15900],
                    ['86 Diamonds', 'ML-86', 21000, 'Terlaris'], ['172 Diamonds', 'ML-172', 41500], ['257 Diamonds', 'ML-257', 61500],
                    ['344 Diamonds', 'ML-344', 82500], ['429 Diamonds', 'ML-429', 103000], ['514 Diamonds', 'ML-514', 123000],
                    ['706 Diamonds', 'ML-706', 163000], ['878 Diamonds', 'ML-878', 205000], ['1050 Diamonds', 'ML-1050', 245000],
                    ['2195 Diamonds', 'ML-2195', 495000], ['3688 Diamonds', 'ML-3688', 825000], ['5532 Diamonds', 'ML-5532', 1240000],
                    ['9288 Diamonds', 'ML-9288', 2060000, 'Hemat'],
                    ['Weekly Diamond Pass', 'ML-WDP', 28500, 'Populer'], ['Twilight Pass', 'ML-TP', 145000],
                ],
            ],
            [
                'nama_game' => 'Free Fire',
                'publisher' => 'Garena',
                'label_akun' => 'Player ID',
                'petunjuk_id' => 'Ketuk foto profil di pojok kiri atas lobi. Player ID ada di bawah nama karakter.',
                'produk' => [
                    ['5 Diamonds', 'FF-5', 1000], ['12 Diamonds', 'FF-12', 2000], ['50 Diamonds', 'FF-50', 7500],
                    ['70 Diamonds', 'FF-70', 10500, 'Terlaris'], ['100 Diamonds', 'FF-100', 15000], ['140 Diamonds', 'FF-140', 20500],
                    ['210 Diamonds', 'FF-210', 31000], ['355 Diamonds', 'FF-355', 50500], ['500 Diamonds', 'FF-500', 71000],
                    ['720 Diamonds', 'FF-720', 99500], ['1000 Diamonds', 'FF-1000', 142000], ['1450 Diamonds', 'FF-1450', 198000],
                    ['2180 Diamonds', 'FF-2180', 297000], ['3640 Diamonds', 'FF-3640', 495000], ['7290 Diamonds', 'FF-7290', 985000, 'Hemat'],
                    ['Membership Mingguan', 'FF-MM', 29000, 'Populer'], ['Membership Bulanan', 'FF-MB', 87000],
                ],
            ],
            [
                'nama_game' => 'PUBG Mobile',
                'publisher' => 'Krafton & Tencent Games',
                'label_akun' => 'Player ID',
                'petunjuk_id' => 'Ketuk foto profil di pojok kanan atas lobi. Player ID berupa deretan angka di bawah nama.',
                'produk' => [
                    ['60 UC', 'PUBG-60', 14500], ['120 UC', 'PUBG-120', 29000], ['180 UC', 'PUBG-180', 43500],
                    ['240 UC', 'PUBG-240', 58000], ['325 UC', 'PUBG-325', 72000, 'Terlaris'], ['385 UC', 'PUBG-385', 86500],
                    ['445 UC', 'PUBG-445', 101000], ['660 UC', 'PUBG-660', 145000], ['720 UC', 'PUBG-720', 159500],
                    ['985 UC', 'PUBG-985', 217000], ['1320 UC', 'PUBG-1320', 290000], ['1800 UC', 'PUBG-1800', 360000],
                    ['2125 UC', 'PUBG-2125', 432000], ['2460 UC', 'PUBG-2460', 505000], ['3850 UC', 'PUBG-3850', 720000],
                    ['4510 UC', 'PUBG-4510', 865000], ['8100 UC', 'PUBG-8100', 1440000, 'Hemat'], ['16200 UC', 'PUBG-16200', 2880000],
                ],
            ],
            [
                'nama_game' => 'Genshin Impact',
                'publisher' => 'HoYoverse',
                'label_akun' => 'UID',
                'label_server' => 'Server',
                'pilihan_server' => self::SERVER_HOYOVERSE,
                'petunjuk_id' => 'UID berupa 9 digit angka di pojok kanan bawah layar saat bermain, atau di menu Paimon.',
                'produk' => [
                    ['60 Genesis Crystals', 'GI-60', 16000], ['330 Genesis Crystals', 'GI-330', 79000],
                    ['1090 Genesis Crystals', 'GI-1090', 249000], ['2240 Genesis Crystals', 'GI-2240', 479000],
                    ['3880 Genesis Crystals', 'GI-3880', 799000], ['8080 Genesis Crystals', 'GI-8080', 1599000, 'Hemat'],
                    ['Blessing of the Welkin Moon', 'GI-WELKIN', 79000, 'Terlaris'],
                ],
            ],
            [
                'nama_game' => 'Honor of Kings',
                'publisher' => 'Level Infinite',
                'label_akun' => 'Player ID',
                'petunjuk_id' => 'Ketuk foto profil di lobi. Player ID ada di bawah nama pemain.',
                'produk' => [
                    ['16 Tokens', 'HOK-16', 3000], ['80 Tokens', 'HOK-80', 15000], ['240 Tokens', 'HOK-240', 45000, 'Terlaris'],
                    ['400 Tokens', 'HOK-400', 75000], ['560 Tokens', 'HOK-560', 105000], ['830 Tokens', 'HOK-830', 150000],
                    ['1245 Tokens', 'HOK-1245', 225000], ['2508 Tokens', 'HOK-2508', 450000], ['4180 Tokens', 'HOK-4180', 750000],
                    ['8360 Tokens', 'HOK-8360', 1500000, 'Hemat'],
                ],
            ],
            [
                'nama_game' => 'Honkai: Star Rail',
                'publisher' => 'HoYoverse',
                'label_akun' => 'UID',
                'label_server' => 'Server',
                'pilihan_server' => self::SERVER_HOYOVERSE,
                'petunjuk_id' => 'UID ada di pojok kiri bawah layar, atau di menu ponsel dalam game.',
                'produk' => [
                    ['60 Oneiric Shards', 'HSR-60', 16000], ['330 Oneiric Shards', 'HSR-330', 79000],
                    ['1090 Oneiric Shards', 'HSR-1090', 249000], ['2240 Oneiric Shards', 'HSR-2240', 479000],
                    ['3880 Oneiric Shards', 'HSR-3880', 799000], ['8080 Oneiric Shards', 'HSR-8080', 1599000, 'Hemat'],
                    ['Express Supply Pass', 'HSR-PASS', 79000, 'Terlaris'],
                ],
            ],
            [
                'nama_game' => 'Valorant',
                'publisher' => 'Riot Games',
                'label_akun' => 'Riot ID',
                'petunjuk_id' => 'Riot ID berupa nama dan tagline, contoh NamaKamu#1234. Tulis lengkap beserta tanda #.',
                'produk' => [
                    ['475 VP', 'VAL-475', 55000], ['1000 VP', 'VAL-1000', 110000, 'Terlaris'], ['2050 VP', 'VAL-2050', 220000],
                    ['3650 VP', 'VAL-3650', 385000], ['5350 VP', 'VAL-5350', 550000], ['11000 VP', 'VAL-11000', 1100000, 'Hemat'],
                ],
            ],
            [
                'nama_game' => 'Call of Duty Mobile',
                'publisher' => 'Activision',
                'label_akun' => 'Player UID',
                'petunjuk_id' => 'Ketuk foto profil di lobi. Player UID ada di bawah nama pemain.',
                'produk' => [
                    ['31 CP', 'CODM-31', 5000], ['63 CP', 'CODM-63', 10000], ['128 CP', 'CODM-128', 20000],
                    ['321 CP', 'CODM-321', 50000, 'Terlaris'], ['645 CP', 'CODM-645', 100000], ['1373 CP', 'CODM-1373', 200000],
                    ['2750 CP', 'CODM-2750', 400000], ['7000 CP', 'CODM-7000', 1000000, 'Hemat'],
                ],
            ],
        ];

        foreach ($katalog as $urutan => $item) {
            $game = Game::updateOrCreate(
                ['slug' => Str::slug($item['nama_game'])],
                [
                    'nama_game' => $item['nama_game'],
                    'publisher' => $item['publisher'],
                    'label_akun' => $item['label_akun'],
                    'label_server' => $item['label_server'] ?? null,
                    'pilihan_server' => $item['pilihan_server'] ?? null,
                    'butuh_server' => isset($item['label_server']),
                    'petunjuk_id' => $item['petunjuk_id'],
                    'urutan' => $urutan + 1,
                    'is_active' => true,
                ],
            );

            foreach ($item['produk'] as $produk) {
                [$namaPaket, $sku, $jual] = $produk;

                $game->produks()->updateOrCreate(
                    ['kode_sku' => $sku],
                    [
                        'nama_paket' => $namaPaket,
                        'label' => $produk[3] ?? null,
                        'harga_modal' => (int) (floor($jual * 0.95 / 100) * 100),
                        'harga_jual' => $jual,
                        'is_active' => true,
                    ],
                );
            }
        }
    }
}
