<?php

namespace App\Enums;

enum PaymentMethod: string
{
    case Cod = 'cod';
    case Bkash = 'bkash';
    case Nagad = 'nagad';
    case PayStation = 'paystation';

    public function label(): string
    {
        return __(match ($this) {
            self::Cod => 'Cash on delivery',
            self::Bkash => 'bKash',
            self::Nagad => 'Nagad',
            self::PayStation => 'Pay online (bKash, Nagad or card)',
        });
    }

    /** The customer sends the money first and types in the transaction ID. */
    public function needsReference(): bool
    {
        return in_array($this, [self::Bkash, self::Nagad], true);
    }
}
