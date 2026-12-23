<?php

namespace App\Enums;

/** Why goods left the shelf without being sold. */
enum StockLoss: string
{
    case Damaged = 'damaged';
    case Expired = 'expired';
    case Missing = 'missing';
    case Used = 'used';

    public function label(): string
    {
        return match ($this) {
            self::Damaged => 'Damaged',
            self::Expired => 'Too old to sell',
            self::Missing => 'Lost or stolen',
            self::Used => 'Own use, gift or sample',
        };
    }
}
