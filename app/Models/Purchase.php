<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Goods bought from a supplier. Written by ReceivePurchase and CancelPurchase, because it moves stock and cost prices. */
class Purchase extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['bought_on' => 'date', 'other_cost' => 'integer', 'total' => 'integer', 'cancelled_at' => 'datetime'];
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(PurchaseItem::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(SupplierPayment::class)->orderBy('paid_on')->orderBy('id');
    }

    public function scopeValid(Builder $query): void
    {
        $query->whereNull('cancelled_at');
    }

    /** Adds "paid", the taka paid so far. */
    public function scopeWithPaid(Builder $query): void
    {
        $query->withSum('payments as paid', 'amount');
    }

    public function number(): string
    {
        return 'P-'.str_pad((string) $this->id, 4, '0', STR_PAD_LEFT);
    }

    /** Taka the shop still owes for it. */
    public function due(): int
    {
        return $this->cancelled_at ? 0 : $this->total - (int) $this->payments->sum('amount');
    }
}
