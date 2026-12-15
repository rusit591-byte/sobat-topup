<?php

namespace App\Enums;

/**
 * Jenis produk di katalog.
 *
 * - Game mobile & PC: top up LANGSUNG ke akun game, jadi pembeli wajib mengisi ID akun.
 * - Voucher & gift card (Steam Wallet, Roblox, Google Play, ...): pembeli menerima
 *   KODE yang ditukarkan sendiri, jadi tidak perlu ID akun.
 */
enum KategoriGame: string
{
    case Mobile = 'mobile';
    case Pc = 'pc';
    case Voucher = 'voucher';

    public function label(): string
    {
        return match ($this) {
            self::Mobile => 'Game mobile',
            self::Pc => 'Game PC',
            self::Voucher => 'Voucher & gift card',
        };
    }

    /** Label pendek untuk tombol filter di beranda. */
    public function labelPendek(): string
    {
        return match ($this) {
            self::Mobile => 'Game HP',
            self::Pc => 'Game PC',
            self::Voucher => 'Voucher',
        };
    }

    public function butuhIdAkun(): bool
    {
        return $this !== self::Voucher;
    }

    /** @return array<string, string> value => label, untuk dropdown admin */
    public static function pilihan(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $k) => [$k->value => $k->label()])->all();
    }
}
