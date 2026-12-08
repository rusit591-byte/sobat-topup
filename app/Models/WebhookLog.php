<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class WebhookLog extends Model
{
    use HasFactory;

    public const SOURCE_PAYMENT = 'payment_gateway';

    protected $fillable = [
        'transaksi_id',
        'source',
        'event_id',
        'payload_json',
        'status_code',
        'keterangan',
    ];

    protected function casts(): array
    {
        return [
            'payload_json' => 'array',
        ];
    }

    public function transaksi(): BelongsTo
    {
        return $this->belongsTo(Transaksi::class);
    }

    /**
     * Mencatat SETIAP webhook yang masuk (diterima, ditolak, atau error)
     * sebagai jejak audit. Dipanggil dari middleware, form request, dan controller.
     */
    public static function catat(Request $request, int $statusCode, string $keterangan, ?int $transaksiId = null): self
    {
        $payload = $request->json()->all();
        $eventId = $payload['event_id'] ?? null;

        return self::create([
            'transaksi_id' => $transaksiId,
            'source' => self::SOURCE_PAYMENT,
            'event_id' => is_string($eventId) ? Str::limit($eventId, 100, '') : null,
            // Body yang bukan JSON tetap disimpan (dipotong) untuk investigasi.
            'payload_json' => $payload ?: ['raw' => Str::limit($request->getContent(), 2000)],
            'status_code' => $statusCode,
            'keterangan' => Str::limit($keterangan, 250),
        ]);
    }
}
