<?php

namespace App\Enums;

enum PaymentMethod: string
{
    case Cod = 'cod';
    case PartialCod = 'partial_cod';
    case SslCommerz = 'sslcommerz';
    case Bkash = 'bkash';
    case Nagad = 'nagad';

    public function label(): string
    {
        return match ($this) {
            self::Cod => 'Cash on Delivery (COD)',
            self::PartialCod => 'Partial COD (Pay Advance Online)',
            self::SslCommerz => 'SSLCommerz (Card / MFS / Banking)',
            self::Bkash => 'bKash',
            self::Nagad => 'Nagad',
        };
    }

    public function isOnline(): bool
    {
        return $this !== self::Cod;
    }
}
