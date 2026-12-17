<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\Game */
class GameResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'slug' => $this->slug,
            'nama' => $this->nama_game,
            'publisher' => $this->publisher,
            'kategori' => [
                'kode' => $this->kategori?->value,
                'label' => $this->kategori?->labelPendek(),
            ],
            'is_voucher' => $this->isVoucher(),
            'gambar_url' => $this->gambar_url,
            'harga_mulai' => $this->whenHas('harga_mulai', fn () => (int) $this->harga_mulai),

            // Hanya di detail game (GET /games/{slug})
            $this->mergeWhen($this->relationLoaded('produks'), fn () => [
                'judul_beli' => $this->judul_beli,
                'isian' => [
                    'butuh_id_akun' => $this->butuhIdAkun(),
                    'label_akun' => $this->label_akun_tampil,
                    'butuh_server' => $this->butuhIdAkun() && $this->butuh_server,
                    'label_server' => $this->label_server_tampil,
                    // Kosong = server diketik bebas; berisi = pilih dari daftar
                    'pilihan_server' => $this->daftarServer(),
                    'petunjuk_id' => $this->petunjuk_id,
                ],
                'cara_pakai' => $this->cara_pakai,
                'produk' => ProdukResource::collection($this->produks),
            ]),
        ];
    }
}
