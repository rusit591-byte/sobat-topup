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
     * @return string Serial number dari supplier
     *
     * @throws TopUpGagalException
     */
    public function kirim(Transaksi $transaksi): string
    {
        // Untuk demo: ID akun berawalan "000" dianggap tidak ditemukan.
        if (str_starts_with($transaksi->target_user_id, '000')) {
            throw new TopUpGagalException('ID akun tujuan tidak ditemukan di server game.');
        }

        return 'SN'.now()->format('ymdHis').strtoupper(Str::random(6));
    }
}
