<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Purchase;
use App\Models\SupplierPayment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SupplierPaymentController extends Controller
{
    public function store(Request $request, Purchase $purchase): RedirectResponse
    {
        $data = $request->validate([
            'amount' => ['required', 'integer', 'min:1', 'max:10000000'],
            'paid_on' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'note' => ['nullable', 'string', 'max:200'],
        ]);
        DB::transaction(function () use ($request, $purchase, $data) {
            // Locked, so pressing the button twice cannot pay more than is owed.
            $due = Purchase::query()->lockForUpdate()->findOrFail($purchase->id)->due();
            if ($data['amount'] > $due) {
                throw ValidationException::withMessages(['amount' => $due > 0 ? 'Only '.taka($due).' is left to pay.' : 'Nothing is left to pay.']);
            }
            $purchase->payments()->create($data + ['user_id' => $request->user()->id]);
        });
        ActivityLog::record('purchase.pay', $purchase->number(), ['amount' => (int) $data['amount'], 'day' => $data['paid_on']]);

        return back()->with('success', 'Payment saved.');
    }

    public function destroy(Purchase $purchase, SupplierPayment $payment): RedirectResponse
    {
        $payment->delete();
        ActivityLog::record('purchase.pay_delete', $purchase->number(), ['amount' => $payment->amount]);

        return back()->with('success', 'Payment removed.');
    }
}
