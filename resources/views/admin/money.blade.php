@php
    use App\Enums\MoneyKind;
    $user = auth()->user();
    // Where a line can be changed, for those who may open that page.
    $place = fn (object $line, MoneyKind $kind) => match (true) {
        in_array($kind, [MoneyKind::Order, MoneyKind::Refund, MoneyKind::Courier], true) => $user->can('orders.view') ? route('admin.orders.show', $line->link) : null,
        $kind === MoneyKind::Purchase => $user->can('purchases.manage') ? route('admin.purchases.show', $line->link) : null,
        $kind === MoneyKind::Expense => route('admin.expenses.index', ['day' => $line->link]),
        default => null,
    };
@endphp
<x-layouts.admin title="Money in and out">
    <x-slot:actions><a class="btn btn-outline" href="{{ route('admin.money.export', ['from' => $period->from->toDateString(), 'to' => $period->to->toDateString()]) }}"><i class="fa-solid fa-download" aria-hidden="true"></i>Download for Excel</a></x-slot:actions>
    @include('admin.partials.period', ['route' => 'admin.money.index'])
    <dl class="mb-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ([
            ['Money in', $summary['in'], 'text-green-800', null],
            ['Money out', $summary['out'], 'text-danger', null],
            ['You have at the end', $summary['end'], '', taka($summary['start']).' at the start'],
            ['You owe suppliers', $owed, '', 'as of now'],
        ] as [$text, $amount, $tone, $note])
            <div class="panel"><dt class="text-sm text-muted">{{ $text }}</dt><dd class="mt-1 text-3xl font-semibold {{ $tone }}">{{ taka($amount) }}</dd>@if ($note)<dd class="text-sm text-muted">{{ $note }}</dd>@endif</div>
        @endforeach
    </dl>
    <div class="mb-6 grid items-start gap-6 lg:grid-cols-2">
        @foreach (['Where it came from' => true, 'Where it went' => false] as $title => $in)
            <section class="panel">
                <h2 class="mb-2 font-semibold">{{ $title }}</h2>
                <dl class="divide-y divide-line">@foreach (MoneyKind::cases() as $kind)@if ($kind->isIn() === $in)<div class="flex justify-between py-2"><dt>{{ $kind->label() }}</dt><dd>{{ taka(($in ? 1 : -1) * ($summary['kinds'][$kind->value] ?? 0)) }}</dd></div>@endif @endforeach</dl>
            </section>
        @endforeach
    </div>
    <form method="post" action="{{ route('admin.money.store') }}" class="panel mb-6 grid items-end gap-3 sm:grid-cols-2 xl:grid-cols-5">
        @csrf
        <div class="sm:col-span-2 xl:col-span-5"><h2 class="font-semibold">Add other money</h2><p class="text-sm text-muted">Orders, purchases and expenses come here by themselves. Start with the money you have now, as "Owner put money in".</p></div>
        <x-select name="kind" label="What" :options="collect(MoneyKind::byHand())->mapWithKeys(fn ($k) => [$k->value => $k->label()])" required />
        <x-input name="amount" type="number" min="1" label="Taka" required />
        <x-input name="happened_on" type="date" label="Date" :value="now()->toDateString()" :max="now()->toDateString()" required />
        <x-input name="note" label="Note" maxlength="200" />
        <div><button class="btn btn-primary">Add</button></div>
    </form>
    <div class="grid items-start gap-6 *:min-w-0 xl:grid-cols-[2fr_1fr]">
        <section>
            <h2 class="mb-3 font-semibold">Every payment</h2>
            <x-admin.table :heads="['Day', 'What', 'About', 'Taka', '']" :rows="$entries" empty="No money moved on these days.">
                @foreach ($entries as $line)
                    @php $kind = MoneyKind::from($line->kind); $url = $place($line, $kind); @endphp
                    <tr>
                        <td class="whitespace-nowrap">{{ Carbon\Carbon::parse($line->day)->format('j M Y') }}</td><td>{{ $kind->label() }}</td>
                        <td>@if ($url)<a class="link" href="{{ $url }}">{{ $line->about }}</a>@else{{ $line->about }}@endif</td>
                        <td @class(['whitespace-nowrap font-medium', 'text-green-800' => $line->amount > 0, 'text-danger' => $line->amount < 0])>{{ $line->amount > 0 ? '+' : '' }}{{ taka($line->amount) }}</td>
                        <td>@if (in_array($kind, MoneyKind::byHand(), true))<x-admin.delete :action="route('admin.money.destroy', $line->id)" question="Delete this line?" />@endif</td>
                    </tr>
                @endforeach
            </x-admin.table>
        </section>
        <section>
            <h2 class="mb-3 font-semibold">Day by day</h2>
            <x-admin.table :heads="['Day', 'In', 'Out']" :rows="$days" empty="Nothing yet.">
                @foreach ($days as $d)<tr><td class="whitespace-nowrap"><a class="link" href="{{ route('admin.money.index', ['from' => $d->day, 'to' => $d->day]) }}">{{ Carbon\Carbon::parse($d->day)->format('D, j M') }}</a></td><td>{{ taka($d->money_in) }}</td><td>{{ taka($d->money_out) }}</td></tr>@endforeach
            </x-admin.table>
        </section>
    </div>
</x-layouts.admin>
