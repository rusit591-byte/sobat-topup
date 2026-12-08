<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** Catatan / komplain pada transaksi: dari pembeli (pemilik) atau admin. */
class StoreCatatanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('addCatatan', $this->route('transaksi'));
    }

    public function rules(): array
    {
        return [
            'isi_catatan' => ['required', 'string', 'min:3', 'max:1000'],
        ];
    }

    public function attributes(): array
    {
        return [
            'isi_catatan' => 'catatan',
        ];
    }
}
