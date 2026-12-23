<?php

namespace App\Services;

use App\Enums\StockLoss;
use App\Models\Order;
use App\Models\ProductVariant;
use App\Models\Purchase;
use App\Models\StockMovement;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** The only place stock changes, so every change is also written to the stock history. */
class Inventory
{
    /** Changes stock by an amount. Sizes without stock tracking are left alone. */
    public function adjust(ProductVariant $variant, int $change, string $reason, ?Order $order = null): void
    {
        if ($variant->stock === null || $change === 0) {
            return;
        }
        $variant->forceFill(['stock' => $variant->stock + $change])->save();
        $this->log($variant, $change, $reason, ['order_id' => $order?->id]);
    }

    /** Sets the counted amount. Null turns stock tracking off. */
    public function set(ProductVariant $variant, ?int $stock, string $reason = 'Counted'): void
    {
        DB::transaction(function () use ($variant, $stock, $reason) {
            $current = ProductVariant::query()->lockForUpdate()->findOrFail($variant->id);
            if ($current->stock === $stock) {
                return;
            }
            $change = ($stock ?? 0) - ($current->stock ?? 0);
            $current->forceFill(['stock' => $stock])->save();
            $this->log($current, $change, $stock === null ? 'Tracking turned off' : $reason);
        });
    }

    /** Puts an order's items back on the shelf. Call inside a transaction. */
    public function restock(Order $order, string $reason): void
    {
        $quantities = $order->items->whereNotNull('variant_id')->groupBy('variant_id')->map->sum('qty');
        $variants = ProductVariant::query()->whereKey($quantities->keys())->orderBy('id')->lockForUpdate()->get();
        foreach ($variants as $variant) {
            $this->adjust($variant, $quantities[$variant->id], $reason, $order);
        }
    }

    /** Notes the value of returned goods that cannot be sold again. They left the shelf with the order. */
    public function loseReturn(Order $order): void
    {
        foreach ($order->items as $item) {
            $this->log($item->variant_id, 0, 'Returned, cannot be sold', ['order_id' => $order->id, 'loss' => $item->qty * (int) $item->unit_cost]);
        }
    }

    /**
     * Puts bought goods on the shelf. The cost price becomes the average of what was there and
     * what came in. A size that was not counted is counted from now on. Call inside a transaction, with the row locked.
     */
    public function receive(ProductVariant $variant, int $qty, float $paid, Purchase $purchase): void
    {
        $there = max(0, (int) $variant->stock);
        $cost = $variant->cost === null ? $paid / $qty : ($there * $variant->cost + $paid) / ($there + $qty);
        $variant->forceFill(['stock' => (int) $variant->stock + $qty, 'cost' => (int) round($cost)])->save();
        $this->log($variant, $qty, 'Bought', ['purchase_id' => $purchase->id]);
    }

    /**
     * Undoes receive(). Stock may drop below zero when some was sold already: entering the
     * purchase again with the right amount then gives the right stock. Call inside a transaction.
     */
    public function takeBack(Purchase $purchase): void
    {
        $items = $purchase->items()->whereNotNull('variant_id')->get()->keyBy('variant_id');
        $variants = ProductVariant::query()->whereKey($items->keys())->orderBy('id')->lockForUpdate()->get();
        foreach ($variants as $variant) {
            $item = $items[$variant->id];
            // A later purchase or a cost typed by hand is newer, so it stays.
            if ($variant->cost === $item->cost_after) {
                $variant->forceFill(['cost' => $item->cost_before])->save();
            }
            if (! $item->was_counted && $this->onlySoldSince($variant, $purchase)) {
                $variant->forceFill(['stock' => null])->save();
                $this->log($variant, -$item->qty, 'Purchase cancelled', ['purchase_id' => $purchase->id]);
            } elseif ($variant->stock !== null) {
                $variant->forceFill(['stock' => $variant->stock - $item->qty])->save();
                $this->log($variant, -$item->qty, 'Purchase cancelled', ['purchase_id' => $purchase->id]);
            }
        }
    }

    /** Takes goods off the shelf that were not sold, and keeps what they had cost for the profit report. */
    public function writeOff(ProductVariant $variant, int $qty, StockLoss $why, ?string $note = null): void
    {
        DB::transaction(function () use ($variant, $qty, $why, $note) {
            $variant = ProductVariant::query()->lockForUpdate()->findOrFail($variant->id);
            if ($variant->stock === null || $qty > $variant->stock) {
                throw ValidationException::withMessages(['qty' => $variant->stock === null
                    ? 'This size is not counted yet. Save how many you have first.'
                    : "Only {$variant->stock} are in stock."]);
            }
            $variant->forceFill(['stock' => $variant->stock - $qty])->save();
            $this->log($variant, -$qty, $why->label(), ['loss' => $qty * (int) $variant->cost, 'note' => $note]);
        });
    }

    private function onlySoldSince(ProductVariant $variant, Purchase $purchase): bool
    {
        $received = StockMovement::query()->where('variant_id', $variant->id)->where('purchase_id', $purchase->id)->min('id');

        return StockMovement::query()->where('variant_id', $variant->id)->where('id', '>', $received)->whereNull('order_id')->doesntExist();
    }

    /** @param  array<string, mixed>  $more */
    private function log(ProductVariant|int|null $variant, int $change, string $reason, array $more = []): void
    {
        StockMovement::query()->create([
            'variant_id' => $variant instanceof ProductVariant ? $variant->id : $variant,
            'user_id' => Auth::id(),
            'change' => $change,
            'reason' => $reason,
        ] + $more);
    }
}
