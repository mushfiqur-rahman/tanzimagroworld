<?php

namespace App\Http\Requests;

use App\Actions\OrderDetails;
use App\Enums\PaymentMethod;
use App\Services\AdTracking;
use App\Services\ShopSettings;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CheckoutRequest extends FormRequest
{
    use AddressRules;

    /** @return array<string, array<int, mixed>> */
    public function rules(ShopSettings $settings): array
    {
        return $this->addressRules() + [
            'email' => ['nullable', 'string', 'email', 'max:255'],
            'payment_method' => ['required', Rule::enum(PaymentMethod::class)->only($settings->paymentMethods())],
            'payment_ref' => ['nullable', 'required_if:payment_method,bkash,nagad', 'string', 'alpha_num:ascii', 'min:6', 'max:30'],
            'coupon' => ['nullable', 'string', 'max:30'],
            'note' => ['nullable', 'string', 'max:500'],
        ];
    }

    /** A hidden field that people never see. Only bots fill it in. */
    public function looksAutomated(): bool
    {
        return $this->filled('website');
    }

    public function details(): OrderDetails
    {
        $method = PaymentMethod::from($this->validated('payment_method'));

        return new OrderDetails(
            name: $this->validated('name'),
            phone: $this->validated('phone'),
            districtId: (int) $this->validated('district_id'),
            upazilaId: (int) $this->validated('upazila_id'),
            addressLine: $this->validated('line'),
            paymentMethod: $method,
            paymentRef: $method->needsReference() ? $this->validated('payment_ref') : null,
            couponCode: $this->validated('coupon'),
            customerNote: $this->validated('note'),
            userId: $this->user()?->id,
            email: $this->validated('email'),
            ip: $this->ip(),
            userAgent: $this->userAgent(),
            adIds: app(AdTracking::class)->idsForOrder($this),
        );
    }
}
