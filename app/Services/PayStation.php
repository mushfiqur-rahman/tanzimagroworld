<?php

namespace App\Services;

use App\Enums\Service;
use App\Models\Payment;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/** Talks to the payment company. See https://paystation.com.bd/documentation. */
class PayStation
{
    public function __construct(private readonly Connections $connections) {}

    public function isTest(): bool
    {
        return $this->connections->get(Service::PayStation, 'mode') !== 'live';
    }

    /** Nobody but staff may "pay" with test money. */
    public function isOffered(): bool
    {
        return $this->connections->isReady(Service::PayStation) && (! $this->isTest() || Auth::user()?->isStaff());
    }

    /** @return string The address of the page where the customer pays. */
    public function open(Payment $payment): string
    {
        $order = $payment->order;
        $answer = $this->api($payment)->post('/initiate-payment', [
            'merchantId' => $this->connections->get(Service::PayStation, 'merchant_id'),
            'password' => $this->connections->get(Service::PayStation, 'password'),
            'invoice_number' => $payment->invoice,
            'currency' => 'BDT',
            'payment_amount' => $payment->amount,
            'pay_with_charge' => $this->connections->get(Service::PayStation, 'charge') === 'customer' ? 1 : 0,
            'reference' => $order->number,
            'cust_name' => $order->name,
            'cust_phone' => $order->phone,
            // PayStation needs an email, and most customers do not give one.
            'cust_email' => $order->email ?: (app(ShopSettings::class)->get('contact.email') ?: config('mail.from.address')),
            'cust_address' => $order->address,
            'callback_url' => route('pay.return', $payment),
        ])->throw();

        $url = (string) $answer->json('payment_url');
        if ((string) $answer->json('status_code') !== '200' || ! $this->isTheirs($url)) {
            $this->connections->failed(Service::PayStation, 'PayStation did not open a payment: '.$this->said($answer->json('message')));
            throw new RuntimeException('PayStation did not open a payment.');
        }
        $this->connections->worked(Service::PayStation);

        return $url;
    }

    /**
     * Asks PayStation itself what happened. What the browser or a notification says is never trusted.
     *
     * @return array{trx_id: string, amount: float, method: string}|null Null when it is not paid.
     */
    public function paid(Payment $payment): ?array
    {
        $answer = $this->api($payment)->withHeaders(['merchantId' => (string) $this->connections->get(Service::PayStation, 'merchant_id')])
            ->post('/transaction-status', ['invoice_number' => $payment->invoice])->throw();
        $data = $answer->json('data');

        if ((string) $answer->json('status_code') !== '200' || ! is_array($data)
            || ($data['invoice_number'] ?? null) !== $payment->invoice
            || strtolower((string) ($data['trx_status'] ?? '')) !== 'success'
            || blank($data['trx_id'] ?? null) || ! is_numeric($data['payment_amount'] ?? null)) {
            return null;
        }

        return ['trx_id' => (string) $data['trx_id'], 'amount' => (float) $data['payment_amount'], 'method' => $this->said($data['payment_method'] ?? '')];
    }

    private function api(Payment $payment): PendingRequest
    {
        return Http::asForm()->acceptJson()->connectTimeout(5)->timeout(20)
            ->baseUrl($payment->is_test ? 'https://sandbox.paystation.com.bd' : 'https://api.paystation.com.bd');
    }

    /** Customers are only ever sent to PayStation, whatever the answer says. */
    private function isTheirs(string $url): bool
    {
        $parts = parse_url($url) ?: [];

        return ($parts['scheme'] ?? '') === 'https' && ! isset($parts['user'])
            && preg_match('/(^|\.)paystation\.com\.bd$/i', $parts['host'] ?? '') === 1;
    }

    private function said(mixed $text): string
    {
        return is_string($text) ? mb_substr(trim(preg_replace('/[^\p{L}\p{N} .,:_-]/u', '', mb_scrub($text))), 0, 100) : '';
    }
}
