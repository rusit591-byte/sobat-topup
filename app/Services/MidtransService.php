<?php

namespace App\Services;

use App\Enums\MetodeBayar;
use App\Enums\StatusPembayaran;
use App\Exceptions\MidtransException;
use App\Models\Transaksi;
use App\Models\WebhookLog;
use Illuminate\Http\Client\HttpClientException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Integrasi Midtrans Snap.
 *
 * Alur:
 * 1. urlPembayaran()     -> minta halaman bayar (QRIS/VA/e-wallet) ke Midtrans, pembeli diarahkan ke sana.
 * 2. terimaNotifikasi()  -> Midtrans memberi kabar "sudah dibayar" ke /api/webhook/midtrans.
 * 3. sinkronkan()        -> cadangan: kita yang bertanya status ke Midtrans saat halaman pesanan dibuka
 *                           (berguna di laptop, karena Midtrans tidak bisa mengirim kabar ke localhost).
 *
 * Langkah 2 dan 3 sama-sama diteruskan ke PaymentWebhookService, jadi aturan
 * idempotensi, cek nominal, dan auto-ACC tetap SATU tempat.
 */
class MidtransService
{
    /** Jeda minimal antar cek status untuk transaksi yang sama (detik). */
    private const JEDA_CEK_STATUS = 10;

    public function __construct(private PaymentWebhookService $pembayaran) {}

    public function aktif(): bool
    {
        return filled(config('services.midtrans.server_key'));
    }

    // ---------- 1. Halaman pembayaran ----------

    /**
     * URL halaman bayar Snap. Dibuat sekali per transaksi lalu dipakai ulang,
     * karena Midtrans menolak order_id yang sama dipakai dua kali.
     *
     * @throws MidtransException
     */
    public function urlPembayaran(Transaksi $transaksi): string
    {
        if ($transaksi->payment_url) {
            return $transaksi->payment_url;
        }

        try {
            $respon = Http::withBasicAuth((string) config('services.midtrans.server_key'), '')
                ->acceptJson()
                ->timeout(15)
                ->post($this->urlSnap(), $this->dataSnap($transaksi));
        } catch (HttpClientException $e) {
            // Jaringan putus, DNS gagal, proxy menolak, dll.
            Log::warning('Midtrans tidak bisa dihubungi.', ['kode_transaksi' => $transaksi->kode_transaksi, 'error' => $e->getMessage()]);

            throw new MidtransException('Halaman pembayaran belum bisa dibuka. Periksa koneksi lalu coba lagi.', previous: $e);
        }

        $url = $respon->json('redirect_url');

        if ($respon->failed() || ! is_string($url) || ! str_starts_with($url, 'https://')) {
            Log::warning('Midtrans menolak membuat halaman pembayaran.', [
                'kode_transaksi' => $transaksi->kode_transaksi,
                'status' => $respon->status(),
                'pesan' => $respon->json('error_messages'),
            ]);

            throw new MidtransException('Halaman pembayaran belum bisa dibuka. Coba lagi sebentar lagi.');
        }

        $transaksi->forceFill(['payment_url' => $url])->save();

        return $url;
    }

    private function dataSnap(Transaksi $transaksi): array
    {
        $transaksi->loadMissing('produk.game', 'user');
        $produk = $transaksi->produk;
        $metode = MetodeBayar::tryFrom($transaksi->metode_bayar);

        return array_filter([
            'transaction_details' => [
                'order_id' => $transaksi->kode_transaksi,
                'gross_amount' => (int) $transaksi->total_harga,
            ],
            // Midtrans mewajibkan: harga x jumlah semua item = gross_amount.
            'item_details' => [[
                'id' => $produk->kode_sku,
                'price' => (int) $transaksi->harga_satuan,
                'quantity' => (int) $transaksi->jumlah,
                'name' => Str::limit($produk->game->nama_game.' - '.$produk->nama_paket, 50, ''),
            ]],
            'customer_details' => array_filter([
                'first_name' => Str::limit($transaksi->user?->name ?? 'Pembeli', 50, ''),
                'email' => $transaksi->email_kontak,
                'phone' => $transaksi->whatsapp_pembeli,
            ]),
            // Pembeli sudah memilih metode di toko kita -> langsung tampilkan metode itu saja.
            'enabled_payments' => $metode ? [$metode->kanalMidtrans()] : null,
            'expiry' => [
                'unit' => 'minutes',
                'duration' => max(1, (int) config('services.midtrans.expiry_menit', 60)),
            ],
            // Setelah bayar, tombol "kembali ke toko" di Midtrans membuka halaman pesanan ini.
            // (Unfinish & Error diatur di dashboard Midtrans -> /pembayaran/kembali)
            'callbacks' => [
                'finish' => route('pembayaran.kembali'),
            ],
        ]);
    }

