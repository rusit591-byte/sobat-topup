<?php

namespace App\Services;

use App\Enums\StatusPembayaran;
use App\Enums\StatusPesanan;
use App\Jobs\ProsesTopUp;
use App\Models\Transaksi;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AdminTransaksiService
{
    /**
     * Mengubah status secara manual. Setiap perubahan WAJIB punya alasan dan
     * otomatis tercatat sebagai catatan transaksi (jejak audit).
     */
    public function overrideStatus(
        Transaksi $transaksi,
        User $admin,
        StatusPembayaran $statusPembayaran,
        StatusPesanan $statusPesanan,
        string $alasan,
        ?string $serialNumber = null,
    ): void {
        DB::transaction(function () use ($transaksi, $admin, $statusPembayaran, $statusPesanan, $alasan, $serialNumber) {
            $transaksi = Transaksi::lockForUpdate()->findOrFail($transaksi->id);

            $sebelum = "pembayaran {$transaksi->status_pembayaran->value}, pesanan {$transaksi->status_pesanan->value}";

            $transaksi->forceFill([
                'status_pembayaran' => $statusPembayaran,
                'status_pesanan' => $statusPesanan,
                'paid_at' => $statusPembayaran === StatusPembayaran::Paid
                    ? ($transaksi->paid_at ?? now())
                    : $transaksi->paid_at,
                'serial_number' => $serialNumber ?: $transaksi->serial_number,
            ])->save();

            $transaksi->catatanTransaksis()->create([
                'user_id' => $admin->id,
                'isi_catatan' => "[Ubah status manual] {$sebelum} -> pembayaran {$statusPembayaran->value}, "
                    ."pesanan {$statusPesanan->value}. Alasan: {$alasan}",
            ]);
        });

        // "processing" artinya pesanan sedang di antrean -> kirim ke worker.
        if ($statusPembayaran === StatusPembayaran::Paid && $statusPesanan === StatusPesanan::Processing) {
            ProsesTopUp::dispatch($transaksi->fresh());
        }
    }

    /** Jalan pintas untuk kasus paling sering: sudah dibayar tapi gagal dikirim. */
    public function prosesUlang(Transaksi $transaksi, User $admin): void
    {
        if (! $transaksi->bisaDiprosesUlang()) {
            throw ValidationException::withMessages([
                'status_pesanan' => 'Hanya transaksi yang sudah dibayar dan gagal yang bisa diproses ulang.',
            ]);
        }

        $this->overrideStatus(
            $transaksi,
            $admin,
            StatusPembayaran::Paid,
            StatusPesanan::Processing,
            'Diproses ulang otomatis oleh admin.',
        );
    }
}
