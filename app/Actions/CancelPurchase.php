<?php

namespace App\Actions;

use App\Models\Purchase;
use App\Services\Inventory;
use Illuminate\Support\Facades\DB;

/** Takes back a purchase that was typed wrong or sent back: its stock, cost price and payments no longer count. */
class CancelPurchase
{
    public function __construct(private readonly Inventory $inventory) {}

    /** @return bool False when it was cancelled before. */
    public function handle(Purchase $purchase): bool
    {
        return DB::transaction(function () use ($purchase) {
            $purchase = Purchase::query()->lockForUpdate()->findOrFail($purchase->id);
            if ($purchase->cancelled_at !== null) {
                return false;
            }
            $this->inventory->takeBack($purchase);
            $purchase->update(['cancelled_at' => now()]);

            return true;
        });
    }
}
