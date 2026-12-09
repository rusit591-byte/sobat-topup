<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('games', function (Blueprint $table) {
            $table->string('publisher', 100)->nullable()->after('slug');
            // Nama kolom ID yang tampil ke pembeli, mis. "Player ID", "Riot ID"
            $table->string('label_akun', 30)->nullable()->after('butuh_server');
            // Mis. "Zone ID" (Mobile Legends) atau "Server" (Genshin)
            $table->string('label_server', 30)->nullable()->after('label_akun');
            // Jika diisi, server dipilih dari daftar (dropdown), bukan diketik bebas
            $table->json('pilihan_server')->nullable()->after('label_server');
            $table->string('petunjuk_id')->nullable()->after('pilihan_server');
            // Urutan tampil di beranda (kecil = lebih dulu)
            $table->unsignedSmallInteger('urutan')->default(0)->after('is_active');
        });

        Schema::table('produks', function (Blueprint $table) {
            // Penanda kecil di ubin nominal, mis. "Terlaris", "Hemat"
            $table->string('label', 20)->nullable()->after('nama_paket');
        });
    }

    public function down(): void
    {
        Schema::table('games', function (Blueprint $table) {
            $table->dropColumn(['publisher', 'label_akun', 'label_server', 'pilihan_server', 'petunjuk_id', 'urutan']);
        });

        Schema::table('produks', function (Blueprint $table) {
            $table->dropColumn('label');
        });
    }
};
