<?php

namespace Tests\Feature;

use App\Enums\StatusPembayaran;
use App\Enums\StatusPesanan;
use App\Jobs\ProsesTopUp;
use App\Models\Game;
use App\Models\Produk;
use App\Models\Transaksi;
use App\Models\User;
use App\Models\WebhookLog;
use GuzzleHttp\Psr7\Response as Psr7Response;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response as HttpResponse;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class MidtransTest extends TestCase
{
    use RefreshDatabase;

    private const SERVER_KEY = 'SB-Mid-server-UJICOBA123';

    private const URL_SNAP = 'https://app.sandbox.midtrans.com/snap/v4/redirection/token-uji';

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Mail::fake();
        Http::preventStrayRequests();
        config(['services.midtrans.server_key' => self::SERVER_KEY, 'services.midtrans.is_production' => false]);
    }

    private ?Produk $produk = null;

    private function produk(): Produk
    {
        return $this->produk ??= Produk::factory()
            ->for(Game::factory()->create(['nama_game' => 'Free Fire', 'butuh_server' => false]))
            ->create(['nama_paket' => '70 Diamonds', 'kode_sku' => 'FF-70', 'harga_modal' => 9900, 'harga_jual' => 10500]);
    }

    private function transaksiTamu(array $atribut = []): Transaksi
    {
        return Transaksi::factory()->tamu()->for($this->produk())->create(array_merge([
            'email_pembeli' => 'budi@contoh.com',
            'metode_bayar' => 'qris',
        ], $atribut));
    }

    private function fakeSnap(): void
    {
        Http::fake([
            'app.sandbox.midtrans.com/snap/v1/transactions' => Http::response(['token' => 'token-uji', 'redirect_url' => self::URL_SNAP], 201),
        ]);
    }

    /** Notifikasi seperti yang dikirim Midtrans, lengkap dengan signature yang benar. */
    private function notifikasi(Transaksi $transaksi, string $status, array $ubah = []): array
    {
        $data = array_merge([
            'transaction_id' => 'midtrans-trx-1',
            'order_id' => $transaksi->kode_transaksi,
            'status_code' => $status === 'settlement' ? '200' : '202',
            'gross_amount' => $transaksi->total_harga.'.00',
            'transaction_status' => $status,
            'transaction_time' => '2026-12-10 11:00:00',
            'settlement_time' => '2026-12-10 11:01:30',
            'payment_type' => 'qris',
            'fraud_status' => 'accept',
        ], $ubah);

        $data['signature_key'] ??= hash('sha512', $data['order_id'].$data['status_code'].$data['gross_amount'].self::SERVER_KEY);

        return $data;
    }

    // ---------- Halaman pembayaran ----------

    public function test_tanpa_server_key_alur_lama_tetap_dipakai(): void
    {
        config(['services.midtrans.server_key' => null]);

        $this->post('/order', [
            'produk_id' => $this->produk()->id,
            'target_user_id' => '12345678',
            'metode_bayar' => 'qris',
            'email_pembeli' => 'budi@contoh.com',
        ])->assertRedirect(route('pesanan.show', Transaksi::firstOrFail()));

        Http::assertNothingSent();
    }

    public function test_order_langsung_diarahkan_ke_halaman_bayar_midtrans(): void
    {
        $this->fakeSnap();

        $this->post('/order', [
            'produk_id' => $this->produk()->id,
            'target_user_id' => '12345678',
            'metode_bayar' => 'mandiri_va',
            'email_pembeli' => 'budi@contoh.com',
            'whatsapp_pembeli' => '081234567890',
        ])->assertRedirect(self::URL_SNAP);

        $transaksi = Transaksi::firstOrFail();
        $this->assertSame(self::URL_SNAP, $transaksi->payment_url);

        Http::assertSent(function (HttpRequest $request) use ($transaksi) {
            return $request->url() === 'https://app.sandbox.midtrans.com/snap/v1/transactions'
                && $request->hasHeader('Authorization', 'Basic '.base64_encode(self::SERVER_KEY.':'))
                && $request['transaction_details'] === ['order_id' => $transaksi->kode_transaksi, 'gross_amount' => 10500]
                && $request['item_details'][0]['price'] * $request['item_details'][0]['quantity'] === 10500
                && $request['enabled_payments'] === ['echannel']
                && $request['customer_details']['phone'] === '6281234567890'
                && $request['callbacks']['finish'] === route('pembayaran.kembali');
        });
    }

    public function test_dana_dan_ovo_dibayar_lewat_qris(): void
    {
        $this->fakeSnap();
        $transaksi = $this->transaksiTamu(['metode_bayar' => 'dana']);

        $this->post(route('pesanan.bayar', $transaksi))->assertRedirect(self::URL_SNAP);

        Http::assertSent(fn (HttpRequest $request) => $request['enabled_payments'] === ['other_qris']);
    }

    public function test_halaman_bayar_yang_sama_dipakai_ulang(): void
    {
        $transaksi = $this->transaksiTamu();
        $transaksi->forceFill(['payment_url' => self::URL_SNAP])->save();

        $this->post(route('pesanan.bayar', $transaksi))->assertRedirect(self::URL_SNAP);

        Http::assertNothingSent();
    }

    public function test_midtrans_gagal_pesanan_tetap_tersimpan_dengan_pesan_jelas(): void
    {
        Http::fake(['app.sandbox.midtrans.com/*' => Http::response(['error_messages' => ['Access denied']], 401)]);
        $transaksi = $this->transaksiTamu();

        $this->post(route('pesanan.bayar', $transaksi))
            ->assertRedirect(route('pesanan.show', $transaksi))
            ->assertSessionHasErrors('bayar');

        $this->assertNull($transaksi->fresh()->payment_url);
        $this->assertSame(StatusPembayaran::Pending, $transaksi->fresh()->status_pembayaran);
    }

    public function test_jaringan_ke_midtrans_putus_tidak_membuat_halaman_error(): void
    {
        $gangguan = [
            new ConnectionException('cURL error 28: timeout'),
            // mis. proxy / firewall hosting menolak koneksi keluar
            new RequestException(new HttpResponse(new Psr7Response(403))),
        ];

        // Satu stub saja: Http::fake() berikutnya tidak menggantikan stub pertama.
        $error = null;
        Http::fake(function () use (&$error) {
            throw $error;
        });

        foreach ($gangguan as $error) {
            $transaksi = $this->transaksiTamu();
            $transaksi->forceFill(['payment_url' => null])->save();

            $this->post(route('pesanan.bayar', $transaksi))
                ->assertRedirect(route('pesanan.show', $transaksi))
                ->assertSessionHasErrors('bayar');

            // cek status juga tidak boleh error
            $transaksi->forceFill(['payment_url' => self::URL_SNAP])->save();
            $this->get(route('pesanan.show', $transaksi))->assertOk();
        }
    }

    public function test_pesanan_yang_sudah_dibayar_tidak_bisa_dibayar_lagi(): void
    {
        $transaksi = Transaksi::factory()->tamu()->paid()->for($this->produk())->create();

        $this->post(route('pesanan.bayar', $transaksi))->assertRedirect(route('pesanan.show', $transaksi));

        Http::assertNothingSent();
    }

    public function test_tombol_bayar_sekarang_tampil_saat_menunggu_pembayaran(): void
    {
        $transaksi = $this->transaksiTamu();

        $this->get(route('pesanan.show', $transaksi))
            ->assertOk()
            ->assertSee('Bayar sekarang')
            ->assertSee(route('pesanan.bayar', $transaksi));
    }

    // ---------- Kembali dari halaman Midtrans ----------

    public function test_kembali_dari_midtrans_selalu_ke_halaman_pesanan(): void
    {
        $transaksi = $this->transaksiTamu();
        $url = fn (array $q) => route('pembayaran.kembali', $q);

        // Gagal / error di Midtrans -> pesan jelas + tombol bayar lagi
        $this->get($url(['order_id' => $transaksi->kode_transaksi, 'status_code' => '400', 'transaction_status' => 'deny']))
            ->assertRedirect(route('pesanan.show', $transaksi))
            ->assertSessionHasErrors('bayar');

        // Selesai / ditutup -> diarahkan pulang tanpa error
        $this->get($url(['order_id' => strtolower($transaksi->kode_transaksi), 'status_code' => '201', 'transaction_status' => 'pending']))
            ->assertRedirect(route('pesanan.show', $transaksi))
            ->assertSessionHasNoErrors();

        // Parameter URL tidak mengubah status pesanan
        $this->get($url(['order_id' => $transaksi->kode_transaksi, 'status_code' => '200', 'transaction_status' => 'settlement']));
        $this->assertSame(StatusPembayaran::Pending, $transaksi->fresh()->status_pembayaran);

        // Kode tidak dikenal -> beranda
        $this->get($url(['order_id' => 'TRX-TIDAK-ADA']))->assertRedirect(route('home'));
    }

    public function test_pemilik_akun_kembali_dari_midtrans_ke_riwayat(): void
    {
        $user = User::factory()->create();
        $transaksi = Transaksi::factory()->for($user)->for($this->produk())->create();

        $this->actingAs($user)
            ->get(route('pembayaran.kembali', ['order_id' => $transaksi->kode_transaksi, 'status_code' => '200']))
            ->assertRedirect(route('riwayat.show', $transaksi));
    }

    // ---------- Notifikasi Midtrans ----------

    public function test_notifikasi_settlement_membayar_pesanan_dan_memicu_auto_acc(): void
    {
        Queue::fake();
        $transaksi = $this->transaksiTamu();

        $this->postJson('/api/webhook/midtrans', $this->notifikasi($transaksi, 'settlement'))->assertOk();

        $transaksi->refresh();
        $this->assertSame(StatusPembayaran::Paid, $transaksi->status_pembayaran);
        $this->assertSame(StatusPesanan::Processing, $transaksi->status_pesanan);
        $this->assertSame('midtrans-trx-1', $transaksi->payment_ref);
        $this->assertSame('2026-12-10 11:01:30', $transaksi->paid_at->setTimezone('Asia/Jakarta')->format('Y-m-d H:i:s'));
        Queue::assertPushed(ProsesTopUp::class, 1);

        $log = WebhookLog::latest('id')->firstOrFail();
        $this->assertSame(WebhookLog::SOURCE_MIDTRANS, $log->source);
        $this->assertSame('midtrans-trx-1:settlement', $log->event_id);
        $this->assertArrayNotHasKey('signature_key', $log->payload_json);
    }

    public function test_signature_palsu_ditolak(): void
    {
        Queue::fake();
        $transaksi = $this->transaksiTamu();

        $this->postJson('/api/webhook/midtrans', $this->notifikasi($transaksi, 'settlement', ['signature_key' => str_repeat('a', 128)]))
            ->assertForbidden();

        $this->assertSame(StatusPembayaran::Pending, $transaksi->fresh()->status_pembayaran);
        Queue::assertNothingPushed();
        $this->assertSame(403, WebhookLog::latest('id')->value('status_code'));
    }

    public function test_nominal_diubah_setelah_ditandatangani_ditolak(): void
    {
        Queue::fake();
        $transaksi = $this->transaksiTamu();
        $data = $this->notifikasi($transaksi, 'settlement');
        $data['gross_amount'] = '1.00';

        $this->postJson('/api/webhook/midtrans', $data)->assertForbidden();

        $this->assertSame(StatusPembayaran::Pending, $transaksi->fresh()->status_pembayaran);
    }

    public function test_tanpa_server_key_semua_notifikasi_ditolak(): void
    {
        $transaksi = $this->transaksiTamu();
        $data = $this->notifikasi($transaksi, 'settlement');
        config(['services.midtrans.server_key' => null]);

        $this->postJson('/api/webhook/midtrans', $data)->assertStatus(503);

        $this->assertSame(StatusPembayaran::Pending, $transaksi->fresh()->status_pembayaran);
    }

    public function test_notifikasi_ganda_hanya_diproses_sekali(): void
    {
        Queue::fake();
        $transaksi = $this->transaksiTamu();

        $this->postJson('/api/webhook/midtrans', $this->notifikasi($transaksi, 'settlement'))->assertOk();
        $this->postJson('/api/webhook/midtrans', $this->notifikasi($transaksi, 'settlement'))->assertOk();

        Queue::assertPushed(ProsesTopUp::class, 1);
    }

    public function test_status_kedaluwarsa_dan_batal_menutup_pesanan(): void
    {
        $kedaluwarsa = $this->transaksiTamu();
        $batal = $this->transaksiTamu();

        $this->postJson('/api/webhook/midtrans', $this->notifikasi($kedaluwarsa, 'expire'))->assertOk();
        $this->postJson('/api/webhook/midtrans', $this->notifikasi($batal, 'cancel'))->assertOk();

        $this->assertSame(StatusPembayaran::Expired, $kedaluwarsa->fresh()->status_pembayaran);
        $this->assertSame(StatusPembayaran::Failed, $batal->fresh()->status_pembayaran);
        $this->assertSame(StatusPesanan::Failed, $batal->fresh()->status_pesanan);
    }

    public function test_pending_ditolak_kartu_dan_fraud_challenge_tidak_mengubah_pesanan(): void
    {
        Queue::fake();
        $transaksi = $this->transaksiTamu();

        foreach ([['pending', []], ['deny', []], ['capture', ['fraud_status' => 'challenge']]] as [$status, $ubah]) {
            $this->postJson('/api/webhook/midtrans', $this->notifikasi($transaksi, $status, $ubah))->assertOk();
        }

        $this->assertSame(StatusPembayaran::Pending, $transaksi->fresh()->status_pembayaran);
        Queue::assertNothingPushed();
    }

    public function test_notifikasi_tidak_lengkap_dibalas_422(): void
    {
        $this->postJson('/api/webhook/midtrans', ['order_id' => 'TRX-1'])->assertStatus(422);

        $this->assertSame(422, WebhookLog::latest('id')->value('status_code'));
    }

    // ---------- Cek status (cadangan saat notifikasi tidak sampai, mis. di laptop) ----------

    public function test_halaman_pesanan_menanyakan_status_ke_midtrans(): void
    {
        Queue::fake();
        $transaksi = $this->transaksiTamu();
        $transaksi->forceFill(['payment_url' => self::URL_SNAP])->save();

        $status = $this->notifikasi($transaksi, 'settlement');
        unset($status['signature_key']);
        Http::fake(['api.sandbox.midtrans.com/v2/*' => Http::response($status)]);

        $this->get(route('pesanan.show', $transaksi))->assertOk()->assertDontSee('Bayar sekarang');

        $this->assertSame(StatusPembayaran::Paid, $transaksi->fresh()->status_pembayaran);
        Queue::assertPushed(ProsesTopUp::class, 1);
        Http::assertSent(fn (HttpRequest $r) => $r->url() === 'https://api.sandbox.midtrans.com/v2/'.$transaksi->kode_transaksi.'/status');
        $this->assertSame(WebhookLog::SOURCE_MIDTRANS_CEK, WebhookLog::latest('id')->value('source'));
    }

    public function test_cek_status_dibatasi_dan_aman_saat_belum_ada_transaksi_di_midtrans(): void
    {
        $transaksi = $this->transaksiTamu();
        $transaksi->forceFill(['payment_url' => self::URL_SNAP])->save();
        Http::fake(['api.sandbox.midtrans.com/v2/*' => Http::response(['status_code' => '404', 'status_message' => "Transaction doesn't exist."], 404)]);

        // Halaman memuat ulang tiap 5 detik -> Midtrans cukup ditanya sekali per 10 detik.
        $this->get(route('pesanan.show', $transaksi))->assertOk();
        $this->get(route('pesanan.show', $transaksi))->assertOk();

        Http::assertSentCount(1);
        $this->assertSame(StatusPembayaran::Pending, $transaksi->fresh()->status_pembayaran);
    }

    public function test_cek_status_yang_ditolak_midtrans_dicatat_di_log(): void
    {
        Log::spy();
        $ditolak = $this->transaksiTamu();
        $ditolak->forceFill(['payment_url' => self::URL_SNAP])->save();
        $belumPilih = $this->transaksiTamu();
        $belumPilih->forceFill(['payment_url' => self::URL_SNAP])->save();

        Http::fake([
            'api.sandbox.midtrans.com/v2/'.$ditolak->kode_transaksi.'/status' => Http::response(['status_code' => '401', 'status_message' => 'Unauthorized'], 401),
            'api.sandbox.midtrans.com/v2/'.$belumPilih->kode_transaksi.'/status' => Http::response(['status_code' => '404', 'status_message' => "Transaction doesn't exist."], 200),
        ]);

        $this->get(route('pesanan.show', $ditolak))->assertOk();
        $this->get(route('pesanan.show', $belumPilih))->assertOk();

        // Hanya penolakan (401) yang dicatat; 404 itu normal.
        Log::shouldHaveReceived('warning')->once()->withArgs(fn ($pesan, $konteks) => $pesan === 'Cek status Midtrans gagal.' && $konteks['http'] === 401);
    }

    public function test_belum_membuka_halaman_bayar_tidak_perlu_cek_status(): void
    {
        $transaksi = $this->transaksiTamu();

        $this->get(route('pesanan.show', $transaksi))->assertOk();

        Http::assertNothingSent();
    }

    public function test_pemilik_akun_kembali_ke_riwayat_dengan_pesan_error(): void
    {
        Http::fake(['app.sandbox.midtrans.com/*' => Http::response([], 500)]);
        $user = User::factory()->create();
        $transaksi = Transaksi::factory()->for($user)->for($this->produk())->create();

        $this->actingAs($user)
            ->post(route('pesanan.bayar', $transaksi))
            ->assertRedirect(route('riwayat.show', $transaksi))
            ->assertSessionHasErrors('bayar');
    }
}
