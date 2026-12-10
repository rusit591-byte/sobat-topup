<?php

namespace App\Jobs;

use App\Enums\StatusPesanan;
use App\Exceptions\TopUpGagalException;
use App\Mail\PesananBerhasil;
use App\Models\Transaksi;
use App\Services\SupplierTopUpService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Inti fitur "auto-ACC": setelah pembayaran terverifikasi, pesanan dikirim
 * ke supplier di background (queue) tanpa campur tangan admin.
 */
class ProsesTopUp implements ShouldQueue
{
    use Queueable;

    /** Gangguan sementara (mis. supplier timeout) dicoba ulang maksimal 3x. */
    public int $tries = 3;

    /** Jeda antar percobaan (detik). */
    public array $backoff = [10, 60];

    public function __construct(public Transaksi $transaksi) {}

    public function handle(SupplierTopUpService $supplier): void
    {
        $transaksi = $this->transaksi->fresh();

        // Idempotensi: hanya pesanan "processing" yang dikirim ke supplier.
        if ($transaksi?->status_pesanan !== StatusPesanan::Processing) {
            return;
        }

        try {
            $serial = $supplier->kirim($transaksi);
        } catch (TopUpGagalException $e) {
            // Gagal permanen -> tidak perlu dicoba ulang.
            $this->fail($e);

            return;
        }

        $transaksi->forceFill([
            'status_pesanan' => StatusPesanan::Success,
            'serial_number' => $serial,
        ])->save();

        // Bukti sukses ke pembeli. Untuk voucher, email ini berisi kode vouchernya.
        if ($transaksi->email_kontak) {
            Mail::to($transaksi->email_kontak)->queue(new PesananBerhasil($transaksi));
        }
    }

    /** Dipanggil Laravel setelah semua percobaan habis atau saat fail() dipanggil. */
    public function failed(?Throwable $exception): void
    {
        $transaksi = $this->transaksi->fresh();

        if ($transaksi?->status_pesanan === StatusPesanan::Processing) {
            // Uang sudah masuk, item gagal dikirim -> admin perlu refund / proses ulang manual.
            $transaksi->forceFill(['status_pesanan' => StatusPesanan::Failed])->save();
        }

        Log::warning('Top up gagal diproses otomatis.', [
            'kode_transaksi' => $this->transaksi->kode_transaksi,
            'alasan' => $exception?->getMessage(),
        ]);
    }
}
