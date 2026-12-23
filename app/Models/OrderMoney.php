<?php

namespace App\Models;

use App\Enums\MoneyKind;
use Illuminate\Database\Eloquent\Model;

/** One change of the money of an order, with its day. Written by RecordOrderMoney. */
class OrderMoney extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'order_money';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['kind' => MoneyKind::class, 'amount' => 'integer', 'happened_on' => 'date'];
    }
}
