<?php

namespace App\Enums;

enum MetodeBayar: string
{
    case Qris = 'qris';
    case Dana = 'dana';
    case Gopay = 'gopay';
    case Ovo = 'ovo';
    case ShopeePay = 'shopeepay';
    case BcaVa = 'bca_va';
    case BriVa = 'bri_va';
    case BniVa = 'bni_va';
    case MandiriVa = 'mandiri_va';
    case Alfamart = 'alfamart';
    case Indomaret = 'indomaret';

    public function label(): string
    {
        return match ($this) {
            self::Qris => 'QRIS',
            self::Dana => 'DANA',
            self::Gopay => 'GoPay',
            self::Ovo => 'OVO',
            self::ShopeePay => 'ShopeePay',
            self::BcaVa => 'Virtual Account BCA',
            self::BriVa => 'Virtual Account BRI',
            self::BniVa => 'Virtual Account BNI',
            self::MandiriVa => 'Virtual Account Mandiri',
            self::Alfamart => 'Alfamart',
            self::Indomaret => 'Indomaret',
        };
    }

    /** Nama pendek untuk ubin pembayaran. */
    public function labelPendek(): string
    {
        return match ($this) {
            self::BcaVa => 'BCA',
            self::BriVa => 'BRI',
            self::BniVa => 'BNI',
            self::MandiriVa => 'Mandiri',
            default => $this->label(),
        };
    }

    public function grup(): string
    {
        return match ($this) {
            self::Qris => 'QRIS',
            self::Dana, self::Gopay, self::Ovo, self::ShopeePay => 'E-wallet',
            self::BcaVa, self::BriVa, self::BniVa, self::MandiriVa => 'Virtual account',
            self::Alfamart, self::Indomaret => 'Gerai retail',
        };
    }

    public function keterangan(): string
    {
        return match ($this->grup()) {
            'QRIS' => 'Scan dari aplikasi bank atau e-wallet apa pun',
            'E-wallet' => 'Bayar langsung dari aplikasinya',
            'Virtual account' => 'Transfer ke nomor VA',
            default => 'Bayar tunai di kasir',
        };
    }

    /**
     * Kode kanal pembayaran di Midtrans Snap (enabled_payments).
     * DANA dan OVO belum tersedia langsung di Snap, jadi dibayar lewat QRIS
     * (QR-nya bisa di-scan dari aplikasi DANA / OVO).
     */
    public function kanalMidtrans(): string
    {
        return match ($this) {
            self::Qris, self::Dana, self::Ovo => 'other_qris',
            self::Gopay => 'gopay',
            self::ShopeePay => 'shopeepay',
            self::BcaVa => 'bca_va',
            self::BriVa => 'bri_va',
            self::BniVa => 'bni_va',
            self::MandiriVa => 'echannel',
            self::Alfamart => 'alfamart',
            self::Indomaret => 'indomaret',
        };
    }

    /** @return array<string, list<self>> ['QRIS' => [...], 'E-wallet' => [...], ...] */
    public static function perGrup(): array
    {
        $hasil = [];

        foreach (self::cases() as $metode) {
            $hasil[$metode->grup()][] = $metode;
        }

        return $hasil;
    }
}
