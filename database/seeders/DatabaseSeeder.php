<?php

namespace Database\Seeders;

use App\Models\Produk;
use App\Models\Transaksi;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Akun demo (password: "password") -> HANYA untuk lingkungan lokal!
        User::factory()->admin()->create([
            'name' => 'Admin Sobat',
            'email' => 'admin@sobattopup.test',
        ]);

        $pembeli = User::factory()->create([
            'name' => 'Pembeli Demo',
            'email' => 'user@sobattopup.test',
        ]);

        $users = User::factory(4)->create()->push($pembeli);

        $this->call(GameSeeder::class);

        // Transaksi dummy memakai produk & user yang sudah ada (recycle),
        // bukan membuat game/produk/user baru untuk setiap transaksi.
        $dasar = Transaksi::factory()
            ->recycle(Produk::all())
            ->recycle($users);

        $dasar->count(15)->success()->create();
        $dasar->count(3)->paid()->create();
        $dasar->count(5)->create();
        $dasar->count(3)->expired()->create();

        // Pembeli tanpa akun (beli sebagai tamu)
        $dasar->count(6)->tamu()->success()->create();
        $dasar->count(2)->tamu()->create();
    }
}
