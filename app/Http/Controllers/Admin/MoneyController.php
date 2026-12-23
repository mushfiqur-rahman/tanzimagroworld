<?php

namespace App\Http\Controllers\Admin;

use App\Enums\MoneyKind;
use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\MoneyEntry;
use App\Services\Cashbook;
use App\Support\Csv;
use App\Support\Period;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** All money in and out of the shop, whatever it came from. */
class MoneyController extends Controller
{
    public function index(Request $request, Cashbook $cashbook): View
    {
        $period = Period::of($request);

        return view('admin.money', [
            'period' => $period,
            'summary' => $cashbook->summary($period->from, $period->to),
            'days' => $cashbook->perDay($period->from, $period->to),
            'entries' => $cashbook->entries($period->from, $period->to),
            'owed' => $cashbook->owedToSuppliers(),
        ]);
    }

    public function export(Request $request, Cashbook $cashbook): StreamedResponse
    {
        $period = Period::of($request);
        ActivityLog::record('money.export', null, ['from' => $period->from->toDateString(), 'to' => $period->to->toDateString()]);

        $rows = (function () use ($cashbook, $period) {
            foreach ($cashbook->all($period->from, $period->to) as $line) {
                yield [$line->day, MoneyKind::from($line->kind)->label(), $line->about, (int) $line->amount];
            }
        })();

        return Csv::download("money-{$period->from->toDateString()}-to-{$period->to->toDateString()}.csv", ['Day', 'What', 'About', 'Taka'], $rows);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'kind' => ['required', Rule::in(array_column(MoneyKind::byHand(), 'value'))],
            'amount' => ['required', 'integer', 'min:1', 'max:100000000'],
            'happened_on' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'note' => ['nullable', 'string', 'max:200'],
        ]);
        (new MoneyEntry($data))->forceFill(['user_id' => $request->user()->id])->save();
        ActivityLog::record('money.create', MoneyKind::from($data['kind'])->label(), ['day' => $data['happened_on'], 'amount' => (int) $data['amount']]);

        return back()->with('success', 'Saved.');
    }

    public function destroy(MoneyEntry $entry): RedirectResponse
    {
        $entry->delete();
        ActivityLog::record('money.delete', $entry->kind->label(), ['day' => $entry->happened_on->toDateString(), 'amount' => $entry->amount]);

        return back()->with('success', 'Deleted.');
    }
}
