<?php

namespace App\Http\Requests\Admin;

use App\Enums\StatusPembayaran;
use App\Enums\StatusPesanan;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Filter daftar transaksi admin & export PDF (keduanya memakai filter yang sama). */
class FilterTransaksiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'search' => ['nullable', 'string', 'max:100'],
            'status_pembayaran' => ['nullable', Rule::enum(StatusPembayaran::class)],
            'status_pesanan' => ['nullable', Rule::enum(StatusPesanan::class)],
            'game_id' => ['nullable', 'integer'],
            'dari' => ['nullable', 'date'],
            'sampai' => ['nullable', 'date', 'after_or_equal:dari'],
        ];
    }

    public function attributes(): array
    {
        return [
            'dari' => 'tanggal awal',
            'sampai' => 'tanggal akhir',
        ];
    }
}
