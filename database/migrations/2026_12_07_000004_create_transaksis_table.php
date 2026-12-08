<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transaksis', function (Blueprint $table) {
            $table->id();
            $table->string('kode_transaksi', 30)->unique();

            // Riwayat transaksi tidak boleh hilang -> restrictOnDelete
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->foreignId('produk_id')->constrained()->restrictOnDelete();

            // ID akun di dalam game (bukan FK ke tabel users!). String karena
            // format ID tiap game berbeda-beda.
            $table->string('target_user_id', 50);
            $table->string('target_server_id', 50)->nullable();

            $table->unsignedSmallInteger('jumlah')->default(1);

            // SNAPSHOT harga saat order dibuat, supaya laporan omzet/profit
            // tidak berubah ketika harga produk diedit di kemudian hari.
            $table->unsignedInteger('harga_satuan');
            $table->unsignedInteger('harga_modal_satuan');
            $table->unsignedBigInteger('total_harga');

            $table->string('metode_bayar', 30);
            $table->string('payment_ref')->nullable()->index();

            // Nilai valid dijaga oleh Enum (StatusPembayaran & StatusPesanan)
            $table->string('status_pembayaran', 20)->default('pending');
            $table->string('status_pesanan', 20)->default('pending');

            $table->string('serial_number')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();

            $table->index(['status_pembayaran', 'status_pesanan']);
            $table->index(['user_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transaksis');
    }
};
