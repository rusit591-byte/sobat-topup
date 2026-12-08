<?php

namespace Tests\Feature\Admin;

use App\Enums\StatusPembayaran;
use App\Enums\StatusPesanan;
use App\Jobs\ProsesTopUp;
use App\Models\Game;
use App\Models\Produk;
use App\Models\Transaksi;
use App\Models\User;
use App\Models\WebhookLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class AdminTransaksiTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->admin = User::factory()->admin()->create();
    }

    public function test_filter_status_dan_game_bekerja(): void
    {
        $ml = Game::factory()->create();
        $ff = Game::factory()->create();
        $berhasilMl = Transaksi::factory()->success()->for(Produk::factory()->for($ml))->create();
        $pendingMl = Transaksi::factory()->for(Produk::factory()->for($ml))->create();
        $berhasilFf = Transaksi::factory()->success()->for(Produk::factory()->for($ff))->create();

        $this->actingAs($this->admin)
            ->get(route('admin.transaksi.index', ['status_pesanan' => 'success', 'game_id' => $ml->id]))
            ->assertOk()
            ->assertSee($berhasilMl->kode_transaksi)
            ->assertDontSee($pendingMl->kode_transaksi)
            ->assertDontSee($berhasilFf->kode_transaksi);
    }

    public function test_filter_tanggal_terbalik_ditolak(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.transaksi.index', ['dari' => '2026-12-10', 'sampai' => '2026-12-01']))
            ->assertSessionHasErrors('sampai');
    }

    public function test_admin_bisa_melihat_detail_transaksi_siapa_pun(): void
    {
        $transaksi = Transaksi::factory()->create();
        WebhookLog::create(['transaksi_id' => $transaksi->id, 'source' => 'payment_gateway', 'payload_json' => ['a' => 1], 'status_code' => 200, 'keterangan' => 'Pembayaran diterima']);

        $this->actingAs($this->admin)
            ->get(route('admin.transaksi.show', $transaksi))
            ->assertOk()
            ->assertSee($transaksi->target_user_id)
            ->assertSee('Pembayaran diterima');
    }

    public function test_override_status_tercatat_dengan_alasan(): void
    {
        $transaksi = Transaksi::factory()->create();

        $this->actingAs($this->admin)
            ->patch(route('admin.transaksi.update-status', $transaksi), [
                'status_pembayaran' => 'paid',
                'status_pesanan' => 'success',
                'serial_number' => 'SN-MANUAL-1',
                'alasan' => 'Pembeli kirim bukti transfer manual',
            ])
            ->assertRedirect(route('admin.transaksi.show', $transaksi));

        $transaksi->refresh();
        $this->assertSame(StatusPembayaran::Paid, $transaksi->status_pembayaran);
        $this->assertSame(StatusPesanan::Success, $transaksi->status_pesanan);
        $this->assertSame('SN-MANUAL-1', $transaksi->serial_number);
        $this->assertNotNull($transaksi->paid_at);
        $this->assertDatabaseHas('catatan_transaksis', ['transaksi_id' => $transaksi->id, 'user_id' => $this->admin->id]);
        $this->assertStringContainsString('bukti transfer', $transaksi->catatanTransaksis()->first()->isi_catatan);
    }

    public function test_override_tanpa_alasan_ditolak(): void
    {
        $transaksi = Transaksi::factory()->create();

        $this->actingAs($this->admin)
            ->patch(route('admin.transaksi.update-status', $transaksi), [
                'status_pembayaran' => 'paid',
                'status_pesanan' => 'success',
                'alasan' => '',
            ])
            ->assertSessionHasErrors('alasan');

        $this->assertSame(StatusPembayaran::Pending, $transaksi->fresh()->status_pembayaran);
    }

    public function test_kombinasi_status_tidak_masuk_akal_ditolak(): void
    {
        $transaksi = Transaksi::factory()->create();

        $this->actingAs($this->admin)
            ->patch(route('admin.transaksi.update-status', $transaksi), [
                'status_pembayaran' => 'pending',
                'status_pesanan' => 'success',
                'alasan' => 'Coba-coba saja',
            ])
            ->assertSessionHasErrors('status_pesanan');
    }

    public function test_pembeli_tidak_bisa_override_status_transaksinya_sendiri(): void
    {
        $transaksi = Transaksi::factory()->create();

        $this->actingAs($transaksi->user)
            ->patch(route('admin.transaksi.update-status', $transaksi), [
                'status_pembayaran' => 'paid',
                'status_pesanan' => 'success',
                'alasan' => 'Saya mau gratis',
            ])
            ->assertForbidden();

        $this->assertSame(StatusPembayaran::Pending, $transaksi->fresh()->status_pembayaran);
    }

    public function test_proses_ulang_pesanan_gagal_mengirim_job(): void
    {
        Queue::fake();
        $transaksi = Transaksi::factory()->paid()->create(['status_pesanan' => StatusPesanan::Failed]);

        $this->actingAs($this->admin)
            ->post(route('admin.transaksi.proses-ulang', $transaksi))
            ->assertRedirect(route('admin.transaksi.show', $transaksi));

        $this->assertSame(StatusPesanan::Processing, $transaksi->fresh()->status_pesanan);
        Queue::assertPushed(ProsesTopUp::class, 1);
    }

    public function test_proses_ulang_ditolak_jika_belum_dibayar(): void
    {
        Queue::fake();
        $transaksi = Transaksi::factory()->create();

        $this->actingAs($this->admin)
            ->post(route('admin.transaksi.proses-ulang', $transaksi))
            ->assertSessionHasErrors('status_pesanan');

        Queue::assertNothingPushed();
    }

    public function test_export_pdf_menghasilkan_file_pdf(): void
    {
        Transaksi::factory()->count(3)->success()->create();

        $response = $this->actingAs($this->admin)
            ->get(route('admin.transaksi.export-pdf', ['status_pesanan' => 'success']));

        $response->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', $response->getContent());
        $this->assertStringContainsString('laporan-transaksi-', $response->headers->get('content-disposition'));
    }

    public function test_halaman_log_webhook_bisa_dibuka_dan_payload_di_escape(): void
    {
        $log = WebhookLog::create([
            'source' => 'payment_gateway',
            'event_id' => 'evt_xss',
            'payload_json' => ['catatan' => '<script>alert(1)</script>'],
            'status_code' => 401,
            'keterangan' => 'Signature tidak valid.',
        ]);

        $this->actingAs($this->admin)
            ->get(route('admin.webhook-logs.index', ['status_code' => 401]))
            ->assertOk()
            ->assertSee('evt_xss');

        $this->actingAs($this->admin)
            ->get(route('admin.webhook-logs.show', $log))
            ->assertOk()
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee('&lt;script&gt;', false);
    }
}
