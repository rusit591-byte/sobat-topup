<?php

namespace Tests\Feature\Api;

use App\Enums\StatusPembayaran;
use App\Enums\StatusPesanan;
use App\Mail\PesananDibuat;
use App\Models\Game;
use App\Models\Produk;
use App\Models\Transaksi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class PesananApiTest extends TestCase
{
    use RefreshDatabase;

    private const URL_SNAP = 'https://app.sandbox.midtrans.com/snap/v4/redirection/token-api';

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
    }

    private function produk(): Produk
    {
        return Produk::factory()
            ->for(Game::factory()->create(['butuh_server' => false]))
            ->create(['nama_paket' => '70 Diamonds', 'harga_modal' => 9900, 'harga_jual' => 10500]);
    }

    private function dataPesanan(array $ubah = []): array
    {
        return array_merge([
            'produk_id' => $this->produk()->id,
            'target_user_id' => '12345678',
            'metode_bayar' => 'qris',
            'email_pembeli' => 'Budi@Contoh.com',
        ], $ubah);
    }

    private function nyalakanMidtrans(): void
    {
        config(['services.midtrans.server_key' => 'SB-Mid-server-api', 'services.midtrans.is_production' => false]);
        Http::fake(['app.sandbox.midtrans.com/snap/v1/transactions' => Http::response(['token' => 'token-api', 'redirect_url' => self::URL_SNAP], 201)]);
    }

    public function test_tamu_bisa_membuat_pesanan_dan_harga_dihitung_server(): void
    {
        $respon = $this->postJson('/api/v1/pesanan', $this->dataPesanan(['total_harga' => 1, 'harga_satuan' => 1]))
            ->assertCreated()
            ->assertJsonPath('data.produk', '70 Diamonds')
            ->assertJsonPath('data.total_harga', 10500)
            ->assertJsonPath('data.status_pembayaran.kode', 'pending')
            ->assertJsonPath('data.email', 'bu***@contoh.com')
            ->assertJsonPath('pembayaran.url', null);

        $transaksi = Transaksi::firstWhere('kode_transaksi', $respon->json('data.kode'));
        $this->assertNull($transaksi->user_id);
        $this->assertSame(10500, (int) $transaksi->total_harga);
        $this->assertSame('budi@contoh.com', $transaksi->email_pembeli);
        Mail::assertQueued(PesananDibuat::class);
    }

    public function test_midtrans_aktif_langsung_memberi_link_pembayaran(): void
    {
        $this->nyalakanMidtrans();

        $this->postJson('/api/v1/pesanan', $this->dataPesanan())
            ->assertCreated()
            ->assertJsonPath('data.bisa_dibayar', true)
            ->assertJsonPath('pembayaran.url', self::URL_SNAP);
    }

    public function test_isian_salah_dibalas_422_berbahasa_indonesia(): void
    {
        $this->postJson('/api/v1/pesanan', $this->dataPesanan(['email_pembeli' => null, 'target_user_id' => null]))
            ->assertUnprocessable()
            ->assertJsonPath('errors.email_pembeli.0', 'Email wajib diisi supaya kode pesanan bisa kami kirim.')
            ->assertJsonPath('errors.target_user_id.0', 'ID akun wajib diisi.');
    }

    public function test_pesanan_dari_pengguna_yang_login_tercatat_di_akunnya(): void
    {
        $user = User::factory()->create(['email' => 'sari@contoh.com']);

        // Token sungguhan di header, seperti yang dikirim aplikasi
        $respon = $this->withToken($user->createToken('HP')->plainTextToken)
            ->postJson('/api/v1/pesanan', $this->dataPesanan(['email_pembeli' => null]))
            ->assertCreated()
            ->assertJsonPath('data.email', 'sari@contoh.com');

        $this->assertSame($user->id, Transaksi::firstWhere('kode_transaksi', $respon->json('data.kode'))->user_id);
    }

    public function test_cek_status_publik_menyamarkan_email_dan_kode_voucher(): void
    {
        $voucher = Produk::factory()->for(Game::factory()->voucher()->create())->create();
        $transaksi = Transaksi::factory()->tamu()->for($voucher)->success()
            ->create(['email_pembeli' => 'budi@contoh.com', 'serial_number' => 'ABCD-EFGH-JKLM-NPQR']);

        $this->getJson('/api/v1/pesanan/'.strtolower($transaksi->kode_transaksi))
            ->assertOk()
            ->assertJsonPath('data.kode', $transaksi->kode_transaksi)
            ->assertJsonPath('data.status_pesanan.kode', 'success')
            ->assertJsonPath('data.email', 'bu***@contoh.com')
            ->assertJsonPath('data.kode_voucher', null)
            ->assertJsonPath('data.kode_voucher_samaran', 'ABCD-****-****-NPQR')
            ->assertDontSee('EFGH');
    }

    public function test_kode_voucher_hanya_dibuka_dengan_email_pembeli(): void
    {
        $voucher = Produk::factory()->for(Game::factory()->voucher()->create())->create();
        $transaksi = Transaksi::factory()->tamu()->for($voucher)->success()
            ->create(['email_pembeli' => 'budi@contoh.com', 'serial_number' => 'ABCD-EFGH-JKLM-NPQR']);
        $url = "/api/v1/pesanan/{$transaksi->kode_transaksi}/buka-kode";

        $this->postJson($url, ['email' => 'orang@lain.com'])
            ->assertUnprocessable()
            ->assertJsonPath('errors.email.0', 'Email tidak cocok dengan email pembeli pesanan ini.');

        $this->postJson($url, ['email' => ' BUDI@contoh.com '])
            ->assertOk()
            ->assertJsonPath('data.kode_voucher', 'ABCD-EFGH-JKLM-NPQR');
    }

    public function test_kode_pesanan_tidak_dikenal_dibalas_404(): void
    {
        $this->getJson('/api/v1/pesanan/TRX-000000-XXXXXX')
            ->assertNotFound()
            ->assertJsonPath('message', 'Kode pesanan tidak ditemukan.');
    }

    public function test_link_bayar_hanya_untuk_pesanan_yang_menunggu_pembayaran(): void
    {
        $this->nyalakanMidtrans();
        $menunggu = Transaksi::factory()->tamu()->for($this->produk())->create(['email_pembeli' => 'budi@contoh.com']);
        $lunas = Transaksi::factory()->tamu()->for($menunggu->produk)->success()->create();

        $this->postJson("/api/v1/pesanan/{$menunggu->kode_transaksi}/bayar")
            ->assertOk()
            ->assertJsonPath('data.url', self::URL_SNAP);

        $this->postJson("/api/v1/pesanan/{$lunas->kode_transaksi}/bayar")
            ->assertStatus(409)
            ->assertJsonPath('message', 'Pesanan ini sudah tidak menunggu pembayaran.');

        $this->assertSame(StatusPembayaran::Paid, $lunas->fresh()->status_pembayaran);
        $this->assertSame(StatusPesanan::Success, $lunas->fresh()->status_pesanan);
    }

    public function test_pembuatan_pesanan_dibatasi_per_menit(): void
    {
        $data = $this->dataPesanan();

        for ($i = 0; $i < 10; $i++) {
            $this->postJson('/api/v1/pesanan', $data)->assertCreated();
        }

        $this->postJson('/api/v1/pesanan', $data)
            ->assertStatus(429)
            ->assertJsonPath('message', 'Terlalu banyak percobaan. Tunggu sebentar, lalu coba lagi.');
    }
}
