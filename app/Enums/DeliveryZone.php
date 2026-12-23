<?php

namespace App\Enums;

enum DeliveryZone: string
{
    case Dhaka = 'dhaka';
    case Outside = 'outside';

    public function label(): string
    {
        return __(match ($this) {
            self::Dhaka => 'Inside Dhaka',
            self::Outside => 'Outside Dhaka',
        });
    }
}
