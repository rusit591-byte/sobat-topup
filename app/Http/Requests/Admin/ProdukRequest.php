<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** Dipakai untuk tambah (store) dan ubah (update) produk. */
class ProdukRequest extends FormRequest
{
    private const HARGA_MAKS = 100_000_000;

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'kode_sku' => Str::upper(trim((string) $this->input('kode_sku'))),
            'is_active' => $this->boolean('is_active'),
        ]);
    }

    public function rules(): array
    {
        return [
            'game_id' => ['required', 'integer', 'exists:games,id'],
            'nama_paket' => ['required', 'string', 'max:100'],
            'label' => ['nullable', 'string', 'max:20'],
            'kode_sku' => [
                'required', 'alpha_dash', 'max:50',
                Rule::unique('produks', 'kode_sku')->ignore($this->route('produk')),
            ],
            'harga_modal' => ['required', 'integer', 'min:0', 'max:'.self::HARGA_MAKS],
            // Jual rugi = kesalahan input yang paling mahal -> dicegah di sini.
            'harga_jual' => ['required', 'integer', 'min:0', 'max:'.self::HARGA_MAKS, 'gte:harga_modal'],
            'is_active' => ['boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'harga_jual.gte' => 'Harga jual tidak boleh lebih kecil dari harga modal.',
            'kode_sku.unique' => 'Kode SKU ini sudah dipakai produk lain.',
        ];
    }

    public function attributes(): array
    {
        return [
            'game_id' => 'game',
            'nama_paket' => 'nama paket',
            'kode_sku' => 'kode SKU',
            'harga_modal' => 'harga modal',
            'harga_jual' => 'harga jual',
        ];
    }
}
