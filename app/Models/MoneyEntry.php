<?php

namespace App\Models;

use App\Enums\MoneyKind;
use Illuminate\Database\Eloquent\Model;

/** Money in or out that belongs to no order, purchase or expense. */
class MoneyEntry extends Model
{
    protected $fillable = ['kind', 'amount', 'happened_on', 'note'];

    protected function casts(): array
    {
        return ['kind' => MoneyKind::class, 'amount' => 'integer', 'happened_on' => 'date'];
    }
}
