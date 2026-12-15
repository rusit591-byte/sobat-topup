<?php

namespace Tests\Feature;

use App\Enums\KategoriGame;
use App\Enums\StatusPesanan;
use App\Jobs\ProsesTopUp;
use App\Mail\PesananBerhasil;
use App\Models\Game;
use App\Models\Produk;
use App\Models\Transaksi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/**
 * Voucher / gift card (Steam Wallet, Roblox, ...):
 * dibeli tanpa ID akun, hasilnya KODE yang dikirim ke pembeli.
 */
class VoucherTest extends TestCase
{
    use RefreshDatabase;

    private const KODE = 'ABCD-EFGH-JKLM-WXYZ';

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Mail::fake();
    }

    private function produkVoucher(): Produk
    {
        return Produk::factory()
            ->for(Game::factory()->voucher()->create(['nama_game' => 'Steam Wallet (IDR)', 'slug' => 'steam-wallet-idr']))
            ->create(['nama_paket' => 'Steam Wallet IDR 60.000', 'harga_modal' => 59900, 'harga_jual' => 61800]);
    }

    /** Transaksi voucher tamu yang sudah sukses dan sudah punya kode. */
    private function voucherSukses(): Transaksi
    {
        $transaksi = Transaksi::factory()->tamu()->paid()
            ->for($this->produkVoucher())
            ->create(['email_pembeli' => 'budi@contoh.com', 'target_user_id' => null, 'target_server_id' => null]);

        $transaksi->forceFill(['status_pesanan' => StatusPesanan::Success, 'serial_number' => self::KODE])->save();

        return $transaksi;
    }

    public function test_tamu_bisa_membeli_voucher_tanpa_id_akun(): void
    {
        $response = $this->post('/order', [
            'produk_id' => $this->produkVoucher()->id,
            'metode_bayar' => 'qris',
            'email_pembeli' => 'budi@contoh.com',
        ]);

        $transaksi = Transaksi::firstOrFail();
        $response->assertSessionHasNoErrors()->assertRedirect(route('pesanan.show', $transaksi));

        $this->assertNull($transaksi->target_user_id);
        $this->assertNull($transaksi->target_server_id);
        $this->assertEquals(61800, $transaksi->total_harga);
    }

    public function test_id_akun_yang_dikirim_untuk_voucher_diabaikan(): void
    {
        $this->post('/order', [
            'produk_id' => $this->produkVoucher()->id,
            'target_user_id' => '12345678',
            'target_server_id' => '1234',
            'metode_bayar' => 'qris',
            'email_pembeli' => 'budi@contoh.com',
        ])->assertSessionHasNoErrors();

        $this->assertNull(Transaksi::firstOrFail()->target_user_id);
    }

    public function test_top_up_game_tetap_wajib_id_akun(): void
    {
        $produk = Produk::factory()->for(Game::factory()->create(['butuh_server' => false]))->create();

        $this->post('/order', [
            'produk_id' => $produk->id,
            'metode_bayar' => 'qris',
            'email_pembeli' => 'budi@contoh.com',
        ])->assertSessionHasErrors('target_user_id');

        $this->assertDatabaseCount('transaksis', 0);
    }

    public function test_job_mengirim_kode_voucher_dan_email_berisi_kode(): void
    {
        $transaksi = Transaksi::factory()->tamu()->paid()
            ->for($this->produkVoucher())
            ->create(['email_pembeli' => 'budi@contoh.com', 'target_user_id' => null, 'target_server_id' => null]);

        ProsesTopUp::dispatchSync($transaksi);

        $transaksi->refresh();
        $this->assertSame(StatusPesanan::Success, $transaksi->status_pesanan);
        $this->assertMatchesRegularExpression('/^[A-Z2-9]{4}(-[A-Z2-9]{4}){3}$/', $transaksi->serial_number);

        Mail::assertQueued(PesananBerhasil::class, function (PesananBerhasil $mail) use ($transaksi) {
            return $mail->hasTo('budi@contoh.com')
                && str_contains($mail->render(), $transaksi->serial_number);
        });
    }

    public function test_halaman_publik_menyamarkan_kode_voucher(): void
    {
        $transaksi = $this->voucherSukses();

        $this->get(route('pesanan.show', $transaksi))
            ->assertOk()
            ->assertSee('Kode voucher siap dipakai')
            ->assertSee('ABCD-****-****-WXYZ')
            ->assertDontSee(self::KODE);
    }

    public function test_kode_voucher_terbuka_setelah_email_pembeli_dicocokkan(): void
    {
        $transaksi = $this->voucherSukses();

        $this->post(route('pesanan.buka-kode', $transaksi), ['email_konfirmasi' => ' Budi@Contoh.com'])
            ->assertRedirect(route('pesanan.show', $transaksi));

        $this->get(route('pesanan.show', $transaksi))
            ->assertOk()
            ->assertSee(self::KODE)
            ->assertSee('Cara pakai');
    }

    public function test_email_yang_salah_tidak_membuka_kode(): void
    {
        $transaksi = $this->voucherSukses();

        $this->post(route('pesanan.buka-kode', $transaksi), ['email_konfirmasi' => 'orang.lain@contoh.com'])
            ->assertSessionHasErrors('email_konfirmasi');

        $this->get(route('pesanan.show', $transaksi))->assertDontSee(self::KODE);
    }

    public function test_tebak_email_dibatasi(): void
    {
        $transaksi = $this->voucherSukses();

        foreach (range(1, 5) as $i) {
            $this->post(route('pesanan.buka-kode', $transaksi), ['email_konfirmasi' => "tebak{$i}@contoh.com"]);
        }

        $this->post(route('pesanan.buka-kode', $transaksi), ['email_konfirmasi' => 'budi@contoh.com'])
            ->assertStatus(429);
    }

    public function test_halaman_pesanan_yang_dimuat_ulang_tidak_menghabiskan_jatah_lain(): void
    {
        $transaksi = $this->voucherSukses();

        // Halaman pesanan memuat ulang otomatis tiap 5 detik = 12 kali per menit.
        foreach (range(1, 12) as $i) {
            $this->get(route('pesanan.show', $transaksi))->assertOk();
        }

        $this->post(route('pesanan.buka-kode', $transaksi), ['email_konfirmasi' => 'budi@contoh.com'])
            ->assertRedirect(route('pesanan.show', $transaksi));

        $this->post('/order', [
            'produk_id' => $transaksi->produk_id,
            'metode_bayar' => 'qris',
            'email_pembeli' => 'budi@contoh.com',
        ])->assertSessionHasNoErrors()->assertRedirect();
    }

    public function test_pemilik_akun_langsung_melihat_kode_di_riwayat(): void
    {
        $user = User::factory()->create();
        $transaksi = Transaksi::factory()->paid()->for($user)->for($this->produkVoucher())
            ->create(['target_user_id' => null, 'target_server_id' => null]);
        $transaksi->forceFill(['status_pesanan' => StatusPesanan::Success, 'serial_number' => self::KODE])->save();

        $this->actingAs($user)
            ->get(route('riwayat.show', $transaksi))
            ->assertOk()
            ->assertSee(self::KODE);
    }

    public function test_halaman_voucher_tidak_meminta_id_akun(): void
    {
        $produk = $this->produkVoucher();

        $this->get(route('catalog.show', $produk->game))
            ->assertOk()
            ->assertSee('Beli Steam Wallet (IDR)')
            ->assertSee('Cara pakai voucher')
            ->assertDontSee('Masukkan data akun')
            ->assertDontSee('name="target_user_id"', false);
    }

    public function test_beranda_menampilkan_filter_kategori_dan_voucher(): void
    {
        $this->produkVoucher();
        Produk::factory()->for(Game::factory()->create(['nama_game' => 'Free Fire']))->create();

        $this->get('/')
            ->assertOk()
            ->assertSee('Steam Wallet (IDR)')
            ->assertSee('Free Fire')
            ->assertSeeInOrder([
                'Semua <span class="font-medium opacity-75">2</span>',
                'Game HP <span class="font-medium opacity-75">1</span>',
                'Voucher <span class="font-medium opacity-75">1</span>',
            ], false);
    }

    public function test_admin_bisa_menambah_voucher_tanpa_server(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post(route('admin.games.store'), [
            'nama_game' => 'Google Play',
            'kategori' => 'voucher',
            'butuh_server' => '1',
            'pilihan_server' => 'Asia, Europe',
            'cara_pakai' => 'Buka Play Store, lalu tukarkan kode.',
            'is_active' => '1',
        ])->assertRedirect(route('admin.games.index'));

        $game = Game::where('slug', 'google-play')->firstOrFail();
        $this->assertSame(KategoriGame::Voucher, $game->kategori);
        $this->assertFalse($game->butuh_server);
        $this->assertNull($game->pilihan_server);
        $this->assertSame('Buka Play Store, lalu tukarkan kode.', $game->cara_pakai);
    }
}
