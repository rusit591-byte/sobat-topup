<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Katalog sekarang berisi dua jenis produk:
 * - top up game (butuh ID akun), dan
 * - voucher / gift card (pembeli menerima kode, tanpa ID akun).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('games', function (Blueprint $table) {
            // mobile | pc | voucher (nilai valid dijaga Enum KategoriGame)
            $table->string('kategori', 20)->default('mobile')->after('slug')->index();
            // Langkah menukarkan kode voucher, mis. "Buka roblox.com/redeem ..."
            $table->text('cara_pakai')->nullable()->after('petunjuk_id');
        });

        Schema::table('transaksis', function (Blueprint $table) {
            // Pembelian voucher tidak punya ID akun tujuan.
            $table->string('target_user_id', 50)->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('transaksis', function (Blueprint $table) {
            // Catatan: gagal jika sudah ada transaksi voucher (target kosong).
            $table->string('target_user_id', 50)->nullable(false)->change();
        });

        Schema::table('games', function (Blueprint $table) {
            $table->dropIndex(['kategori']);
            $table->dropColumn(['kategori', 'cara_pakai']);
        });
    }
};
