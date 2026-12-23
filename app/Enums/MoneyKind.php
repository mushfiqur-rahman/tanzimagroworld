<?php

namespace App\Enums;

/** Every way money comes into the shop or leaves it. */
enum MoneyKind: string
{
    case Order = 'order';
    case Refund = 'refund';
    case Courier = 'courier';
    case Purchase = 'purchase';
    case Expense = 'expense';
    case OtherIncome = 'other_income';
    case OwnerIn = 'owner_in';
    case OwnerOut = 'owner_out';

    public function label(): string
    {
        return match ($this) {
            self::Order => 'Customers paid',
            self::Refund => 'Given back to customers',
            self::Courier => 'Courier cost of orders',
            self::Purchase => 'Paid to suppliers',
            self::Expense => 'Expenses',
            self::OtherIncome => 'Other income',
            self::OwnerIn => 'Owner put money in',
            self::OwnerOut => 'Owner took money out',
        };
    }

    public function isIn(): bool
    {
        return in_array($this, [self::Order, self::OtherIncome, self::OwnerIn], true);
    }

    /**
     * What is typed in by hand on the money page. The rest comes from orders, purchases and expenses.
     *
     * @return list<self>
     */
    public static function byHand(): array
    {
        return [self::OtherIncome, self::OwnerIn, self::OwnerOut];
    }
}
