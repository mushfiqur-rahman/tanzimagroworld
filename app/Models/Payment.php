<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One try to pay an order online. Only App\Actions\ConfirmOnlinePayment may mark it as paid. */
class Payment extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['is_test' => 'boolean', 'paid_at' => 'datetime'];
    }

    public function getRouteKeyName(): string
    {
        return 'invoice';
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}
