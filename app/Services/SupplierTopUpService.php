<?php

namespace App\Services;

use App\Exceptions\TopUpGagalException;
use App\Models\Transaksi;
use Illuminate\Support\Str;

/**
 * SIMULASI supplier top up (di dunia nyata: Digiflazz, VIP Reseller, dll).
 *
 * Di produksi, method ini memanggil API supplier dengan ref_id = kode_transaksi,
 * supaya supplier juga menolak pengiriman ganda untuk transaksi yang sama.
 */
class SupplierTopUpService
{
    /**
     * @return string Serial number dari supplier. Untuk voucher, isinya KODE voucher
     *                yang ditukarkan pembeli (Digiflazz juga mengirim kode voucher di field "sn").
     *
     * @throws TopUpGagalException
     */
    public function kirim(Transaksi $transaksi): string
    {
        if ($transaksi->isVoucher()) {
            // Format kode contoh: ABCD-EFGH-JKLM-NPQR (tanpa huruf/angka yang mirip: 0 O 1 I)
            $huruf = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

            return collect(range(1, 4))
                ->map(fn () => collect(range(1, 4))->map(fn () => $huruf[random_int(0, strlen($huruf) - 1)])->implode(''))
                ->implode('-');
        }

        // Untuk demo: ID akun berawalan "000" dianggap tidak ditemukan.
        if (str_starts_with((string) $transaksi->target_user_id, '000')) {
            throw new TopUpGagalException('ID akun tujuan tidak ditemukan di server game.');
        }

        return 'SN'.now()->format('ymdHis').strtoupper(Str::random(6));
    }
}
