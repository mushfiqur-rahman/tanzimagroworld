<?php

namespace App\Actions;

use App\Enums\MoneyKind;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\OrderMoney;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * The only place that changes what was received, given back or paid to the courier for an
 * order, so the money page always knows how much changed and on which day.
 */
class RecordOrderMoney
{
    private const COLUMNS = ['paid_amount' => MoneyKind::Order, 'refund_amount' => MoneyKind::Refund, 'courier_cost' => MoneyKind::Courier];

    /**
     * @param  array<string, mixed>  $changes  Columns of the order.
     * @param  string|null  $day  Y-m-d, today when left out.
     */
    public function handle(Order $order, array $changes, ?string $day = null): Order
    {
        return DB::transaction(function () use ($order, $changes, $day) {
            $order = Order::query()->lockForUpdate()->findOrFail($order->id);
            $before = Arr::only($order->getAttributes(), array_keys(self::COLUMNS));
            $order->fill($changes);

            // "Paid" or "Refunded" without an amount means all of it.
            if ($order->payment_status === PaymentStatus::Paid && (int) $order->paid_amount === 0) {
                $order->paid_amount = $order->total;
            }
            if ($order->payment_status === PaymentStatus::Refunded && (int) $order->refund_amount === 0) {
                $order->refund_amount = $order->paid_amount;
            }
            $order->save();

            foreach (self::COLUMNS as $column => $kind) {
                $change = (int) $order->{$column} - (int) $before[$column];
                if ($change !== 0) {
                    OrderMoney::query()->create([
                        'order_id' => $order->id, 'user_id' => Auth::id(), 'kind' => $kind,
                        'amount' => $change, 'happened_on' => $day ?? now()->toDateString(),
                    ]);
                }
            }

            return $order;
        });
    }
}
