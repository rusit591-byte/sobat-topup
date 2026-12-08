<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('webhook_logs', function (Blueprint $table) {
            $table->id();
            // Nullable: webhook dengan kode transaksi tak dikenal / signature
            // palsu tetap harus tercatat sebagai jejak audit.
            $table->foreignId('transaksi_id')->nullable()->constrained()->nullOnDelete();
            $table->string('source', 50)->index();
            $table->json('payload_json');
            $table->unsignedSmallInteger('status_code')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('webhook_logs');
    }
};
