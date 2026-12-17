<?php

namespace App\Http\Resources;

use App\Enums\MetodeBayar;
use App\Enums\StatusPembayaran;
use App\Services\MidtransService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Models\Transaksi
 *
 * Dua tingkat tampilan:
 * - publik (siapa pun yang tahu kode pesanan): email disamarkan, kode voucher disamarkan;
 * - pemilik (pembeli yang login): email lengkap dan kode voucher terbuka.
 */
class TransaksiResource extends JsonResource
{
    private bool $untukPemilik = false;

    public function untukPemilik(bool $ya = true): static
    {
        $this->untukPemilik = $ya;

        return $this;
    }

    public function toArray(Request $request): array
    {
        $game = $this->produk?->game;
        $menungguBayar = $this->status_pembayaran === StatusPembayaran::Pending;

        return [
            'kode' => $this->kode_transaksi,
            'game' => $game ? [
                'slug' => $game->slug,
                'nama' => $game->nama_game,
                'gambar_url' => $game->gambar_url,
                'is_voucher' => $game->isVoucher(),
            ] : null,
            'produk' => $this->produk?->nama_paket,
            'jumlah' => (int) $this->jumlah,
            'tujuan' => $this->tujuan_tampil,
            'total_harga' => (int) $this->total_harga,
            'metode_bayar' => [
                'kode' => $this->metode_bayar,
                'nama' => MetodeBayar::tryFrom((string) $this->metode_bayar)?->label(),
            ],
            'status_pembayaran' => [
                'kode' => $this->status_pembayaran->value,
                'label' => $this->status_pembayaran->label(),
            ],
            'status_pesanan' => [
                'kode' => $this->status_pesanan->value,
                'label' => $this->status_pesanan->label(),
            ],
            'serial_number' => $this->isVoucher() ? null : $this->serial_number,
            'kode_voucher' => $this->untukPemilik ? $this->kode_voucher : null,
            'kode_voucher_samaran' => $this->kode_voucher_samaran,
            'email' => $this->untukPemilik ? $this->email_kontak : $this->email_samaran,
            'bisa_dibayar' => $menungguBayar && app(MidtransService::class)->aktif(),
            'batas_bayar' => $menungguBayar
                ? $this->created_at?->copy()->addMinutes((int) config('services.midtrans.expiry_menit', 60))->toIso8601String()
                : null,
            'dibuat_pada' => $this->created_at?->toIso8601String(),
            'dibayar_pada' => $this->paid_at?->toIso8601String(),
        ];
    }
}
