<?php

namespace App\Http\Controllers\Admin;

use App\Enums\StockLoss;
use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\ProductVariant;
use App\Models\StockMovement;
use App\Services\Inventory;
use App\Services\Reports;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class InventoryController extends Controller
{
    public function index(Request $request, Reports $reports): View
    {
        $filters = $request->validate(['q' => ['nullable', 'string', 'max:80'], 'show' => ['nullable', Rule::in(['low', 'out', 'uncounted'])]]);
        $variants = ProductVariant::query()->with('product')
            ->when($filters['q'] ?? null, fn ($q, $text) => $q->whereHas('product', fn ($p) => $p->whereLike('name', '%'.addcslashes($text, '%_\\').'%')))
            ->when($filters['show'] ?? null, fn ($q, $show) => match ($show) {
                'low' => $q->whereNotNull('stock')->whereColumn('stock', '<=', 'low_stock'),
                'out' => $q->where('stock', '<=', 0),
                'uncounted' => $q->whereNull('stock'),
            })
            ->orderBy('product_id')->orderBy('sort')->paginate(40)->withQueryString();

        return view('admin.inventory.index', [
            'variants' => $variants,
            'sold' => $reports->soldLately($variants->pluck('id')->all()),
            'totals' => $reports->stockTotals(),
            'movements' => StockMovement::query()->with(['variant.product', 'user', 'order', 'purchase'])->latest('id')->limit(15)->get(),
        ]);
    }

    public function show(ProductVariant $variant, Reports $reports): View
    {
        return view('admin.inventory.show', [
            'variant' => $variant->load('product'),
            'sold' => $reports->soldLately([$variant->id])[$variant->id] ?? 0,
            'movements' => $variant->movements()->with(['variant.product', 'user', 'order', 'purchase'])->latest('id')->paginate(30),
        ]);
    }

    public function update(Request $request, ProductVariant $variant, Inventory $inventory): RedirectResponse
    {
        $data = $request->validate([
            'stock' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'low_stock' => ['required', 'integer', 'min:0', 'max:1000000'],
        ]);
        $before = $variant->stock;
        $variant->update(['low_stock' => $data['low_stock']]);
        $inventory->set($variant, isset($data['stock']) ? (int) $data['stock'] : null);
        ActivityLog::record('stock.update', "{$variant->product->name}, {$variant->label}", ['from' => $before, 'to' => $data['stock'] ?? null]);

        return back()->with('success', 'Stock saved.');
    }

    public function writeOff(Request $request, ProductVariant $variant, Inventory $inventory): RedirectResponse
    {
        $data = $request->validate([
            'qty' => ['required', 'integer', 'min:1', 'max:1000000'],
            'why' => ['required', Rule::enum(StockLoss::class)],
            'note' => ['nullable', 'string', 'max:200'],
        ]);
        $inventory->writeOff($variant, (int) $data['qty'], StockLoss::from($data['why']), $data['note'] ?? null);
        ActivityLog::record('stock.write_off', "{$variant->product->name}, {$variant->label}", ['qty' => (int) $data['qty'], 'why' => $data['why']]);

        return back()->with('success', 'Taken out of stock.');
    }
}
