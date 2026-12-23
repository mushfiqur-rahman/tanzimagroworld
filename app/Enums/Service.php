<?php

namespace App\Enums;

/**
 * Outside companies the owner can connect in Admin > Connections. A new one
 * needs a case here and a class in app/Services that uses its keys.
 */
enum Service: string
{
    case PayStation = 'paystation';
    case BdCourier = 'bdcourier';
    case Facebook = 'facebook';
    case Sms = 'sms';
    case Google = 'google';

    public function label(): string
    {
        return match ($this) {
            self::PayStation => 'PayStation',
            self::BdCourier => 'BD Courier',
            self::Facebook => 'Facebook ads',
            self::Sms => 'SMS (sms.net.bd)',
            self::Google => 'Google sign-in',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::PayStation => 'fa-solid fa-credit-card',
            self::BdCourier => 'fa-solid fa-truck-fast',
            self::Facebook => 'fa-brands fa-facebook',
            self::Sms => 'fa-solid fa-comment-sms',
            self::Google => 'fa-brands fa-google',
        };
    }

    public function about(): string
    {
        return match ($this) {
            self::PayStation => 'Customers pay online with bKash, Nagad, Rocket, Upay or a card. The order is marked as paid by itself.',
            self::BdCourier => 'See on every order how many parcels this phone number received or sent back before.',
            self::Facebook => 'Tells Facebook which visits and orders came from your ads, from the browser and from the server. Visitors are asked first.',
            self::Sms => 'Customers sign in with a code sent to their mobile.',
            self::Google => 'Customers sign in with their Google account.',
        };
    }

    /** Where the owner gets the keys. */
    public function help(): string
    {
        return match ($this) {
            self::PayStation => 'Open a merchant account with PayStation. They give you the merchant ID and password.',
            self::BdCourier => 'Open an account with BD Courier and copy the API key from Settings there. The free plan has a daily limit.',
            self::Facebook => 'In Meta Events Manager, open your pixel (dataset). Under Settings > Conversions API, choose "Generate access token".',
            self::Sms => 'Open an account with sms.net.bd and copy the API key. Every SMS costs money.',
            self::Google => 'In Google Cloud, under APIs & Services > Credentials, make an OAuth client of the type "Web application".',
        };
    }

    public function website(): string
    {
        return match ($this) {
            self::PayStation => 'https://paystation.com.bd',
            self::BdCourier => 'https://bdcourier.com',
            self::Facebook => 'https://business.facebook.com/events_manager2',
            self::Sms => 'https://sms.net.bd',
            self::Google => 'https://console.cloud.google.com/apis/credentials',
        };
    }

    /** @return array{label: string, url: string}|null An address of this shop that the company asks for. */
    public function shopAddress(): ?array
    {
        return match ($this) {
            self::PayStation => ['label' => 'IPN URL: send this to PayStation, so a payment is seen even when the customer closes the page', 'url' => route('pay.notify')],
            self::Google => ['label' => 'Authorised redirect URI: paste this at Google', 'url' => route('login.google.callback')],
            default => null,
        };
    }

    /**
     * What the owner fills in. A "secret" is never shown again after saving.
     *
     * @return array<string, array{label: string, rules: list<string>, secret?: bool, required?: bool, hint?: string, options?: array<string, string>}>
     */
    public function fields(): array
    {
        $key = ['string', 'max:500', 'regex:/^[\x21-\x7E]+$/'];

        return match ($this) {
            self::PayStation => [
                'merchant_id' => ['label' => 'Merchant ID', 'rules' => ['string', 'max:60', 'regex:/^[\w-]+$/'], 'required' => true],
                'password' => ['label' => 'Password', 'rules' => $key, 'secret' => true, 'required' => true],
                'mode' => ['label' => 'Mode', 'rules' => [], 'options' => ['test' => 'Test: only staff see it, no real money', 'live' => 'Live: customers pay real money'], 'hint' => 'Test and live have different merchant IDs and passwords.'],
                'charge' => ['label' => 'Who pays the PayStation charge?', 'rules' => [], 'options' => ['shop' => 'The shop', 'customer' => 'The customer, on top of the order']],
            ],
            self::BdCourier => [
                'key' => ['label' => 'API key', 'rules' => $key, 'secret' => true, 'required' => true],
                'when' => ['label' => 'When to check', 'rules' => [], 'options' => ['button' => 'Only when staff press the button', 'always' => 'Every new website order, by itself']],
            ],
            self::Facebook => [
                'pixel_id' => ['label' => 'Pixel ID (dataset ID)', 'rules' => ['digits_between:5,25'], 'required' => true],
                'token' => ['label' => 'Conversions API access token', 'rules' => $key, 'secret' => true, 'required' => true],
                'sale' => ['label' => 'Count a sale when the order is', 'rules' => [], 'options' => ['new' => 'Placed', 'confirmed' => 'Confirmed by phone', 'delivered' => 'Delivered'], 'hint' => '"Confirmed" keeps fake orders out of your ad results.'],
                'test_code' => ['label' => 'Test event code', 'rules' => ['alpha_num:ascii', 'max:30'], 'hint' => 'Only while testing. Empty it afterwards.'],
            ],
            self::Sms => [
                'key' => ['label' => 'API key', 'rules' => $key, 'secret' => true, 'required' => true],
            ],
            self::Google => [
                'client_id' => ['label' => 'Client ID', 'rules' => $key, 'required' => true],
                'client_secret' => ['label' => 'Client secret', 'rules' => $key, 'secret' => true, 'required' => true],
            ],
        };
    }

    /** @return list<string> Like "sms.key". */
    public static function secretFields(): array
    {
        return collect(self::cases())->flatMap(fn (self $s) => collect($s->fields())->filter(fn (array $f) => $f['secret'] ?? false)
            ->keys()->map(fn (string $name) => "{$s->value}.{$name}"))->all();
    }

    /** Shown on the privacy page while this service is on. */
    public function privacyNote(): string
    {
        return match ($this) {
            self::PayStation => __('PayStation: takes online payments. It gets your name, mobile number, email, address and the amount. We never see your card number or PIN.'),
            self::BdCourier => __('BD Courier: tells us about earlier deliveries to a mobile number, to stop fake orders. It gets your mobile number.'),
            self::Facebook => __('Facebook (Meta): measures our ads, only if you allow it. It gets the pages and products you look at, your IP address and browser type, and with an order your mobile number and email in scrambled form.'),
            self::Sms => __('sms.net.bd: sends sign-in codes. It gets your mobile number.'),
            self::Google => __('Google: signs you in if you choose it. It tells us your name and email address.'),
        };
    }
}
