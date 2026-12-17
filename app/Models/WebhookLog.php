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

    /** Notifikasi yang dikirim Midtrans ke /api/webhook/midtrans */
    public const SOURCE_MIDTRANS = 'midtrans';

    /** Status yang kita tanyakan sendiri ke API Midtrans (cadangan jika notifikasi tidak sampai) */
    public const SOURCE_MIDTRANS_CEK = 'midtrans_cek_status';

    /** Perubahan yang dibuat sistem sendiri, mis. menutup pesanan yang lewat batas waktu bayar */
    public const SOURCE_SISTEM = 'sistem';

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
    public static function catat(
        Request $request,
        int $statusCode,
        string $keterangan,
        ?int $transaksiId = null,
        string $source = self::SOURCE_PAYMENT,
        ?string $eventId = null,
    ): self {
        $payload = $request->json()->all();

        return self::catatPayload(
            // Body yang bukan JSON tetap disimpan (dipotong) untuk investigasi.
            $payload ?: ['raw' => Str::limit($request->getContent(), 2000)],
            $statusCode,
            $keterangan,
            $transaksiId,
            $source,
            $eventId ?? (is_string($payload['event_id'] ?? null) ? $payload['event_id'] : null),
        );
    }

    /** Sama seperti catat(), tapi dari data yang sudah berupa array (mis. hasil cek status). */
    public static function catatPayload(
        array $payload,
        int $statusCode,
        string $keterangan,
        ?int $transaksiId,
        string $source,
        ?string $eventId = null,
    ): self {
        // Signature tidak perlu ikut disimpan di log.
        unset($payload['signature_key']);

        return self::create([
            'transaksi_id' => $transaksiId,
            'source' => $source,
            'event_id' => $eventId !== null ? Str::limit($eventId, 100, '') : null,
            'payload_json' => $payload,
            'status_code' => $statusCode,
            'keterangan' => Str::limit($keterangan, 250),
        ]);
    }
}
