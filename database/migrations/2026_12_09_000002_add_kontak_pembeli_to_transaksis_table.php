<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Pembelian tanpa login: transaksi boleh tidak punya user_id,
 * tapi WAJIB menyimpan kontak pembeli (email, WhatsApp opsional).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('transaksis', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->change();
            $table->string('email_pembeli')->nullable()->after('user_id');
            $table->string('whatsapp_pembeli', 20)->nullable()->after('email_pembeli');
        });
    }

    public function down(): void
    {
        Schema::table('transaksis', function (Blueprint $table) {
            $table->dropColumn(['email_pembeli', 'whatsapp_pembeli']);
            // Catatan: gagal jika masih ada transaksi tamu (user_id kosong).
            $table->foreignId('user_id')->nullable(false)->change();
        });
    }
};
