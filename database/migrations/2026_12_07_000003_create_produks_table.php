<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('produks', function (Blueprint $table) {
            $table->id();
            // restrictOnDelete: game yang sudah punya produk tidak bisa dihapus begitu saja
            $table->foreignId('game_id')->constrained()->restrictOnDelete();
            $table->string('nama_paket');
            $table->string('kode_sku', 50)->unique();
            // Rupiah tidak punya desimal -> simpan sebagai integer, JANGAN float
            $table->unsignedInteger('harga_modal');
            $table->unsignedInteger('harga_jual');
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['game_id', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('produks');
    }
};
