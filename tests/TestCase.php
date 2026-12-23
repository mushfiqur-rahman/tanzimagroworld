<?php

namespace Tests;

use App\Actions\OrderDetails;
use App\Actions\PlaceOrder;
use App\Models\Order;
use App\Models\ProductVariant;
use App\Models\User;
use App\Support\Geo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    use RefreshDatabase;

    protected const PHONE = '01712345678';

    /** @return array<string, mixed> A valid address form, inside or outside Dhaka. */
    protected function addressForm(bool $dhaka = true, array $changes = []): array
    {
        $geo = app(Geo::class);
        $district = $geo->districts()->keys()->first(fn ($id) => (Geo::zone((int) $id)->value === 'dhaka') === $dhaka);

        return $changes + [
            'name' => 'Rahim Uddin',
            'phone' => self::PHONE,
            'district_id' => $district,
            'upazila_id' => $geo->upazilas((int) $district)->keys()->first(),
            'line' => 'House 4, Road 7',
        ];
    }

    protected function placeOrder(?User $user = null, int $qty = 1, ?ProductVariant $variant = null, string $phone = self::PHONE, ?string $ip = null): Order
    {
        $variant ??= ProductVariant::factory()->create();
        $form = $this->addressForm();

        return app(PlaceOrder::class)->handle([$variant->id => $qty], new OrderDetails(
            name: $form['name'], phone: $phone, districtId: (int) $form['district_id'],
            upazilaId: (int) $form['upazila_id'], addressLine: $form['line'], userId: $user?->id, ip: $ip,
        ))->refresh();
    }
}