    // ---------- 2. Notifikasi dari Midtrans ----------

    /**
     * Memproses notifikasi HTTP dari Midtrans.
     *
     * Keaslian dicek dengan signature_key = SHA512(order_id + status_code + gross_amount + ServerKey).
     * Hanya Midtrans (dan kita) yang tahu Server Key, jadi notifikasi palsu pasti ditolak.
     */
    public function terimaNotifikasi(array $data): WebhookResult
    {
        $serverKey = (string) config('services.midtrans.server_key');

        // Fail-closed: tanpa server key, tidak ada notifikasi yang dipercaya.
        if ($serverKey === '') {
            return new WebhookResult(503, 'Midtrans belum dikonfigurasi (MIDTRANS_SERVER_KEY kosong).');
        }

        foreach (['order_id', 'status_code', 'gross_amount', 'signature_key', 'transaction_status'] as $kolom) {
            if (! is_string($data[$kolom] ?? null) || $data[$kolom] === '') {
                return new WebhookResult(422, "Notifikasi tidak lengkap: {$kolom} tidak ada.");
            }
        }

        $harusnya = hash('sha512', $data['order_id'].$data['status_code'].$data['gross_amount'].$serverKey);

        if (! hash_equals($harusnya, $data['signature_key'])) {
            return new WebhookResult(403, 'Signature Midtrans tidak valid.');
        }

        return $this->terapkan($data);
    }

    // ---------- 3. Cek status (cadangan) ----------

    /**
     * Tanya status ke Midtrans untuk transaksi yang masih menunggu pembayaran.
     * Aman dipanggil setiap kali halaman pesanan dibuka: dibatasi sekali per 10 detik,
     * dan gangguan jaringan tidak pernah membuat halaman error.
     */
    public function sinkronkan(Transaksi $transaksi): ?WebhookResult
    {
        if (! $this->aktif()
            || ! $transaksi->payment_url
            || $transaksi->status_pembayaran !== StatusPembayaran::Pending
            || ! Cache::add('midtrans-cek:'.$transaksi->kode_transaksi, true, self::JEDA_CEK_STATUS)) {
            return null;
        }

        $jawaban = $this->tanyaStatus($transaksi);

        if ($jawaban === null || $jawaban['data'] === null) {
            return null;
        }

        return $this->terapkanHasilCek($jawaban['data']);
    }

