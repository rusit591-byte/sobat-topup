<?php

namespace App\Models;

use App\Enums\KategoriGame;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Support\Facades\Storage;

class Game extends Model
{
    use HasFactory;

    /**
     * Folder foto game bawaan (ikut tersimpan di Git, jadi otomatis ada di laptop dan server).
     * Nama file = slug game, misalnya public/img/game/mobile-legends.webp.
     */
    public const FOLDER_FOTO = 'img/game';

    private const EKSTENSI_FOTO = ['webp', 'jpg', 'jpeg', 'png'];

    protected $fillable = [
        'nama_game',
        'slug',
        'kategori',
        'publisher',
        'butuh_server',
        'label_akun',
        'label_server',
        'pilihan_server',
        'petunjuk_id',
        'cara_pakai',
        'gambar',
        'is_active',
        'urutan',
    ];

    protected function casts(): array
    {
        return [
            'kategori' => KategoriGame::class,
            'butuh_server' => 'boolean',
            'is_active' => 'boolean',
            'pilihan_server' => 'array',
            'urutan' => 'integer',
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

    /** Semua transaksi game ini, lewat produk-produknya. */
    public function transaksis(): HasManyThrough
    {
        return $this->hasManyThrough(Transaksi::class, Produk::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /** Urutan tampil di beranda: kolom urutan dulu, lalu abjad. */
    public function scopeUrutTampil(Builder $query): Builder
    {
        return $query->orderBy('urutan')->orderBy('nama_game');
    }

    /**
     * $game->gambar_url -> URL foto game.
     * Urutan: foto yang diunggah admin, lalu foto bawaan di public/img/game/{slug}.*, lalu null.
     */
    protected function gambarUrl(): Attribute
    {
        return Attribute::get(fn () => $this->gambar
            ? Storage::disk('public')->url($this->gambar)
            : self::fotoBawaan($this->slug));
    }

    /** URL foto bawaan untuk slug ini, atau null kalau filenya belum ada. */
    public static function fotoBawaan(?string $slug): ?string
    {
        if (blank($slug)) {
            return null;
        }

        foreach (self::EKSTENSI_FOTO as $ekstensi) {
            $path = self::FOLDER_FOTO."/{$slug}.{$ekstensi}";

            if (is_file(public_path($path))) {
                return asset($path);
            }
        }

        return null;
    }

    protected function labelAkunTampil(): Attribute
    {
        return Attribute::get(fn () => $this->label_akun ?: 'User ID');
    }

    protected function labelServerTampil(): Attribute
    {
        return Attribute::get(fn () => $this->label_server ?: 'Server ID');
    }

    public function isVoucher(): bool
    {
        return $this->kategori === KategoriGame::Voucher;
    }

    /** Voucher tidak butuh ID akun: pembeli menerima kode yang ditukarkan sendiri. */
    public function butuhIdAkun(): bool
    {
        return $this->kategori?->butuhIdAkun() ?? true;
    }

    /** Judul halaman produk: "Top up Free Fire" atau "Beli Steam Wallet (IDR)". */
    protected function judulBeli(): Attribute
    {
        return Attribute::get(fn () => ($this->isVoucher() ? 'Beli ' : 'Top up ').$this->nama_game);
    }

    /** Pilihan server sebagai daftar bersih (kosong = server diketik bebas). */
    public function daftarServer(): array
    {
        return array_values(array_filter($this->pilihan_server ?? [], fn ($s) => filled($s)));
    }
}
