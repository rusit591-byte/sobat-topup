<?php

namespace Tests\Feature;

use App\Enums\StatusPembayaran;
use App\Enums\StatusPesanan;
use App\Jobs\ProsesTopUp;
use App\Models\Transaksi;
use App\Models\WebhookLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Queue;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class PaymentWebhookTest extends TestCase
{
    use RefreshDatabase;

    private const SECRET = 'rahasia-untuk-test';

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.payment_gateway.webhook_secret' => self::SECRET]);
    }

    private function payload(Transaksi $transaksi, array $override = []): array
    {
        return array_merge([
            'event_id' => 'evt_123',
            'kode_transaksi' => $transaksi->kode_transaksi,
            'status' => 'paid',
            'amount' => $transaksi->total_harga,
            'payment_ref' => 'PAY-TEST123',
            'paid_at' => now()->toIso8601String(),
        ], $override);
    }

    /** Mengirim body mentah + signature, persis seperti yang dilakukan payment gateway. */
    private function kirimWebhook(array $payload, ?string $signature = null): TestResponse
    {
        $body = json_encode($payload);

        return $this->call('POST', '/api/webhook/payment', server: [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_ACCEPT' => 'application/json',
            'HTTP_X_SIGNATURE' => $signature ?? hash_hmac('sha256', $body, self::SECRET),
        ], content: $body);
    }

    public function test_signature_salah_ditolak_dan_tetap_dicatat(): void
    {
        Queue::fake();
        $transaksi = Transaksi::factory()->create();

        $this->kirimWebhook($this->payload($transaksi), 'signature-palsu')
            ->assertUnauthorized();

        $this->assertSame(StatusPembayaran::Pending, $transaksi->fresh()->status_pembayaran);
        $this->assertDatabaseHas('webhook_logs', ['status_code' => 401, 'event_id' => 'evt_123']);
        Queue::assertNothingPushed();
    }

    public function test_body_diubah_setelah_ditandatangani_ditolak(): void
    {
        $transaksi = Transaksi::factory()->create();
        $asli = $this->payload($transaksi);
        $signatureAsli = hash_hmac('sha256', json_encode($asli), self::SECRET);

        // Penyerang mengganti nominal, tapi memakai signature dari body asli.
        $this->kirimWebhook([...$asli, 'amount' => 1], $signatureAsli)
            ->assertUnauthorized();
    }

    public function test_pembayaran_valid_mengubah_status_dan_memicu_job(): void
    {
        Queue::fake();
        $transaksi = Transaksi::factory()->create();

        $this->kirimWebhook($this->payload($transaksi))
            ->assertOk()
            ->assertJsonPath('kode_transaksi', $transaksi->kode_transaksi);

        $transaksi->refresh();
        $this->assertSame(StatusPembayaran::Paid, $transaksi->status_pembayaran);
        $this->assertSame(StatusPesanan::Processing, $transaksi->status_pesanan);
        $this->assertSame('PAY-TEST123', $transaksi->payment_ref);
        $this->assertNotNull($transaksi->paid_at);

        Queue::assertPushed(ProsesTopUp::class, fn (ProsesTopUp $job) => $job->transaksi->is($transaksi));
        $this->assertDatabaseHas('webhook_logs', [
            'transaksi_id' => $transaksi->id,
            'status_code' => 200,
        ]);
    }

    public function test_waktu_bayar_berzona_wib_disimpan_dengan_benar(): void
    {
        Queue::fake();
        $transaksi = Transaksi::factory()->create();

        $this->kirimWebhook($this->payload($transaksi, ['paid_at' => '2026-12-08T13:00:00+07:00']))
            ->assertOk();

        // 13:00 WIB == 06:00 UTC
        $this->assertTrue(
            $transaksi->fresh()->paid_at->equalTo(Carbon::parse('2026-12-08 06:00:00', 'UTC'))
        );
    }

    public function test_webhook_dikirim_ulang_tidak_diproses_dua_kali(): void
    {
        Queue::fake();
        $transaksi = Transaksi::factory()->create();

        $this->kirimWebhook($this->payload($transaksi))->assertOk();
        $this->kirimWebhook($this->payload($transaksi))
            ->assertOk()
            ->assertJsonPath('message', fn (string $pesan) => str_contains($pesan, 'Duplikat'));

        Queue::assertPushedTimes(ProsesTopUp::class, 1);
        $this->assertSame(2, WebhookLog::count());
    }

    public function test_nominal_tidak_sesuai_ditolak(): void
    {
        Queue::fake();
        $transaksi = Transaksi::factory()->create();

        $this->kirimWebhook($this->payload($transaksi, ['amount' => $transaksi->total_harga - 1000]))
            ->assertUnprocessable();

        $this->assertSame(StatusPembayaran::Pending, $transaksi->fresh()->status_pembayaran);
        Queue::assertNothingPushed();
    }

    public function test_kode_transaksi_tidak_dikenal_menghasilkan_404(): void
    {
        $this->kirimWebhook([
            'event_id' => 'evt_999',
            'kode_transaksi' => 'TRX-TIDAK-ADA',
            'status' => 'paid',
            'amount' => 10000,
            'payment_ref' => 'PAY-X',
        ])->assertNotFound();

        $this->assertDatabaseHas('webhook_logs', ['transaksi_id' => null, 'status_code' => 404]);
    }

    public function test_pembayaran_kedaluwarsa_menggagalkan_pesanan(): void
    {
        Queue::fake();
        $transaksi = Transaksi::factory()->create();

        $this->kirimWebhook($this->payload($transaksi, ['status' => 'expired', 'paid_at' => null]))
            ->assertOk();

        $transaksi->refresh();
        $this->assertSame(StatusPembayaran::Expired, $transaksi->status_pembayaran);
        $this->assertSame(StatusPesanan::Failed, $transaksi->status_pesanan);
        Queue::assertNothingPushed();
    }

    public function test_bayar_setelah_kedaluwarsa_ditandai_konflik(): void
    {
        Queue::fake();
        $transaksi = Transaksi::factory()->expired()->create();

        $this->kirimWebhook($this->payload($transaksi))->assertConflict();

        $this->assertSame(StatusPembayaran::Expired, $transaksi->fresh()->status_pembayaran);
        Queue::assertNothingPushed();
    }

    public function test_payload_tidak_lengkap_dibalas_422_json(): void
    {
        $this->kirimWebhook(['event_id' => 'evt_rusak'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['kode_transaksi', 'status', 'amount', 'payment_ref']);

        $this->assertDatabaseHas('webhook_logs', ['event_id' => 'evt_rusak', 'status_code' => 422]);
    }

    public function test_alur_lengkap_auto_acc_sampai_pesanan_berhasil(): void
    {
        // Tanpa Queue::fake(): di phpunit.xml QUEUE_CONNECTION=sync, jadi job langsung jalan.
        $transaksi = Transaksi::factory()->create(['target_user_id' => '12345678']);

        $this->kirimWebhook($this->payload($transaksi))->assertOk();

        $transaksi->refresh();
        $this->assertSame(StatusPembayaran::Paid, $transaksi->status_pembayaran);
        $this->assertSame(StatusPesanan::Success, $transaksi->status_pesanan);
        $this->assertNotNull($transaksi->serial_number);

        // Pembeli langsung melihat hasilnya di halaman detail.
        $this->withoutVite()
            ->actingAs($transaksi->user)
            ->get(route('riwayat.show', $transaksi))
            ->assertOk()
            ->assertSee('Top up berhasil dikirim')
            ->assertSee($transaksi->serial_number);
    }
}
