<?php

namespace Tests\Feature;

use App\Enums\StatusPesanan;
use App\Jobs\ProsesTopUp;
use App\Models\Transaksi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProsesTopUpJobTest extends TestCase
{
    use RefreshDatabase;

    public function test_pesanan_diproses_menjadi_berhasil_dengan_serial_number(): void
    {
        $transaksi = Transaksi::factory()->paid()->create(['target_user_id' => '12345678']);

        ProsesTopUp::dispatch($transaksi);

        $transaksi->refresh();
        $this->assertSame(StatusPesanan::Success, $transaksi->status_pesanan);
        $this->assertStringStartsWith('SN', $transaksi->serial_number);
    }

    public function test_job_tidak_memproses_ulang_pesanan_yang_sudah_selesai(): void
    {
        $transaksi = Transaksi::factory()->success()->create();
        $serialLama = $transaksi->serial_number;

        ProsesTopUp::dispatch($transaksi);

        $this->assertSame($serialLama, $transaksi->fresh()->serial_number);
    }

    public function test_akun_tujuan_tidak_ditemukan_membuat_pesanan_gagal(): void
    {
        // Simulasi supplier: ID berawalan 000 = akun tidak ditemukan.
        $transaksi = Transaksi::factory()->paid()->create(['target_user_id' => '000123']);

        ProsesTopUp::dispatch($transaksi);

        $transaksi->refresh();
        $this->assertSame(StatusPesanan::Failed, $transaksi->status_pesanan);
        $this->assertNull($transaksi->serial_number);
    }
}
