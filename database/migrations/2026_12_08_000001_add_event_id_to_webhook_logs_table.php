<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('webhook_logs', function (Blueprint $table) {
            // ID unik event dari payment gateway -> untuk melacak kiriman ulang (retry).
            $table->string('event_id', 100)->nullable()->after('source')->index();
            // Ringkasan hasil pemrosesan, tampil di panel admin (Tahap 6).
            $table->string('keterangan')->nullable()->after('status_code');
        });
    }

    public function down(): void
    {
        Schema::table('webhook_logs', function (Blueprint $table) {
            $table->dropIndex(['event_id']);
            $table->dropColumn(['event_id', 'keterangan']);
        });
    }
};
