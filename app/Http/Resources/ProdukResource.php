<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\Produk  Harga modal SENGAJA tidak ikut: itu rahasia toko. */
class ProdukResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nama' => $this->nama_paket,
            'label' => $this->label,
            'harga' => (int) $this->harga_jual,
        ];
    }
}
