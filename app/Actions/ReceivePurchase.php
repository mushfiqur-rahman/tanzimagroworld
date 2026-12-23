<?php

namespace App\Actions;

use App\Models\ProductVariant;
use App\Models\Purchase;
use App\Models\Supplier;
use App\Services\Inventory;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/** Writes down goods bought from a supplier: they go on the shelf, set the cost price and may be paid straight away. */
class ReceivePurchase
{
    public function __construct(private readonly Inventory $inventory) {}

    /** @param  array<string, mixed>  $data  Validated by PurchaseRequest. */
    public function handle(array $data): Purchase
    {
        return DB::transaction(function () use ($data) {
            $supplier = isset($data['supplier_id'])
                ? Supplier::query()->findOrFail($data['supplier_id'])
                : Supplier::query()->create(['name' => $data['supplier_name'], 'phone' => $data['supplier_phone'] ?? null]);

            $rows = collect($data['items'])->keyBy('variant_id');
            $goods = (int) $rows->sum('total');
            $other = (int) ($data['other_cost'] ?? 0);

            $purchase = Purchase::query()->create([
                'supplier_id' => $supplier->id, 'user_id' => Auth::id(), 'bought_on' => $data['bought_on'], 'bill_no' => $data['bill_no'] ?? null,
                'other_cost' => $other, 'total' => $goods + $other, 'note' => $data['note'] ?? null,
            ]);

            // Locked in id order, like an order does, so the two cannot block each other.
            $variants = ProductVariant::query()->with('product')->whereKey($rows->keys())->orderBy('id')->lockForUpdate()->get();
            foreach ($variants as $variant) {
                $qty = (int) $rows[$variant->id]['qty'];
                $total = (int) $rows[$variant->id]['total'];
                $share = $goods > 0 ? $other * $total / $goods : $other / $variants->count();
                $item = $purchase->items()->make([
                    'variant_id' => $variant->id, 'product_name' => $variant->product->name, 'variant_label' => $variant->label,
                    'qty' => $qty, 'total' => $total, 'was_counted' => $variant->stock !== null, 'cost_before' => $variant->cost,
                ]);
                $this->inventory->receive($variant, $qty, $total + $share, $purchase);
                $item->cost_after = $variant->cost;
                $item->save();
            }

            if (($paid = (int) ($data['paid'] ?? 0)) > 0) {
                $purchase->payments()->create(['amount' => $paid, 'paid_on' => $data['bought_on'], 'user_id' => Auth::id()]);
            }

            return $purchase;
        });
    }
}
