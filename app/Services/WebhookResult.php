<?php

namespace App\Services;

use App\Models\Transaksi;

/**
 * Hasil pemrosesan satu webhook: kode HTTP untuk dibalas ke gateway,
 * pesan untuk log, dan apakah pesanan perlu diproses otomatis.
 */
final readonly class WebhookResult
{
    public function __construct(
        public int $statusCode,
        public string $pesan,
        public ?Transaksi $transaksi = null,
        public bool $perluDiproses = false,
    ) {}
}
