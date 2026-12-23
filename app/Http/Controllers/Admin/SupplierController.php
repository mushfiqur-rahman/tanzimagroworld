<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Supplier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SupplierController extends Controller
{
    public function index(): View
    {
        return view('admin.suppliers.index', [
            'suppliers' => Supplier::query()->with(['purchases' => fn ($q) => $q->valid()->with('payments')])->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $supplier = Supplier::query()->create($this->validated($request));
        ActivityLog::record('supplier.create', $supplier->name);

        return back()->with('success', 'Supplier added.');
    }

    public function show(Supplier $supplier): View
    {
        return view('admin.suppliers.show', [
            'supplier' => $supplier,
            'purchases' => $supplier->purchases()->with(['supplier', 'items', 'payments'])->orderByDesc('bought_on')->orderByDesc('id')->get(),
        ]);
    }

    public function update(Request $request, Supplier $supplier): RedirectResponse
    {
        $supplier->update($this->validated($request, $supplier));
        ActivityLog::record('supplier.update', $supplier->name);

        return back()->with('success', 'Supplier saved.');
    }

    public function destroy(Supplier $supplier): RedirectResponse
    {
        if ($supplier->purchases()->exists()) {
            return back()->with('error', 'This supplier has purchases, so it has to stay.');
        }
        $supplier->delete();
        ActivityLog::record('supplier.delete', $supplier->name);

        return redirect()->route('admin.suppliers.index')->with('success', 'Supplier deleted.');
    }

    /** @return array<string, mixed> */
    private function validated(Request $request, ?Supplier $current = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:80', Rule::unique('suppliers', 'name')->ignore($current)],
            'phone' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:200'],
            'note' => ['nullable', 'string', 'max:500'],
        ], ['name.unique' => 'That supplier is already on the list.']);
    }
}
