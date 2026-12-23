<?php

namespace App\Services;

use App\Enums\DeliveryZone;
use App\Enums\PaymentMethod;
use App\Models\Setting;
use Illuminate\Support\Facades\Cache;

/**
 * Settings the owner edits in Admin > Settings. Defaults live in config/shop.php
 * and anything saved in the database is laid over them.
 */
class ShopSettings
{
    private const CACHE_KEY = 'shop.settings';

    private ?array $values = null;

    public function get(string $key): mixed
    {
        return data_get($this->all(), $key);
    }

    /** @return array<string, mixed> */
    public function all(): array
    {
        return $this->values ??= array_replace_recursive(
            config('shop.defaults'),
            Cache::rememberForever(self::CACHE_KEY, fn () => Setting::query()->pluck('value', 'key')->all()),
        );
    }

    /** @param  array<string, array<string, mixed>>  $groups */
    public function save(array $groups): void
    {
        foreach ($groups as $key => $value) {
            Setting::query()->updateOrCreate(['key' => $key], ['value' => $value]);
        }
        Cache::forget(self::CACHE_KEY);
        $this->values = null;
    }

    public function deliveryFee(DeliveryZone $zone, int $subtotal): int
    {
        $free = $this->get('delivery.free_over');

        return $free !== null && $subtotal >= $free ? 0 : (int) $this->get("delivery.{$zone->value}_fee");
    }

    /** @return list<PaymentMethod> Methods that are switched on and ready to use. */
    public function paymentMethods(): array
    {
        return array_values(array_filter(PaymentMethod::cases(), fn (PaymentMethod $m) => match ($m) {
            PaymentMethod::Cod => (bool) $this->get('payment.cod'),
            // Asked for only here, because PayStation reads these settings itself.
            PaymentMethod::PayStation => app(PayStation::class)->isOffered(),
            default => filled($this->get("payment.{$m->value}_number")),
        }));
    }

    /** At least one way to pay has to work without an outside company. */
    public function hasPaymentWithoutPayStation(): bool
    {
        return $this->get('payment.cod') || filled($this->get('payment.bkash_number')) || filled($this->get('payment.nagad_number'));
    }

    public function whatsappUrl(?string $text = null): string
    {
        $number = preg_replace('/\D/', '', (string) $this->get('contact.whatsapp'));

        return "https://wa.me/{$number}".($text ? '?text='.rawurlencode($text) : '');
    }
}
