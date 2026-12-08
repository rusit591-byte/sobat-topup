<?php

namespace App\Http\Requests\Admin;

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
        $this->merge([
            // Slug kosong -> dibuat otomatis dari nama game.
            'slug' => Str::slug((string) ($this->input('slug') ?: $this->input('nama_game'))),
            // Checkbox yang tidak dicentang tidak dikirim browser -> jadikan false.
            'butuh_server' => $this->boolean('butuh_server'),
            'is_active' => $this->boolean('is_active'),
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
            'butuh_server' => ['boolean'],
            'is_active' => ['boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'slug.unique' => 'Slug ini sudah dipakai game lain.',
        ];
    }

    public function attributes(): array
    {
        return [
            'nama_game' => 'nama game',
        ];
    }
}
