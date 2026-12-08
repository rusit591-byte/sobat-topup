<?php

namespace App\Services;

use App\Enums\StatusPembayaran;
use App\Enums\StatusPesanan;
use App\Jobs\ProsesTopUp;
use App\Models\Transaksi;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class PaymentWebhookService
{
    /**
     * @param  array{event_id: string, kode_transaksi: string, status: string, amount: int, payment_ref: string, paid_at?: string|null}  $data
     */
    public function proses(array $data): WebhookResult
    {
        $hasil = DB::transaction(fn () => $this->perbaruiStatus($data));

        // Dispatch SETELAH commit, supaya worker queue membaca status yang sudah tersimpan.
        if ($hasil->perluDiproses) {
            ProsesTopUp::dispatch($hasil->transaksi);
        }

        return $hasil;
    }

    private function perbaruiStatus(array $data): WebhookResult
    {
        // lockForUpdate: kalau gateway mengirim webhook yang sama 2x bersamaan,
        // request kedua menunggu sampai request pertama selesai.
        $transaksi = Transaksi::where('kode_transaksi', $data['kode_transaksi'])
            ->lockForUpdate()
            ->first();

        if ($transaksi === null) {
            return new WebhookResult(404, 'Transaksi tidak ditemukan.');
        }

        $statusBaru = StatusPembayaran::from($data['status']);

        // IDEMPOTENSI: hanya transaksi "pending" yang boleh berubah status.
        if ($transaksi->status_pembayaran !== StatusPembayaran::Pending) {
            if ($transaksi->status_pembayaran === $statusBaru) {
                return new WebhookResult(200, 'Duplikat, diabaikan: transaksi sudah berstatus '.$statusBaru->value.'.', $transaksi);
            }

            // Mis. pembeli baru membayar setelah transaksi kedaluwarsa -> uang masuk
            // tapi pesanan sudah ditutup. Jangan diam-diam diabaikan: tandai untuk admin.
            return new WebhookResult(
                409,
                "Konflik status: transaksi {$transaksi->status_pembayaran->value}, webhook {$statusBaru->value}. Perlu dicek admin.",
                $transaksi,
            );
        }

        // Jangan percaya begitu saja: nominal yang dibayar harus sama dengan tagihan.
        if ((int) $data['amount'] !== (int) $transaksi->total_harga) {
            return new WebhookResult(422, 'Nominal pembayaran tidak sesuai tagihan.', $transaksi);
        }

        if ($statusBaru === StatusPembayaran::Paid) {
            $transaksi->forceFill([
                'status_pembayaran' => StatusPembayaran::Paid,
                'status_pesanan' => StatusPesanan::Processing,
                'payment_ref' => $data['payment_ref'],
                // Waktu dari gateway bisa berzona lain (mis. +07:00) -> samakan dengan zona aplikasi.
                'paid_at' => isset($data['paid_at'])
                    ? Carbon::parse($data['paid_at'])->setTimezone(config('app.timezone'))
                    : now(),
            ])->save();

            return new WebhookResult(200, 'Pembayaran diterima, pesanan diproses otomatis.', $transaksi, perluDiproses: true);
        }

        // failed / expired
        $transaksi->forceFill([
            'status_pembayaran' => $statusBaru,
            'status_pesanan' => StatusPesanan::Failed,
            'payment_ref' => $data['payment_ref'],
        ])->save();

        return new WebhookResult(200, 'Status pembayaran diperbarui menjadi '.$statusBaru->value.'.', $transaksi);
    }
}
