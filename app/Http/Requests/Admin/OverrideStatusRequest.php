<?php

namespace App\Http\Requests\Admin;

use App\Enums\StatusPembayaran;
use App\Enums\StatusPesanan;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class OverrideStatusRequest extends FormRequest
{
    /** Dicek lewat TransaksiPolicy::overrideStatus (khusus admin). */
    public function authorize(): bool
    {
        return $this->user()->can('overrideStatus', $this->route('transaksi'));
    }

    public function rules(): array
    {
        return [
            'status_pembayaran' => ['required', Rule::enum(StatusPembayaran::class)],
            'status_pesanan' => ['required', Rule::enum(StatusPesanan::class)],
            'alasan' => ['required', 'string', 'min:5', 'max:500'],
            'serial_number' => ['nullable', 'string', 'max:100'],
        ];
    }

    /** Cegah kombinasi yang tidak masuk akal, mis. belum dibayar tapi pesanan "berhasil". */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                $bayar = StatusPembayaran::tryFrom((string) $this->input('status_pembayaran'));
                $pesanan = StatusPesanan::tryFrom((string) $this->input('status_pesanan'));

                $pesananJalan = in_array($pesanan, [StatusPesanan::Processing, StatusPesanan::Success], true);

                if ($bayar && $pesananJalan && $bayar !== StatusPembayaran::Paid) {
                    $validator->errors()->add(
                        'status_pesanan',
                        'Pesanan hanya bisa "Diproses" atau "Berhasil" jika pembayaran berstatus "Sudah Dibayar".'
                    );
                }
            },
        ];
    }

    public function attributes(): array
    {
        return [
            'status_pembayaran' => 'status pembayaran',
            'status_pesanan' => 'status pesanan',
            'serial_number' => 'serial number',
        ];
    }
}
