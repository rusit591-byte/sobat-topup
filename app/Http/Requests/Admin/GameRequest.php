<?php

namespace App\Http\Requests\Admin;

use App\Enums\KategoriGame;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** Dipakai untuk tambah (store) dan ubah (update) game. */
class GameRequest extends FormRequest
{
    /** Akses sudah dibatasi middleware role:admin di route. */
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        // "Asia, America, Europe" -> ['Asia', 'America', 'Europe']
        $pilihanServer = collect(explode(',', (string) $this->input('pilihan_server')))
            ->map(fn ($server) => trim($server))
            ->filter()
            ->unique()
            ->values()
            ->all();

        // Kategori kosong -> anggap game mobile (kategori paling umum).
        $kategori = $this->input('kategori') ?: KategoriGame::Mobile->value;

        // Voucher tidak meminta ID akun maupun server ke pembeli.
        if ($kategori === KategoriGame::Voucher->value) {
            $pilihanServer = [];
        }

        $this->merge([
            // Slug kosong -> dibuat otomatis dari nama game.
            'slug' => Str::slug((string) ($this->input('slug') ?: $this->input('nama_game'))),
            'pilihan_server' => $pilihanServer ?: null,
            // Ada pilihan server -> otomatis butuh server.
            // Checkbox yang tidak dicentang tidak dikirim browser -> jadikan false.
            'kategori' => $kategori,
            'butuh_server' => $kategori !== KategoriGame::Voucher->value
                && ($this->boolean('butuh_server') || $pilihanServer !== []),
            'is_active' => $this->boolean('is_active'),
            'hapus_gambar' => $this->boolean('hapus_gambar'),
            'urutan' => $this->input('urutan') ?? 0,
        ]);
    }

    public function rules(): array
    {
        return [
            'nama_game' => ['required', 'string', 'max:100'],
            'slug' => [
                'required', 'alpha_dash', 'max:120',
                Rule::unique('games', 'slug')->ignore($this->route('game')),
            ],
            'kategori' => ['required', Rule::enum(KategoriGame::class)],
            'publisher' => ['nullable', 'string', 'max:100'],
            'butuh_server' => ['boolean'],
            'label_akun' => ['nullable', 'string', 'max:30'],
            'label_server' => ['nullable', 'string', 'max:30'],
            'pilihan_server' => ['nullable', 'array', 'max:20'],
            // Karakter dibatasi sama dengan aturan Server ID di form order
            'pilihan_server.*' => ['string', 'max:30', 'regex:/^[\pL\pN _\-.\/]+$/u'],
            'petunjuk_id' => ['nullable', 'string', 'max:255'],
            'cara_pakai' => ['nullable', 'string', 'max:1000'],
            'urutan' => ['integer', 'min:0', 'max:999'],
            'is_active' => ['boolean'],
            'gambar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'hapus_gambar' => ['boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'slug.unique' => 'Slug ini sudah dipakai game lain.',
            'pilihan_server.*.regex' => 'Nama server hanya boleh berisi huruf, angka, spasi, dan tanda - _ . /',
            'gambar.max' => 'Ukuran gambar maksimal 2 MB.',
        ];
    }

    public function attributes(): array
    {
        return [
            'nama_game' => 'nama game',
            'label_akun' => 'nama kolom ID',
            'label_server' => 'nama kolom server',
            'pilihan_server' => 'pilihan server',
            'petunjuk_id' => 'petunjuk ID',
            'cara_pakai' => 'cara pakai',
            'gambar' => 'gambar sampul',
        ];
    }
}
