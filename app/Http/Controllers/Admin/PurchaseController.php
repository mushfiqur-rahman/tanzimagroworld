<?php

namespace App\Http\Controllers\Admin;

use App\Actions\CancelPurchase;
use App\Actions\ReceivePurchase;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\PurchaseRequest;
use App\Models\ActivityLog;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\Supplier;
use App\Services\Cashbook;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PurchaseController extends Controller
{
    public function index(Request $request, Cashbook $cashbook): View
    {
        $filters = $request->validate(['supplier' => ['nullable', 'integer'], 'due' => ['nullable', 'boolean']]);
        $paid = '(select coalesce(sum(amount), 0) from supplier_payments where purchase_id = purchases.id)';

        return view('admin.purchases.index', [
            'purchases' => Purchase::query()->with(['supplier', 'items', 'payments'])
                ->when($filters['supplier'] ?? null, fn ($q, $id) => $q->where('supplier_id', $id))
                ->when($request->boolean('due'), fn ($q) => $q->valid()->whereRaw("total > {$paid}"))
                ->orderByDesc('bought_on')->orderByDesc('id')->paginate(25)->withQueryString(),
            'suppliers' => Supplier::query()->orderBy('name')->pluck('name', 'id'),
            'month' => (int) Purchase::query()->valid()->whereDate('bought_on', '>=', now()->startOfMonth()->toDateString())->sum('total'),
            'owed' => $cashbook->owedToSuppliers(),
        ]);
    }

    public function create(Request $request): View
    {
        $data = $request->validate(['variant' => ['nullable', 'integer'], 'supplier' => ['nullable', 'integer']]);

        return view('admin.purchases.create', [
            'products' => Product::query()->with('variants')->orderBy('name')->get(),
            'suppliers' => Supplier::query()->orderBy('name')->pluck('name', 'id'),
            'variant' => $data['variant'] ?? null,
            'supplier' => $data['supplier'] ?? null,
        ]);
    }

    public function store(PurchaseRequest $request, ReceivePurchase $receive): RedirectResponse
    {
        $purchase = $receive->handle($request->validated());
        ActivityLog::record('purchase.create', $purchase->number(), ['supplier' => $purchase->supplier->name, 'total' => $purchase->total]);

        return redirect()->route('admin.purchases.show', $purchase)->with('success', 'Purchase saved. The goods are in stock.');
    }

    public function show(Purchase $purchase): View
    {
        return view('admin.purchases.show', ['purchase' => $purchase->load(['supplier', 'user', 'items.variant', 'payments.user'])]);
    }

    public function cancel(Purchase $purchase, CancelPurchase $cancel): RedirectResponse
    {
        if ($cancel->handle($purchase)) {
            ActivityLog::record('purchase.cancel', $purchase->number(), ['total' => $purchase->total]);
        }

        return back()->with('success', 'Purchase cancelled. Its stock and payments no longer count.');
    }
}
