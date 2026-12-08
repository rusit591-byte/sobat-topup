<?php

namespace App\Enums;

enum MetodeBayar: string
{
    case Qris = 'qris';
    case BcaVa = 'bca_va';
    case Dana = 'dana';
    case Gopay = 'gopay';

    public function label(): string
    {
        return match ($this) {
            self::Qris => 'QRIS',
            self::BcaVa => 'Virtual Account BCA',
            self::Dana => 'DANA',
            self::Gopay => 'GoPay',
        };
    }
}
