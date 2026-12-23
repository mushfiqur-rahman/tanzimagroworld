<?php

namespace App\Services;

use App\Enums\MoneyKind;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Expense;
use App\Models\MoneyEntry;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\ProductVariant;
use App\Models\StockMovement;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/** Numbers for the dashboard and the profit report. Cancelled and returned orders are not sales. */
class Reports
{
    /** @return array{orders: int, sales: int} */
    public function sales(CarbonInterface $from, CarbonInterface $to): array
    {
        $row = Order::query()->sales()->whereBetween('created_at', [$from, $to])
            ->selectRaw('count(*) as orders, coalesce(sum(total), 0) as sales')->toBase()->first();

        return ['orders' => (int) $row->orders, 'sales' => (int) $row->sales];
    }

    /** @return Collection<string, int> Date (Y-m-d) => taka, with a zero for quiet days. */
    public function salesPerDay(int $days): Collection
    {
        $from = now()->subDays($days - 1)->startOfDay();
        $totals = Order::query()->sales()->where('created_at', '>=', $from)
            ->selectRaw('date(created_at) as day, sum(total) as sales')->groupByRaw('date(created_at)')->toBase()->pluck('sales', 'day');

        return collect(range(0, $days - 1))->mapWithKeys(function (int $i) use ($from, $totals) {
            $day = $from->copy()->addDays($i)->toDateString();

            return [$day => (int) ($totals[$day] ?? 0)];
        });
    }

    /** @return Collection<string, int> status => how many orders */
    public function statusCounts(): Collection
    {
        return Order::query()->selectRaw('status, count(*) as n')->groupBy('status')->toBase()->pluck('n', 'status')->map(fn ($n) => (int) $n);
    }

    /** Cash that couriers still have to hand over for delivered orders. */
    public function cashToCollect(): int
    {
        return (int) Order::query()->where('status', OrderStatus::Delivered)->where('payment_status', PaymentStatus::Unpaid)
            ->sum(Order::query()->raw('total - paid_amount'));
    }

    /** @return Collection<int, object{name: string, qty: int, sales: int}> */
    public function topProducts(CarbonInterface $from, CarbonInterface $to, int $limit = 5): Collection
    {
        return OrderItem::query()
            ->whereHas('order', fn ($q) => $q->sales()->whereBetween('created_at', [$from, $to]))
            ->selectRaw('product_name as name, sum(qty) as qty, sum(qty * unit_price) as sales')
            ->groupBy('product_name')->orderByDesc('sales')->limit($limit)->toBase()->get();
    }

    /** @return Collection<int, ProductVariant> */
    public function lowStock(int $limit = 8): Collection
    {
        return ProductVariant::query()->with('product')->where('is_active', true)
            ->whereNotNull('stock')->whereColumn('stock', '<=', 'low_stock')->orderBy('stock')->limit($limit)->get();
    }

    /** @return array{value: int, low: int, out: int, uncounted: int} What the counted stock had cost, and how many sizes need attention. */
    public function stockTotals(): array
    {
        $row = ProductVariant::query()->toBase()->selectRaw(
            'coalesce(sum(case when stock > 0 then stock * coalesce(cost, 0) else 0 end), 0) as value,
            coalesce(sum(case when stock <= low_stock then 1 else 0 end), 0) as low,
            coalesce(sum(case when stock <= 0 then 1 else 0 end), 0) as sold_out,
            coalesce(sum(case when stock is null then 1 else 0 end), 0) as uncounted'
        )->first();

        return ['value' => (int) $row->value, 'low' => (int) $row->low, 'out' => (int) $row->sold_out, 'uncounted' => (int) $row->uncounted];
    }

    /**
     * @param  list<int>  $variants
     * @return Collection<int, int> Size id => how many were ordered in the last 30 days.
     */
    public function soldLately(array $variants): Collection
    {
        return OrderItem::query()->whereIn('variant_id', $variants)
            ->whereHas('order', fn ($q) => $q->sales()->where('created_at', '>=', now()->subDays(30)))
            ->selectRaw('variant_id, sum(qty) as qty')->groupBy('variant_id')->toBase()->pluck('qty', 'variant_id')->map(fn ($n) => (int) $n);
    }

    public function expenses(CarbonInterface $from, CarbonInterface $to): int
    {
        return (int) Expense::query()->between($from, $to)->sum('amount');
    }

    /** @return Collection<string, object{total: int, entries: int}> Date (Y-m-d) => total, newest first, only days with expenses. */
    public function expensesPerDay(CarbonInterface $from, CarbonInterface $to): Collection
    {
        return Expense::query()->between($from, $to)
            ->selectRaw('date(spent_on) as day, sum(amount) as total, count(*) as entries')
            ->groupByRaw('date(spent_on)')->orderByDesc('day')->toBase()->get()->keyBy('day');
    }

    /**
     * Profit over orders delivered in the period. Buying goods is not a cost here: they
     * count when they are sold or lost. What was paid and received is in Cashbook.
     *
     * @return array<string, int>
     */
    public function profit(CarbonInterface $from, CarbonInterface $to): array
    {
        $delivered = fn () => Order::query()->where('status', OrderStatus::Delivered)->whereBetween('delivered_at', [$from, $to]);
        $orders = $delivered()->selectRaw('count(*) as orders, coalesce(sum(total), 0) as income, coalesce(sum(courier_cost), 0) as courier')->toBase()->first();
        $items = OrderItem::query()->whereHas('order', fn ($q) => $q->where('status', OrderStatus::Delivered)->whereBetween('delivered_at', [$from, $to]));
        $goods = (int) (clone $items)->toBase()->sum(OrderItem::query()->raw('qty * coalesce(unit_cost, 0)'));
        $expenses = $this->expenses($from, $to);
        $other = (int) MoneyEntry::query()->where('kind', MoneyKind::OtherIncome)->whereDate('happened_on', '>=', $from->toDateString())->whereDate('happened_on', '<=', $to->toDateString())->sum('amount');
        $lost = (int) StockMovement::query()->whereBetween('created_at', [$from, $to])->sum('loss');
        // The courier is paid for parcels that came back, too.
        $returned = (int) Order::query()->where('status', OrderStatus::Returned)
            ->whereHas('events', fn ($q) => $q->where('status', OrderStatus::Returned)->whereBetween('created_at', [$from, $to]))->sum('courier_cost');
        $courier = (int) $orders->courier + $returned;

        return [
            'orders' => (int) $orders->orders,
            'income' => (int) $orders->income,
            'goods' => $goods,
            'other' => $other,
            'courier' => $courier,
            'lost' => $lost,
            'expenses' => $expenses,
            'profit' => (int) $orders->income + $other - $goods - $courier - $lost - $expenses,
            // Profit looks too high while some sizes have no cost price.
            'missing_costs' => (clone $items)->whereNull('unit_cost')->count(),
        ];
    }

    /** @return array{delivered: int, failed: int, open: int} How earlier orders to a phone number went. */
    public function phoneHistory(string $phone, ?Order $except = null): array
    {
        $counts = Order::query()->where('phone', $phone)->when($except, fn ($q) => $q->whereKeyNot($except->id))
            ->selectRaw('status, count(*) as n')->groupBy('status')->toBase()->pluck('n', 'status');
        $delivered = (int) ($counts[OrderStatus::Delivered->value] ?? 0);
        $failed = (int) collect(OrderStatus::lost())->sum(fn ($s) => $counts[$s] ?? 0);

        return ['delivered' => $delivered, 'failed' => $failed, 'open' => (int) $counts->sum() - $delivered - $failed];
    }
}
