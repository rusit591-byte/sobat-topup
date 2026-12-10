<?php

namespace Tests\Feature;

use App\Mail\PesananDibuat;
use App\Models\Game;
use App\Models\Produk;
use App\Models\Transaksi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class PembelianTamuTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Mail::fake();
    }

    private function produk(): Produk
    {
        return Produk::factory()
            ->for(Game::factory()->create(['butuh_server' => false]))
            ->create(['harga_modal' => 19500, 'harga_jual' => 21000]);
    }

    private function payload(Produk $produk, array $override = []): array
    {
        return array_merge([
            'produk_id' => $produk->id,
            'target_user_id' => '12345678',
            'metode_bayar' => 'qris',
            'email_pembeli' => 'Budi@Contoh.com ',
            'whatsapp_pembeli' => '0812-3456-7890',
        ], $override);
    }

    public function test_tamu_bisa_membeli_tanpa_login(): void
    {
        $response = $this->post('/order', $this->payload($this->produk()));

        $transaksi = Transaksi::firstOrFail();
        $response->assertRedirect(route('pesanan.show', $transaksi));

        $this->assertNull($transaksi->user_id);
        $this->assertSame('budi@contoh.com', $transaksi->email_pembeli);
        $this->assertSame('6281234567890', $transaksi->whatsapp_pembeli);
        $this->assertEquals(21000, $transaksi->total_harga);

        Mail::assertQueued(PesananDibuat::class, fn (PesananDibuat $mail) => $mail->hasTo('budi@contoh.com'));
    }

    public function test_tamu_wajib_mengisi_email(): void
    {
        $this->post('/order', $this->payload($this->produk(), ['email_pembeli' => '']))
            ->assertSessionHasErrors('email_pembeli');

        $this->assertDatabaseCount('transaksis', 0);
        Mail::assertNothingQueued();
    }

    public function test_nomor_whatsapp_tidak_valid_ditolak(): void
    {
        $this->post('/order', $this->payload($this->produk(), ['whatsapp_pembeli' => '12345']))
            ->assertSessionHasErrors('whatsapp_pembeli');
    }

    public function test_pembeli_login_memakai_email_akunnya(): void
    {
        $user = User::factory()->create(['email' => 'akun@contoh.com']);

        $this->actingAs($user)
            ->post('/order', $this->payload($this->produk(), ['email_pembeli' => null, 'whatsapp_pembeli' => null]))
            ->assertRedirect(route('riwayat.show', Transaksi::firstOrFail()));

        $this->assertSame('akun@contoh.com', Transaksi::first()->email_pembeli);
        Mail::assertQueued(PesananDibuat::class, fn (PesananDibuat $mail) => $mail->hasTo('akun@contoh.com'));
    }

    public function test_halaman_pesanan_publik_menyamarkan_email_dan_tanpa_form_catatan(): void
    {
        $transaksi = Transaksi::factory()->tamu()->create(['email_pembeli' => 'budi.santoso@contoh.com']);

        $this->get(route('pesanan.show', $transaksi))
            ->assertOk()
            ->assertSee($transaksi->kode_transaksi)
            ->assertSee('bu**********@contoh.com')
            ->assertDontSee('budi.santoso@contoh.com')
            ->assertDontSee('name="isi_catatan"', false);
    }

    public function test_cek_pesanan_dengan_kode_huruf_kecil_dan_spasi(): void
    {
        $transaksi = Transaksi::factory()->tamu()->create();

        $this->get(route('pesanan.cari', ['kode' => '  '.strtolower($transaksi->kode_transaksi).' ']))
            ->assertRedirect(route('pesanan.show', $transaksi));
    }

    public function test_kode_pesanan_tidak_dikenal_memberi_pesan_jelas(): void
    {
        $this->get(route('pesanan.cari', ['kode' => 'TRX-000000-NGASAL']))
            ->assertRedirect(route('pesanan.cari'))
            ->assertSessionHasErrors('kode');

        $this->get(route('pesanan.show', 'TRX-000000-NGASAL'))->assertNotFound();
    }

    public function test_pemilik_yang_login_diarahkan_ke_riwayat(): void
    {
        $transaksi = Transaksi::factory()->create();

        $this->actingAs($transaksi->user)
            ->get(route('pesanan.show', $transaksi))
            ->assertRedirect(route('riwayat.show', $transaksi));
    }

    public function test_pembuatan_pesanan_dibatasi_per_menit(): void
    {
        $produk = $this->produk();

        for ($i = 0; $i < 10; $i++) {
            $this->post('/order', $this->payload($produk))->assertRedirect();
        }

        $this->post('/order', $this->payload($produk))->assertTooManyRequests();
        $this->assertDatabaseCount('transaksis', 10);
    }

    public function test_admin_melihat_transaksi_tamu_beserta_kontaknya(): void
    {
        $admin = User::factory()->admin()->create();
        $transaksi = Transaksi::factory()->tamu()->create([
            'email_pembeli' => 'tamu@contoh.com',
            'whatsapp_pembeli' => '6281234567890',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.transaksi.index'))
            ->assertOk()
            ->assertSee('Tamu');

        $this->actingAs($admin)
            ->get(route('admin.transaksi.show', $transaksi))
            ->assertOk()
            ->assertSee('tamu@contoh.com')
            ->assertSee('wa.me/6281234567890', false);

        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk();
        $this->actingAs($admin)->get(route('admin.transaksi.export-pdf'))->assertOk();
    }

    public function test_isi_email_konfirmasi_berisi_kode_dan_tautan(): void
    {
        $transaksi = Transaksi::factory()->tamu()->create();

        $html = (new PesananDibuat($transaksi))->render();

        $this->assertStringContainsString($transaksi->kode_transaksi, $html);
        $this->assertStringContainsString(route('pesanan.show', $transaksi), $html);
    }
}
