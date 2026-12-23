<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Models\Expense;
use App\Models\Order;
use App\Models\Payment;
use App\Models\ProductVariant;
use App\Models\Purchase;
use App\Models\Supplier;
use App\Models\User;
use App\Services\Cashbook;
use App\Services\Reports;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Buying goods, all money in and out, and what stock is worth. */
class MoneyTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->staff()->create());
    }

    public function test_a_purchase_fills_the_stock_sets_the_cost_and_leaves_a_debt(): void
    {
        $honey = ProductVariant::factory()->create(['stock' => 10, 'cost' => 100]);
        $oil = ProductVariant::factory()->create(['stock' => null, 'cost' => null]);

        $this->get("/admin/purchases/create?variant={$oil->id}")->assertOk()->assertSee("<option value=\"{$oil->id}\" selected>{$oil->product->name}, {$oil->label}", false);
        // 200 taka transport is shared by price: 150 for the honey, 50 for the oil.
        $this->buy([[$honey, 10, 3000], [$oil, 5, 1000]], ['other_cost' => 200, 'paid' => 1200])->assertSessionHasNoErrors();

        $purchase = Purchase::query()->sole();
        $this->assertSame([4200, 3000], [$purchase->total, $purchase->due()]);
        $this->assertSame('Karim', $purchase->supplier->name);
        $this->assertSame([20, 208], [$honey->refresh()->stock, $honey->cost], '10 at 100 and 10 at 315 taka.');
        $this->assertSame([5, 210], [$oil->refresh()->stock, $oil->cost], 'It is counted from now on.');
        $this->assertSame(['in' => 0, 'out' => 1200, 'end' => -1200], $this->cash());

        $url = "/admin/purchases/{$purchase->id}";
        $this->get($url)->assertOk()->assertSee(taka(3000));
        $pay = ['amount' => 3001, 'paid_on' => now()->toDateString()];
        $this->post("{$url}/payments", $pay)->assertSessionHasErrors('amount');
        $this->post("{$url}/payments", ['amount' => 3000] + $pay)->assertSessionHasNoErrors();
        $this->post("{$url}/payments", ['amount' => 1] + $pay)->assertSessionHasErrors('amount');
        $this->assertSame(0, app(Cashbook::class)->owedToSuppliers());
        $this->get('/admin/purchases?due=1')->assertOk()->assertDontSee($purchase->number());

        $payment = $purchase->payments()->where('amount', 3000)->sole();
        $this->delete("{$url}/payments/{$payment->id}")->assertSessionHasNoErrors();
        $this->assertSame(3000, app(Cashbook::class)->owedToSuppliers());
        $this->get('/admin/purchases?due=1')->assertSee($purchase->number());
        $this->get("/admin/suppliers/{$purchase->supplier_id}")->assertOk()->assertSee(taka(3000));
        $this->delete("/admin/suppliers/{$purchase->supplier_id}")->assertSessionHas('error');
    }

    public function test_wrong_purchases_are_refused(): void
    {
        $variant = ProductVariant::factory()->create(['stock' => 1]);
        Supplier::query()->create(['name' => 'Rahim']);

        $this->buy([[$variant, 1, 100]], ['paid' => 101])->assertSessionHasErrors('paid');
        $this->buy([[$variant, 1, 100], [$variant, 2, 100]])->assertSessionHasErrors('items.0.variant_id');
        $this->buy([[$variant, 0, 100]])->assertSessionHasErrors('items.0.qty');
        $this->buy([[$variant, 1, 100]], ['bought_on' => now()->addDay()->toDateString()])->assertSessionHasErrors('bought_on');
        $this->buy([[$variant, 1, 100]], ['supplier_name' => ''])->assertSessionHasErrors('supplier_id');
        $this->buy([[$variant, 1, 100]], ['supplier_name' => 'Rahim'])->assertSessionHasErrors('supplier_name');
        $this->assertSame([0, 1], [Purchase::query()->count(), $variant->refresh()->stock]);
    }

    public function test_a_cancelled_purchase_undoes_itself_once(): void
    {
        $counted = ProductVariant::factory()->create(['stock' => 3, 'cost' => 100]);
        $uncounted = ProductVariant::factory()->create(['stock' => null, 'cost' => 80]);
        $this->buy([[$counted, 10, 2000], [$uncounted, 10, 2000]], ['paid' => 500]);
        $this->placeOrder(variant: $uncounted);

        $purchase = Purchase::query()->sole();
        $this->post("/admin/purchases/{$purchase->id}/cancel");
        $this->post("/admin/purchases/{$purchase->id}/cancel");
        $this->assertSame([3, 100], [$counted->refresh()->stock, $counted->cost]);
        $this->assertSame([null, 80], [$uncounted->refresh()->stock, $uncounted->cost], 'Still for sale without counting.');
        $this->assertSame(['in' => 0, 'out' => 0, 'end' => 0], $this->cash());
        $this->assertSame(0, app(Cashbook::class)->owedToSuppliers());
        $this->get("/admin/purchases/{$purchase->id}")->assertOk()->assertSee('Cancelled on');
    }

    public function test_all_money_is_on_one_page_on_its_own_day(): void
    {
        $today = now()->toDateString();
        $yesterday = now()->subDay()->toDateString();
        $order = $this->placeOrder();
        $pay = fn (array $form) => $this->put("/admin/orders/{$order->number}/payment", $form + ['payment_method' => 'cod', 'payment_status' => 'unpaid', 'paid_amount' => 0, 'refund_amount' => 0])->assertSessionHasNoErrors();

        $pay(['paid_amount' => 100, 'money_on' => $yesterday]);
        $pay(['payment_status' => 'paid', 'paid_amount' => $order->total]);
        $pay(['payment_status' => 'paid', 'paid_amount' => $order->total]);
        $pay(['payment_status' => 'paid', 'paid_amount' => $order->total, 'refund_amount' => 30]);
        $this->put("/admin/orders/{$order->number}/shipping", ['courier_cost' => 70])->assertSessionHasNoErrors();
        $this->put("/admin/orders/{$order->number}/shipping", ['courier_cost' => 60])->assertSessionHasNoErrors();
        Expense::query()->create(['spent_on' => $today, 'category' => 'Rent', 'amount' => 500]);
        foreach ([['owner_in', 5000, $yesterday], ['other_income', 40, $today], ['owner_out', 1000, $today]] as [$kind, $amount, $day]) {
            $this->post('/admin/money', ['kind' => $kind, 'amount' => $amount, 'happened_on' => $day, 'note' => "Note {$kind}"])->assertSessionHasNoErrors();
        }
        $this->post('/admin/money', ['kind' => 'order', 'amount' => 1, 'happened_on' => $today])->assertSessionHasErrors('kind');

        $end = 5100 + $order->total - 100 + 40 - 30 - 60 - 500 - 1000;
        $this->get("/admin/money?from={$today}&to={$today}")->assertOk()->assertSee('Note owner_out')->assertDontSee('Note owner_in')
            ->assertViewHas('summary', fn (array $s) => [$s['start'], $s['in'], $s['out'], $s['end']] === [5100, $order->total - 60, 1590, $end])
            ->assertViewHas('days', fn ($days) => (int) $days->sole()->money_out === 1590);

        $csv = $this->get("/admin/money/export?from={$yesterday}&to={$today}")->assertOk()->streamedContent();
        $this->assertStringContainsString("{$today},Expenses,Rent,-500", $csv);
    }

    public function test_paid_without_an_amount_means_all_of_it(): void
    {
        $order = $this->placeOrder();
        $form = ['payment_method' => 'cod', 'payment_status' => 'paid', 'paid_amount' => 0, 'refund_amount' => 0];
        $this->put("/admin/orders/{$order->number}/payment", $form)->assertSessionHasNoErrors();
        $this->assertSame($order->total, (int) $order->refresh()->paid_amount);
        $this->assertSame($order->total, $this->cash()['in']);
    }

    public function test_test_payments_are_not_money(): void
    {
        $order = $this->placeOrder();
        $this->put("/admin/orders/{$order->number}/payment", ['payment_method' => 'cod', 'payment_status' => 'paid', 'paid_amount' => 0, 'refund_amount' => 0]);
        (new Payment)->forceFill(['order_id' => $order->id, 'gateway' => 'sslcommerz', 'invoice' => 'T1', 'amount' => $order->total, 'is_test' => true, 'paid_at' => now()])->save();
        $this->assertSame(0, $this->cash()['in']);
    }

    public function test_lost_goods_lower_the_profit_and_buying_does_not(): void
    {
        $variant = ProductVariant::factory()->create(['stock' => 10, 'cost' => 100, 'price' => 300]);
        $profit = fn () => app(Reports::class)->profit(now()->startOfDay(), now()->endOfDay());
        $this->buy([[$variant, 10, 1000]]);
        $this->assertSame(0, $profit()['profit']);

        $url = "/admin/inventory/{$variant->id}";
        $this->post("{$url}/write-off", ['qty' => 21, 'why' => 'damaged'])->assertSessionHasErrors('qty');
        $this->post("{$url}/write-off", ['qty' => 2, 'why' => 'damaged', 'note' => 'Broken jars'])->assertSessionHasNoErrors();
        $this->get($url)->assertOk()->assertSee('Broken jars')->assertSee(taka(1800));
        $this->assertSame([18, 200, -200], [$variant->refresh()->stock, $profit()['lost'], $profit()['profit']]);

        // A parcel that comes back broken costs the goods and the courier.
        $order = $this->placeOrder(variant: $variant);
        $this->put("/admin/orders/{$order->number}/shipping", ['courier_cost' => 70]);
        foreach (['confirmed', 'packed', 'shipped', 'on_the_way', 'delivered', 'returned'] as $status) {
            $this->post("/admin/orders/{$order->number}/status", ['status' => $status])->assertSessionHasNoErrors();
        }
        $this->assertSame(OrderStatus::Returned, $order->refresh()->status);
        $this->assertSame([300, 70, -370], [$profit()['lost'], $profit()['courier'], $profit()['profit']]);

        $variant->product->delete();
        $this->assertSame(300, $profit()['lost'], 'Deleting the product does not change the books.');
        $this->get('/admin/inventory')->assertOk()->assertSee('Deleted product');
    }

    public function test_money_and_purchases_need_their_permission(): void
    {
        $variant = ProductVariant::factory()->create(['stock' => 4, 'cost' => 77]);
        $this->actingAs(User::factory()->staff('order_staff')->create());
        $this->get("/admin/inventory/{$variant->id}")->assertOk()->assertDontSee('Cost each')->assertDontSee(taka(77));
        $this->get('/admin/inventory')->assertOk()->assertDontSee('Cost each');
        $this->buy([[$variant, 1, 100]])->assertForbidden();
        $this->post("/admin/inventory/{$variant->id}/write-off", ['qty' => 1, 'why' => 'damaged'])->assertForbidden();
        $this->get('/admin/money')->assertForbidden();
    }

    public function test_old_orders_keep_their_money_after_the_update(): void
    {
        $paid = $this->placeOrder();
        $part = $this->placeOrder();
        Order::query()->whereKey($paid->id)->update(['payment_status' => 'paid', 'courier_cost' => 60]);
        Order::query()->whereKey($part->id)->update(['paid_amount' => 50]);

        $migration = require database_path('migrations/2026_12_23_001300_add_purchases_and_money.php');
        $migration->down();
        $migration->up();

        $this->assertSame(['in' => $paid->total + 50, 'out' => 60, 'end' => $paid->total - 10], $this->cash());
        $this->assertStringContainsString('purchases.manage', DB::table('roles')->where('slug', 'manager')->value('permissions'));
        $this->assertStringNotContainsString('purchases.manage', DB::table('roles')->where('slug', 'order_staff')->value('permissions'));
    }

    /** @param  list<array{0: ProductVariant, 1: int, 2: int}>  $lines  Size, how many, price for all. */
    private function buy(array $lines, array $more = [])
    {
        return $this->post('/admin/purchases', $more + [
            'supplier_name' => 'Karim', 'bought_on' => now()->toDateString(),
            'items' => array_map(fn (array $l) => ['variant_id' => $l[0]->id, 'qty' => $l[1], 'total' => $l[2]], $lines),
        ]);
    }

    /** @return array{in: int, out: int, end: int} */
    private function cash(): array
    {
        $summary = app(Cashbook::class)->summary(now()->subDays(3), now());

        return ['in' => $summary['in'], 'out' => $summary['out'], 'end' => $summary['end']];
    }
}
