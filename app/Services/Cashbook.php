<?php

namespace App\Services;

use App\Enums\MoneyKind;
use Carbon\CarbonInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * All money that came in and went out, on the day it moved. Money out is negative. This is
 * about cash: whether the shop earns anything is in Reports::profit().
 */
class Cashbook
{
    /** @return array{kinds: Collection<string, int>, in: int, out: int, start: int, end: int} */
    public function summary(CarbonInterface $from, CarbonInterface $to): array
    {
        $kinds = $this->between($from, $to)->selectRaw('kind, sum(amount) as total')->groupBy('kind')->pluck('total', 'kind')->map(fn ($n) => (int) $n);
        [$in, $out] = $kinds->partition(fn (int $total, string $kind) => MoneyKind::from($kind)->isIn());
        $start = (int) $this->lines()->where('day', '<', $from->toDateString())->sum('amount');

        return ['kinds' => $kinds, 'in' => $in->sum(), 'out' => -$out->sum(), 'start' => $start, 'end' => $start + $kinds->sum()];
    }

    /** @return Collection<int, object{day: string, money_in: int, money_out: int}> Newest first, only days with money. */
    public function perDay(CarbonInterface $from, CarbonInterface $to): Collection
    {
        $in = collect(MoneyKind::cases())->filter->isIn()->map->value->values()->all();
        $marks = implode(',', array_fill(0, count($in), '?'));

        return $this->between($from, $to)
            ->selectRaw("day, sum(case when kind in ({$marks}) then amount else 0 end) as money_in, -sum(case when kind in ({$marks}) then 0 else amount end) as money_out", [...$in, ...$in])
            ->groupBy('day')->orderByDesc('day')->get();
    }

    /** @return LengthAwarePaginator<int, object{day: string, kind: string, amount: int, about: string|null, link: string|int|null, id: int}> */
    public function entries(CarbonInterface $from, CarbonInterface $to): LengthAwarePaginator
    {
        return $this->newestFirst($from, $to)->paginate(40)->withQueryString();
    }

    /** @return iterable<object> */
    public function all(CarbonInterface $from, CarbonInterface $to): iterable
    {
        return $this->newestFirst($from, $to)->cursor();
    }

    /** Taka the shop still has to pay its suppliers. */
    public function owedToSuppliers(): int
    {
        $bought = DB::table('purchases')->whereNull('cancelled_at')->sum('total');
        $paid = DB::table('supplier_payments')->join('purchases', 'purchases.id', '=', 'purchase_id')->whereNull('cancelled_at')->sum('amount');

        return (int) $bought - (int) $paid;
    }

    private function newestFirst(CarbonInterface $from, CarbonInterface $to): Builder
    {
        return $this->between($from, $to)->orderByDesc('day')->orderBy('kind')->orderByDesc('id');
    }

    private function between(CarbonInterface $from, CarbonInterface $to): Builder
    {
        return $this->lines()->whereBetween('day', [$from->toDateString(), $to->toDateString()]);
    }

    private function lines(): Builder
    {
        $out = [MoneyKind::Refund->value, MoneyKind::Courier->value];
        // Trying out an online payment moves no real money.
        $orders = DB::table('order_money')->join('orders', 'orders.id', '=', 'order_id')
            ->whereNotExists(fn (Builder $q) => $q->selectRaw('1')->from('payments')->whereColumn('payments.order_id', 'orders.id')->where('is_test', true)->whereNotNull('paid_at'))
            ->selectRaw('date(happened_on) as day, kind, case when kind in (?, ?) then -cast(amount as signed) else cast(amount as signed) end as amount, orders.number as about, orders.number as link, order_money.id as id', $out);
        $suppliers = DB::table('supplier_payments')->join('purchases', 'purchases.id', '=', 'purchase_id')->join('suppliers', 'suppliers.id', '=', 'supplier_id')
            ->whereNull('cancelled_at')
            ->selectRaw('date(paid_on) as day, ? as kind, -cast(amount as signed) as amount, suppliers.name as about, purchase_id as link, supplier_payments.id as id', [MoneyKind::Purchase->value]);
        $expenses = DB::table('expenses')
            ->selectRaw('date(spent_on) as day, ? as kind, -cast(amount as signed) as amount, category as about, date(spent_on) as link, id', [MoneyKind::Expense->value]);
        $others = DB::table('money_entries')
            ->selectRaw('date(happened_on) as day, kind, case when kind = ? then -cast(amount as signed) else cast(amount as signed) end as amount, note as about, id as link, id', [MoneyKind::OwnerOut->value]);

        return DB::query()->fromSub($orders->unionAll($suppliers)->unionAll($expenses)->unionAll($others), 'money');
    }
}
