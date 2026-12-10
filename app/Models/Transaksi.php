<?php

namespace App\Models;

use App\Enums\StatusPembayaran;
use App\Enums\StatusPesanan;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Transaksi extends Model
{
    use HasFactory;

    /**
     * Hanya field yang boleh terisi saat order DIBUAT.
     * Field sensitif (status_pembayaran, status_pesanan, payment_ref,
     * serial_number, paid_at) sengaja tidak di sini: nilainya hanya boleh
     * diubah lewat kode kita sendiri (Service / webhook / override admin).
     */
    protected $fillable = [
        'kode_transaksi',
        'user_id',
        'email_pembeli',
        'whatsapp_pembeli',
        'produk_id',
        'target_user_id',
        'target_server_id',
        'jumlah',
        'harga_satuan',
        'harga_modal_satuan',
        'total_harga',
        'metode_bayar',
    ];

    protected $attributes = [
        'status_pembayaran' => 'pending',
        'status_pesanan' => 'pending',
    ];

    protected function casts(): array
    {
        return [
            'status_pembayaran' => StatusPembayaran::class,
            'status_pesanan' => StatusPesanan::class,
            'paid_at' => 'datetime',
        ];
    }

    /** URL pakai kode (TRX-261207-AB12CD), bukan ID berurutan -> sulit ditebak. */
    public function getRouteKeyName(): string
    {
        return 'kode_transaksi';
    }

    // ---------- Relasi ----------

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function produk(): BelongsTo
    {
        return $this->belongsTo(Produk::class);
    }

    public function webhookLogs(): HasMany
    {
        return $this->hasMany(WebhookLog::class);
    }

    public function catatanTransaksis(): HasMany
    {
        return $this->hasMany(CatatanTransaksi::class);
    }

    // ---------- Scope ----------

    public function scopeFilter(Builder $query, array $filters): Builder
    {
        return $query
            ->when($filters['search'] ?? null, function (Builder $q, $search) {
                $q->where(function (Builder $q) use ($search) {
                    $q->where('kode_transaksi', 'like', "%{$search}%")
                        ->orWhere('target_user_id', 'like', "%{$search}%")
                        ->orWhere('email_pembeli', 'like', "%{$search}%")
                        ->orWhere('payment_ref', 'like', "%{$search}%");
                });
            })
            ->when($filters['status_pembayaran'] ?? null, fn (Builder $q, $status) => $q->where('status_pembayaran', $status))
            ->when($filters['status_pesanan'] ?? null, fn (Builder $q, $status) => $q->where('status_pesanan', $status))
            ->when($filters['game_id'] ?? null, fn (Builder $q, $gameId) => $q->whereHas('produk', fn (Builder $p) => $p->where('game_id', $gameId)))
            ->when($filters['dari'] ?? null, fn (Builder $q, $tanggal) => $q->whereDate('created_at', '>=', $tanggal))
            ->when($filters['sampai'] ?? null, fn (Builder $q, $tanggal) => $q->whereDate('created_at', '<=', $tanggal));
    }

    // ---------- Accessor ----------

    /** Nama untuk ditampilkan ke admin: nama akun, atau "Tamu" jika beli tanpa login. */
    protected function namaPembeli(): Attribute
    {
        return Attribute::get(fn () => $this->user?->name ?? 'Tamu');
    }

    /** Email tujuan bukti pesanan. */
    protected function emailKontak(): Attribute
    {
        return Attribute::get(fn () => $this->email_pembeli ?? $this->user?->email);
    }

    /** Email disamarkan untuk halaman publik, mis. bu****@gmail.com */
    protected function emailSamaran(): Attribute
    {
        return Attribute::get(function () {
            $email = $this->email_kontak;

            if (! $email || ! str_contains($email, '@')) {
                return null;
            }

            [$nama, $domain] = explode('@', $email, 2);

            return mb_substr($nama, 0, 2).str_repeat('*', max(3, mb_strlen($nama) - 2)).'@'.$domain;
        });
    }

    /** Pembelian voucher: hasilnya kode yang dikirim ke pembeli, bukan top up ke akun. */
    public function isVoucher(): bool
    {
        return (bool) $this->produk?->game?->isVoucher();
    }

    /** Tujuan pesanan untuk ditampilkan: "12345678 (1234)" atau "Kode voucher". */
    protected function tujuanTampil(): Attribute
    {
        return Attribute::get(function () {
            if ($this->target_user_id === null) {
                return 'Kode voucher';
            }

            return $this->target_user_id.($this->target_server_id ? " ({$this->target_server_id})" : '');
        });
    }

    /** Kode voucher yang sudah terkirim (disimpan di kolom serial_number, sama seperti format supplier). */
    protected function kodeVoucher(): Attribute
    {
        return Attribute::get(fn () => $this->isVoucher() && $this->status_pesanan === StatusPesanan::Success
            ? $this->serial_number
            : null);
    }

    /** Kode voucher disamarkan, mis. ABCD-****-****-WXYZ */
    protected function kodeVoucherSamaran(): Attribute
    {
        return Attribute::get(function () {
            $kode = $this->kode_voucher;

            if (! $kode) {
                return null;
            }

            $panjang = mb_strlen($kode);

            if ($panjang <= 8) {
                return str_repeat('*', $panjang);
            }

            $tengah = preg_replace('/[^\-\s]/u', '*', mb_substr($kode, 4, $panjang - 8));

            return mb_substr($kode, 0, 4).$tengah.mb_substr($kode, -4);
        });
    }

    /** Cocokkan email yang diketik pembeli dengan email pesanan (tidak peka huruf besar/kecil). */
    public function emailCocok(?string $email): bool
    {
        $kontak = $this->email_kontak;

        if (blank($email) || blank($kontak)) {
            return false;
        }

        return hash_equals(mb_strtolower(trim($kontak)), mb_strtolower(trim($email)));
    }

    // ---------- Helper ----------

    public static function generateKode(): string
    {
        return 'TRX-'.now()->format('ymd').'-'.strtoupper(Str::random(6));
    }

    public function isPaid(): bool
    {
        return $this->status_pembayaran === StatusPembayaran::Paid;
    }

    /** Uang sudah masuk tapi item gagal dikirim -> admin bisa mencoba kirim ulang. */
    public function bisaDiprosesUlang(): bool
    {
        return $this->isPaid() && $this->status_pesanan === StatusPesanan::Failed;
    }
}
