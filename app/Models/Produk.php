<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Produk extends Model
{
    use HasFactory;

    protected $fillable = [
        'game_id',
        'nama_paket',
        'label',
        'kode_sku',
        'harga_modal',
        'harga_jual',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'harga_modal' => 'integer',
            'harga_jual' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function game(): BelongsTo
    {
        return $this->belongsTo(Game::class);
    }

    public function transaksis(): HasMany
    {
        return $this->hasMany(Transaksi::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /** Keuntungan per unit: $produk->margin */
    protected function margin(): Attribute
    {
        return Attribute::get(fn () => $this->harga_jual - $this->harga_modal);
    }
}
