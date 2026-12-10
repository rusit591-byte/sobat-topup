<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Alamat halaman pembayaran Midtrans (Snap) untuk transaksi ini.
 * Disimpan supaya tombol "Bayar sekarang" selalu membuka halaman yang SAMA,
 * bukan membuat tagihan baru setiap kali diklik.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('transaksis', function (Blueprint $table) {
            $table->string('payment_url')->nullable()->after('payment_ref');
        });
    }

    public function down(): void
    {
        Schema::table('transaksis', function (Blueprint $table) {
            $table->dropColumn('payment_url');
        });
    }
};
