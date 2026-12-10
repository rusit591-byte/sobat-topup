<?php

namespace App\Http\Requests;

use App\Enums\MetodeBayar;
use App\Models\Game;
use App\Models\Produk;
use App\Models\Transaksi;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreOrderRequest extends FormRequest
{
    /** Game dari produk yang dipilih (dibaca sekali saja per request). */
    private Game|false|null $game = false;

    /** Tamu boleh membeli. Pembeli yang login tetap dicek lewat Policy. */
    public function authorize(): bool
    {
        return $this->user()?->can('create', Transaksi::class) ?? true;
    }

    protected function prepareForValidation(): void
    {
        // "0812-3456 7890" / "+62 812..." -> "6281234567890"
        $wa = preg_replace('/[\s\-().]/', '', (string) $this->input('whatsapp_pembeli'));
        $wa = preg_replace('/^(\+62|0)/', '62', $wa);

        $this->merge([
            'email_pembeli' => $this->filled('email_pembeli') ? mb_strtolower(trim($this->input('email_pembeli'))) : null,
            'whatsapp_pembeli' => $wa !== '' ? $wa : null,
        ]);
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
            // Wajib untuk top up game, tidak dipakai untuk voucher (pembeli menerima kode).
            // huruf, angka, spasi, # _ - .  (cukup untuk ID akun & Riot ID)
            'target_user_id' => [
                Rule::requiredIf(fn () => $this->gameDipilih()?->butuhIdAkun() ?? true),
                'nullable', 'string', 'max:50', 'regex:/^[\pL\pN #_\-.]+$/u',
            ],
            // spasi & garis miring dibolehkan untuk nama server, mis. "TW/HK/MO"
            'target_server_id' => ['nullable', 'string', 'max:50', 'regex:/^[\pL\pN _\-.\/]+$/u'],
            'metode_bayar' => ['required', Rule::enum(MetodeBayar::class)],
            // Tamu wajib mengisi email (tujuan bukti & kode pesanan). Pembeli login memakai email akunnya.
            'email_pembeli' => [Rule::requiredIf($this->user() === null), 'nullable', 'email:rfc', 'max:255'],
            'whatsapp_pembeli' => ['nullable', 'regex:/^628[0-9]{7,12}$/'],
        ];
    }

    public function messages(): array
    {
        return [
            'produk_id.required' => 'Pilih salah satu nominal terlebih dahulu.',
            'produk_id.exists' => 'Nominal yang dipilih tidak tersedia.',
            'target_user_id.required' => 'ID akun wajib diisi.',
            'target_user_id.regex' => 'ID akun mengandung karakter yang tidak diizinkan.',
            'target_server_id.regex' => 'Server mengandung karakter yang tidak diizinkan.',
            'metode_bayar.required' => 'Pilih metode pembayaran.',
            'email_pembeli.required' => 'Email wajib diisi supaya kode pesanan bisa kami kirim.',
            'email_pembeli.email' => 'Format email belum benar.',
            'whatsapp_pembeli.regex' => 'Nomor WhatsApp belum benar. Contoh: 081234567890.',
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

            $game = $this->gameDipilih();

            if (! $game?->butuhIdAkun() || ! $game->butuh_server) {
                return;
            }

            $server = $this->input('target_server_id');
            $daftarServer = $game->daftarServer();

            if (blank($server)) {
                $validator->errors()->add('target_server_id', "{$game->label_server_tampil} wajib diisi untuk game ini.");
            } elseif ($daftarServer !== [] && ! in_array($server, $daftarServer, true)) {
                $validator->errors()->add('target_server_id', 'Pilih server yang tersedia di daftar.');
            }
        });
    }

    private function gameDipilih(): ?Game
    {
        if ($this->game === false) {
            $this->game = Produk::with('game')->find((int) $this->input('produk_id'))?->game;
        }

        return $this->game;
    }
}
