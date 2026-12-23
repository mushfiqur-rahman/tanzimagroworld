<?php

namespace App\Http\Controllers\Store;

use App\Actions\ConfirmOnlinePayment;
use App\Actions\StartOnlinePayment;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Payment;
use App\Services\PayStation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Throwable;

/** Sends a customer to PayStation and takes them back. */
class PaymentController extends Controller
{
    public function start(Request $request, Order $order, PayStation $payStation, StartOnlinePayment $start): RedirectResponse
    {
        abort_unless($this->isTheirs($request, $order), 404);
        if (! $order->canBePaidOnline() || ! $payStation->isOffered()) {
            return $this->toOrder($request, $order);
        }
        try {
            $url = $start->handle($order);
        } catch (Throwable $e) {
            report($e);

            return $this->toOrder($request, $order)->with('error', __('Online payment did not open. Your order is safe. Please try again, or pay when we call you.'));
        }

        return $url === null ? $this->toOrder($request, $order)->with('success', __('We have your payment. Thank you!')) : redirect()->away($url);
    }

    /** Anyone can open this address, so it only makes us ask PayStation. */
    public function back(Request $request, Payment $payment, ConfirmOnlinePayment $confirm): RedirectResponse
    {
        $paid = rescue(fn () => $confirm->handle($payment), false);

        return $this->toOrder($request, $payment->order)->with(...$paid
            ? ['success', __('We have your payment. Thank you!')]
            : ['error', __('We have not received a payment yet. If money left your account, please call us before you pay again.')]);
    }

    /** PayStation's server calls this. It repeats the call until it gets a 200. */
    public function notify(Request $request, ConfirmOnlinePayment $confirm): JsonResponse
    {
        $invoice = $request->input('invoice_number');
        $payment = is_string($invoice) ? Payment::query()->where('invoice', $invoice)->first() : null;
        abort_if($payment === null, 404);

        return rescue(fn () => $confirm->handle($payment), false)
            ? response()->json(['status' => 'success'])
            : response()->json(['status' => 'not confirmed'], 409);
    }

    private function isTheirs(Request $request, Order $order): bool
    {
        return $request->session()->get('last_order') === $order->id
            || ($order->user_id !== null && $order->user_id === $request->user()?->id);
    }

    private function toOrder(Request $request, Order $order): RedirectResponse
    {
        return match (true) {
            $request->session()->get('last_order') === $order->id => redirect()->route('checkout.received'),
            $this->isTheirs($request, $order) => redirect()->route('account.orders.show', $order),
            default => redirect()->route('track'),
        };
    }
}
