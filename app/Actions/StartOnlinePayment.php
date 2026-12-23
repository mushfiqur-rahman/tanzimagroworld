<?php

namespace App\Actions;

use App\Models\Order;
use App\Models\Payment;
use App\Services\PayStation;
use Illuminate\Support\Str;

/** Opens a payment for what is still due on an order. The amount comes from the database. */
class StartOnlinePayment
{
    public function __construct(private readonly PayStation $payStation, private readonly ConfirmOnlinePayment $confirm) {}

    /** @return string|null Where the customer pays. Null when an earlier try turns out to be paid already. */
    public function handle(Order $order): ?string
    {
        // Someone who paid and closed the page too early must not pay twice.
        foreach (Payment::query()->where('order_id', $order->id)->whereNull('paid_at')->latest('id')->limit(3)->get() as $earlier) {
            if ($this->confirm->handle($earlier)) {
                return null;
            }
        }
        $payment = Payment::query()->create([
            'order_id' => $order->id,
            'invoice' => $order->number.Str::upper(Str::random(8)),
            'amount' => $order->amountDue(),
            'is_test' => $this->payStation->isTest(),
        ]);

        return $this->payStation->open($payment);
    }
}
