<?php

namespace App\Console\Commands;

use App\Enums\StatusPembayaran;
use App\Models\Transaksi;
use App\Models\WebhookLog;
use App\Services\MidtransService;
use App\Services\PaymentWebhookService;
use Illuminate\Console\Command;

/**
 * Menutup pesanan yang tidak dibayar sampai batas waktu pembayaran lewat.
 *
 * Kenapa perlu: kalau pembeli membuka halaman Midtrans tapi tidak memilih cara bayar,
 * transaksinya tidak pernah ada di Midtrans, jadi Midtrans juga tidak pernah mengirim
 * notifikasi "expire". Tanpa perintah ini pesanan seperti itu "menunggu" selamanya.
 *
 * Dijalankan otomatis tiap 5 menit (scheduled task di server), atau manual:
 *   php artisan pesanan:tutup-kedaluwarsa
 */
class TutupPesananKedaluwarsa extends Command
{
    protected $signature = 'pesanan:tutup-kedaluwarsa';

    protected $description = 'Menutup pesanan yang tidak dibayar sampai batas waktu pembayaran lewat';

    /** Waktu tunggu tambahan setelah batas bayar, untuk notifikasi Midtrans yang datang terlambat. */
    public const JEDA_MENIT = 10;

    public function handle(MidtransService $midtrans, PaymentWebhookService $pembayaran): int
    {
        $batas = now()->subMinutes((int) config('services.midtrans.expiry_menit', 60) + self::JEDA_MENIT);
        $hitung = ['ditutup' => 0, 'dibayar' => 0, 'dilewati' => 0];

        Transaksi::query()
            ->where('status_pembayaran', StatusPembayaran::Pending)
            ->where('created_at', '<', $batas)
            ->orderBy('id')
            ->each(function (Transaksi $transaksi) use ($midtrans, $pembayaran, &$hitung) {
                $hitung[$this->periksa($transaksi, $midtrans, $pembayaran)]++;
            });

        $this->info("Ditutup: {$hitung['ditutup']}, ternyata sudah dibayar: {$hitung['dibayar']}, dicek lagi nanti: {$hitung['dilewati']}.");

        return self::SUCCESS;
    }

    /** @return 'ditutup'|'dibayar'|'dilewati' */
    private function periksa(Transaksi $transaksi, MidtransService $midtrans, PaymentWebhookService $pembayaran): string
    {
        // Pembeli sempat membuka halaman Midtrans: tanya dulu, siapa tahu sudah dibayar.
        if ($midtrans->aktif() && $transaksi->payment_url) {
            $jawaban = $midtrans->tanyaStatus($transaksi);

            if ($jawaban === null) {
                return 'dilewati'; // tidak bisa terhubung ke Midtrans: coba lagi di putaran berikutnya
            }

            if ($jawaban['data'] !== null) {
                $midtrans->terapkanHasilCek($jawaban['data']);

                return match ($transaksi->fresh()->status_pembayaran) {
                    StatusPembayaran::Paid => 'dibayar',
                    StatusPembayaran::Pending => 'dilewati', // Midtrans masih menunggu: ikuti Midtrans
                    default => 'ditutup',
                };
            }

            if ($jawaban['kode'] !== '404') {
                return 'dilewati'; // mis. kunci Midtrans salah: jangan menutup pesanan tanpa kepastian
            }
        }

        $hasil = $pembayaran->proses([
            'event_id' => 'kedaluwarsa:'.$transaksi->kode_transaksi,
            'kode_transaksi' => $transaksi->kode_transaksi,
            'status' => StatusPembayaran::Expired->value,
            'amount' => (int) $transaksi->total_harga,
            'payment_ref' => $transaksi->payment_ref,
        ]);

        // Jejak di menu Log Webhook, supaya admin tahu kenapa statusnya berubah.
        WebhookLog::catatPayload(
            ['kode_transaksi' => $transaksi->kode_transaksi, 'dibuat' => $transaksi->created_at?->toIso8601String()],
            $hasil->statusCode,
            'Ditutup otomatis: tidak dibayar sampai batas waktu pembayaran.',
            $transaksi->id,
            WebhookLog::SOURCE_SISTEM,
            'kedaluwarsa:'.$transaksi->kode_transaksi,
        );

        return 'ditutup';
    }
}
