<?php

namespace Tests\Feature;

use App\Enums\StatusPembayaran;
use App\Enums\StatusPesanan;
use App\Jobs\ProsesTopUp;
use App\Models\Transaksi;
use App\Models\WebhookLog;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class PesananKedaluwarsaTest extends TestCase
{
    use RefreshDatabase;

    private const URL_STATUS = 'api.sandbox.midtrans.com/v2/*';

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.midtrans.expiry_menit' => 60]);
    }

    /** Pesanan menunggu pembayaran yang dibuat sekian menit lalu. */
    private function pesanan(int $menitLalu, array $atribut = []): Transaksi
    {
        return Transaksi::factory()->tamu()->create(array_merge(['created_at' => now()->subMinutes($menitLalu)], $atribut));
    }

    private function nyalakanMidtrans(): void
    {
        config(['services.midtrans.server_key' => 'SB-Mid-server-uji', 'services.midtrans.is_production' => false]);
    }

    public function test_pesanan_yang_lewat_batas_bayar_ditutup_dan_dicatat(): void
    {
        $lewat = $this->pesanan(90);

        $this->artisan('pesanan:tutup-kedaluwarsa')->assertSuccessful();

        $lewat->refresh();
        $this->assertSame(StatusPembayaran::Expired, $lewat->status_pembayaran);
        $this->assertSame(StatusPesanan::Failed, $lewat->status_pesanan);
        $this->assertDatabaseHas('webhook_logs', ['transaksi_id' => $lewat->id, 'source' => WebhookLog::SOURCE_SISTEM]);
    }

    public function test_pesanan_yang_masih_dalam_batas_atau_sudah_dibayar_tidak_disentuh(): void
    {
        // Batas bayar 60 menit + jeda 10 menit untuk notifikasi yang terlambat
        $masihBoleh = $this->pesanan(65);
        $sudahDibayar = $this->pesanan(300, ['status_pembayaran' => StatusPembayaran::Paid, 'status_pesanan' => StatusPesanan::Success]);

        $this->artisan('pesanan:tutup-kedaluwarsa')->assertSuccessful();

        $this->assertSame(StatusPembayaran::Pending, $masihBoleh->fresh()->status_pembayaran);
        $this->assertSame(StatusPembayaran::Paid, $sudahDibayar->fresh()->status_pembayaran);
        $this->assertSame(StatusPesanan::Success, $sudahDibayar->fresh()->status_pesanan);
    }

    public function test_belum_memilih_cara_bayar_di_midtrans_ikut_ditutup(): void
    {
        $this->nyalakanMidtrans();
        $pesanan = $this->pesanan(90, ['payment_url' => 'https://app.sandbox.midtrans.com/snap/v4/redirection/uji']);
        Http::fake([self::URL_STATUS => Http::response(['status_code' => '404', 'status_message' => "Transaction doesn't exist."], 404)]);

        $this->artisan('pesanan:tutup-kedaluwarsa')->assertSuccessful();

        $this->assertSame(StatusPembayaran::Expired, $pesanan->fresh()->status_pembayaran);
    }

    public function test_ternyata_sudah_dibayar_di_midtrans_maka_diproses_bukan_ditutup(): void
    {
        Queue::fake();
        $this->nyalakanMidtrans();
        $pesanan = $this->pesanan(90, ['payment_url' => 'https://app.sandbox.midtrans.com/snap/v4/redirection/uji']);
        Http::fake([self::URL_STATUS => Http::response([
            'transaction_id' => 'midtrans-trx-9',
            'order_id' => $pesanan->kode_transaksi,
            'status_code' => '200',
            'gross_amount' => $pesanan->total_harga.'.00',
            'transaction_status' => 'settlement',
            'settlement_time' => now()->format('Y-m-d H:i:s'),
        ])]);

        $this->artisan('pesanan:tutup-kedaluwarsa')->assertSuccessful();

        $this->assertSame(StatusPembayaran::Paid, $pesanan->fresh()->status_pembayaran);
        Queue::assertPushed(ProsesTopUp::class, 1);
    }

    public function test_midtrans_masih_menunggu_atau_tidak_bisa_dihubungi_maka_dicek_lagi_nanti(): void
    {
        $this->nyalakanMidtrans();
        $masihDitunggu = $this->pesanan(90, ['payment_url' => 'https://app.sandbox.midtrans.com/snap/v4/redirection/a']);
        $putus = $this->pesanan(95, ['payment_url' => 'https://app.sandbox.midtrans.com/snap/v4/redirection/b']);

        Http::fake(function ($request) use ($masihDitunggu) {
            if (str_contains($request->url(), $masihDitunggu->kode_transaksi)) {
                return Http::response([
                    'transaction_id' => 'midtrans-trx-8',
                    'order_id' => $masihDitunggu->kode_transaksi,
                    'status_code' => '201',
                    'gross_amount' => $masihDitunggu->total_harga.'.00',
                    'transaction_status' => 'pending',
                ]);
            }

            throw new ConnectionException('Koneksi terputus');
        });

        $this->artisan('pesanan:tutup-kedaluwarsa')->assertSuccessful();

        $this->assertSame(StatusPembayaran::Pending, $masihDitunggu->fresh()->status_pembayaran);
        $this->assertSame(StatusPembayaran::Pending, $putus->fresh()->status_pembayaran);
    }

    public function test_perintah_terjadwal_tiap_lima_menit(): void
    {
        $jadwal = collect(app(Schedule::class)->events())
            ->first(fn ($event) => str_contains((string) $event->command, 'pesanan:tutup-kedaluwarsa'));

        $this->assertNotNull($jadwal);
        $this->assertSame('*/5 * * * *', $jadwal->expression);
    }
}
