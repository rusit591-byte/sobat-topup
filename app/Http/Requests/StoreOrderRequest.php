<?php

namespace App\Http\Requests;

use App\Enums\MetodeBayar;
use App\Models\Produk;
use App\Models\Transaksi;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Transaksi::class) ?? false;
    }

    /**
     * Perhatikan: tidak ada field harga/total di sini. Harga dihitung server.
     */
    public function rules(): array
    {
        return [
            'produk_id' => [
                'required',
                'integer',
                Rule::exists('produks', 'id')->where('is_active', true),
            ],
            // huruf, angka, spasi, # _ - .  (cukup untuk ID akun & Riot ID)
            'target_user_id' => ['required', 'string', 'max:50', 'regex:/^[\pL\pN #_\-.]+$/u'],
            'target_server_id' => ['nullable', 'string', 'max:50', 'regex:/^[\pL\pN_\-.]+$/u'],
            'metode_bayar' => ['required', Rule::enum(MetodeBayar::class)],
        ];
    }

    public function messages(): array
    {
        return [
            'produk_id.required' => 'Pilih salah satu nominal terlebih dahulu.',
            'produk_id.exists' => 'Nominal yang dipilih tidak tersedia.',
            'target_user_id.required' => 'User ID wajib diisi.',
            'target_user_id.regex' => 'User ID mengandung karakter yang tidak diizinkan.',
            'target_server_id.regex' => 'Server ID mengandung karakter yang tidak diizinkan.',
            'metode_bayar.required' => 'Pilih metode pembayaran.',
        ];
    }

    /**
     * Aturan bersyarat: Server ID wajib hanya untuk game yang butuh server.
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            if ($validator->errors()->has('produk_id')) {
                return;
            }

            $produk = Produk::with('game')->find((int) $this->input('produk_id'));

            if ($produk && $produk->game->butuh_server && blank($this->input('target_server_id'))) {
                $validator->errors()->add('target_server_id', 'Server ID wajib diisi untuk game ini.');
            }
        });
    }
}
