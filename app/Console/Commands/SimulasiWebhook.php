<?php

namespace App\Console\Commands;

use App\Enums\StatusPesanan;
use App\Models\Transaksi;
use Illuminate\Console\Command;
use Illuminate\Contracts\Http\Kernel as HttpKernel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * Berperan sebagai "payment gateway palsu" untuk demo & uji manual.
 *
 * Contoh:
 *   php artisan webhook:simulasi TRX-261208-AB12CD
 *   php artisan webhook:simulasi TRX-261208-AB12CD --status=expired
 *   php artisan webhook:simulasi TRX-261208-AB12CD --url=http://127.0.0.1:8000/api/webhook/payment
 */
class SimulasiWebhook extends Command
{
    protected $signature = 'webhook:simulasi
        {kode_transaksi : Kode transaksi, mis. TRX-261208-AB12CD}
        {--status=paid : paid, failed, atau expired}
        {--amount= : Nominal dibayar (default: total tagihan)}
        {--url= : Kirim lewat HTTP ke URL ini (default: diproses langsung di aplikasi)}';

    protected $description = 'Mengirim webhook pembayaran palsu yang sudah ditandatangani (HMAC) ke aplikasi';

    public function handle(HttpKernel $kernel): int
    {
        $secret = (string) config('services.payment_gateway.webhook_secret');

        if ($secret === '') {
            $this->error('PAYMENT_WEBHOOK_SECRET belum diisi di .env (jalankan: php artisan config:clear setelah mengisi).');

            return self::FAILURE;
        }

        $kode = $this->argument('kode_transaksi');
        $transaksi = Transaksi::where('kode_transaksi', $kode)->first();

        if ($transaksi === null && $this->option('amount') === null) {
            $this->error("Transaksi {$kode} tidak ditemukan. Pakai --amount kalau memang ingin menguji kode yang tidak ada.");

            return self::FAILURE;
        }

        $payload = [
            'event_id' => 'evt_'.Str::lower((string) Str::ulid()),
            'kode_transaksi' => $kode,
            'status' => $this->option('status'),
            'amount' => (int) ($this->option('amount') ?? $transaksi->total_harga),
            'payment_ref' => 'PAY-'.Str::upper(Str::random(10)),
            'paid_at' => $this->option('status') === 'paid' ? now()->toIso8601String() : null,
        ];

        $body = json_encode($payload, JSON_UNESCAPED_SLASHES);
        $signature = hash_hmac('sha256', $body, $secret);

        $this->line('<comment>Body:</comment> '.$body);
        $this->line('<comment>X-Signature:</comment> '.$signature);
        $this->newLine();

        [$statusCode, $respon] = $this->option('url')
            ? $this->kirimLewatHttp($this->option('url'), $body, $signature)
            : $this->kirimLangsung($kernel, $body, $signature);

        $this->line("<info>HTTP {$statusCode}</info> {$respon}");

        $menungguWorker = $transaksi?->fresh()->status_pesanan === StatusPesanan::Processing;

        if ($menungguWorker && config('queue.default') !== 'sync') {
            $this->newLine();
            $this->warn('Pesanan masuk antrean. Pastikan worker berjalan: php artisan queue:work');
        }

        return $statusCode < 300 ? self::SUCCESS : self::FAILURE;
    }

    /** @return array{int, string} */
    private function kirimLewatHttp(string $url, string $body, string $signature): array
    {
        $response = Http::withHeaders(['X-Signature' => $signature])
            ->acceptJson()
            ->withBody($body, 'application/json')
            ->post($url);

        return [$response->status(), $response->body()];
    }

    /**
     * Memproses request lewat HTTP kernel aplikasi ini sendiri (melewati route,
     * middleware signature, validasi, dan controller yang sama persis),
     * jadi tidak perlu menjalankan "php artisan serve".
     *
     * @return array{int, string}
     */
    private function kirimLangsung(HttpKernel $kernel, string $body, string $signature): array
    {
        $request = Request::create('/api/webhook/payment', 'POST', server: [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_ACCEPT' => 'application/json',
            'HTTP_X_SIGNATURE' => $signature,
        ], content: $body);

        $response = $kernel->handle($request);
        $kernel->terminate($request, $response);

        return [$response->getStatusCode(), (string) $response->getContent()];
    }
}
