<?php

namespace App\Enums;

enum PaymentMethod: string
{
    case Cod = 'cod';
    case Bkash = 'bkash';
    case Nagad = 'nagad';

    public function label(): string
    {
        return __(match ($this) {
            self::Cod => 'Cash on delivery',
            self::Bkash => 'bKash',
            self::Nagad => 'Nagad',
        });
    }
}
