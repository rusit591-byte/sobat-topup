<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Game extends Model
{
    use HasFactory;

    protected $fillable = [
        'nama_game',
        'slug',
        'butuh_server',
        'gambar',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'butuh_server' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    /** URL katalog jadi /game/mobile-legends, bukan /game/3 */
    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function produks(): HasMany
    {
        return $this->hasMany(Produk::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }
}