    /**
     * Menanyakan status transaksi langsung ke API Midtrans.
     *
     * @return array{kode: string, data: array<string, mixed>|null}|null
     *         null = tidak bisa terhubung (coba lagi nanti);
     *         kode "404" = pembeli belum memilih cara bayar, jadi transaksinya belum ada di Midtrans.
     */
    public function tanyaStatus(Transaksi $transaksi): ?array
    {
        try {
            $respon = Http::withBasicAuth((string) config('services.midtrans.server_key'), '')
                ->acceptJson()
                ->timeout(8)
                ->get($this->urlApi().'/v2/'.rawurlencode($transaksi->kode_transaksi).'/status');
        } catch (HttpClientException $e) {
            Log::warning('Cek status Midtrans gagal: tidak bisa terhubung.', [
                'kode_transaksi' => $transaksi->kode_transaksi,
                'error' => $e->getMessage(),
            ]);

            return null;
        }

        $data = $respon->json();

        if ($respon->failed() || ! is_array($data) || ! isset($data['transaction_status'], $data['order_id'])) {
            $kode = (string) (is_array($data) ? ($data['status_code'] ?? $respon->status()) : $respon->status());

            // 404 = pembeli belum memilih cara bayar di halaman Midtrans: normal, tidak perlu dicatat.
            // Selain itu (mis. 401 kunci salah / izin kurang) dicatat supaya penyebabnya kelihatan di log.
            if ($kode !== '404') {
                Log::warning('Cek status Midtrans gagal.', [
                    'kode_transaksi' => $transaksi->kode_transaksi,
                    'http' => $respon->status(),
                    'status_code' => is_array($data) ? ($data['status_code'] ?? null) : null,
                    'pesan' => is_array($data) ? ($data['status_message'] ?? $data['error_messages'] ?? $data['message'] ?? null) : null,
                    // Potongan balasan Midtrans (tidak berisi kunci) untuk melacak penyebab penolakan.
                    'isi' => Str::limit($respon->body(), 300),
                ]);
            }

            return ['kode' => $kode, 'data' => null];
        }

        return ['kode' => (string) ($data['status_code'] ?? '200'), 'data' => $data];
    }

    /** Menerapkan jawaban tanyaStatus(). Data ini kita ambil sendiri lewat HTTPS + Server Key, jadi bisa dipercaya. */
    public function terapkanHasilCek(array $data): WebhookResult
    {
        return $this->terapkan($data, WebhookLog::SOURCE_MIDTRANS_CEK);
    }

    // ---------- Bersama ----------

    /** Terjemahkan status Midtrans ke status toko, lalu teruskan ke PaymentWebhookService. */
    private function terapkan(array $data, ?string $sumberLog = null): WebhookResult
    {
        $statusMidtrans = (string) $data['transaction_status'];

        $status = match ($statusMidtrans) {
            'settlement' => StatusPembayaran::Paid,
            // Kartu kredit: "capture" baru dianggap lunas jika lolos pemeriksaan fraud.
            'capture' => ($data['fraud_status'] ?? 'accept') === 'accept' ? StatusPembayaran::Paid : null,
            'expire' => StatusPembayaran::Expired,
            'cancel' => StatusPembayaran::Failed,
            // pending, deny (pembeli masih boleh mencoba cara lain), refund, dll -> tidak mengubah pesanan.
            default => null,
        };

        if ($status === null) {
            $hasil = new WebhookResult(
                200,
                "Status Midtrans \"{$statusMidtrans}\" dicatat, pesanan tidak berubah.",
                Transaksi::firstWhere('kode_transaksi', (string) $data['order_id']),
            );
        } else {
            $waktu = $data['settlement_time'] ?? $data['transaction_time'] ?? null;

            $hasil = $this->pembayaran->proses([
                'event_id' => ($data['transaction_id'] ?? $data['order_id']).':'.$statusMidtrans,
                'kode_transaksi' => (string) $data['order_id'],
                'status' => $status->value,
                // "61800.00" -> 61800
                'amount' => (int) round((float) $data['gross_amount']),
                'payment_ref' => (string) ($data['transaction_id'] ?? $data['order_id']),
                // Waktu dari Midtrans memakai WIB tanpa keterangan zona.
                'paid_at' => is_string($waktu) ? Carbon::parse($waktu, 'Asia/Jakarta')->toIso8601String() : null,
            ]);
        }

        if ($sumberLog !== null && $status !== null) {
            WebhookLog::catatPayload($data, $hasil->statusCode, $hasil->pesan, $hasil->transaksi?->id, $sumberLog,
                ($data['transaction_id'] ?? $data['order_id']).':'.$statusMidtrans);
        }

        return $hasil;
    }

    private function urlSnap(): string
    {
        return config('services.midtrans.is_production')
            ? 'https://app.midtrans.com/snap/v1/transactions'
            : 'https://app.sandbox.midtrans.com/snap/v1/transactions';
    }

    private function urlApi(): string
    {
        return config('services.midtrans.is_production')
            ? 'https://api.midtrans.com'
            : 'https://api.sandbox.midtrans.com';
    }
}
