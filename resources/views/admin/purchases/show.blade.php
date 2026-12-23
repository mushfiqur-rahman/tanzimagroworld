@php $due = $purchase->due(); $off = $purchase->cancelled_at !== null; @endphp
<x-layouts.admin :title="'Purchase '.$purchase->number()">
    <x-slot:actions><a class="btn btn-outline" href="{{ route('admin.purchases.index') }}">All purchases</a></x-slot:actions>
    @if ($off)<p class="mb-4 rounded-lg bg-honey-100 p-3 text-honey-800">Cancelled on {{ $purchase->cancelled_at->format('j M Y') }}. Its stock and payments do not count.</p>@endif
    <div class="grid items-start gap-6 *:min-w-0 xl:grid-cols-[2fr_1fr]">
        <div class="space-y-6">
            <x-admin.table :heads="['Product', 'How many', 'Price for all', 'Cost each, with transport']">
                @foreach ($purchase->items as $i)
                    @php $goods = $purchase->total - $purchase->other_cost; $share = $goods > 0 ? $purchase->other_cost * $i->total / $goods : $purchase->other_cost / $purchase->items->count(); @endphp
                    <tr><td>@if ($i->variant)<a class="link" href="{{ route('admin.inventory.show', $i->variant) }}">{{ $i->product_name }}, {{ $i->variant_label }}</a>@else{{ $i->product_name }}, {{ $i->variant_label }}@endif</td><td>{{ $i->qty }}</td><td>{{ taka($i->total) }}</td><td>{{ taka((int) round(($i->total + $share) / $i->qty)) }}</td></tr>
                @endforeach
                <tr><td colspan="2">Transport and other cost</td><td colspan="2">{{ taka($purchase->other_cost) }}</td></tr>
                <tr class="font-semibold"><td colspan="2">Total</td><td colspan="2">{{ taka($purchase->total) }}</td></tr>
            </x-admin.table>
            <section>
                <h2 class="mb-3 font-semibold">Payments to the supplier</h2>
                <x-admin.table :heads="['Day', 'Amount', 'Note', 'Who', '']" :rows="$purchase->payments" empty="Nothing paid yet.">
                    @foreach ($purchase->payments as $p)<tr><td class="whitespace-nowrap">{{ $p->paid_on->format('j M Y') }}</td><td>{{ taka($p->amount) }}</td><td>{{ $p->note }}</td><td>{{ $p->user?->name ?? 'Removed account' }}</td><td>@unless ($off)<x-admin.delete :action="route('admin.purchases.payments.destroy', [$purchase, $p])" question="Remove this payment?" text="Remove" />@endunless</td></tr>@endforeach
                </x-admin.table>
            </section>
        </div>
        <div class="space-y-6">
            <section class="panel text-sm">
                <h2 class="text-base font-semibold"><a class="link" href="{{ route('admin.suppliers.show', $purchase->supplier) }}">{{ $purchase->supplier->name }}</a></h2>
                @if ($purchase->supplier->phone)<p><a class="link" href="tel:{{ $purchase->supplier->phone }}">{{ $purchase->supplier->phone }}</a></p>@endif
                <p class="mt-3">Bought on {{ $purchase->bought_on->format('j F Y') }}</p>
                @if ($purchase->bill_no)<p>Bill number {{ $purchase->bill_no }}</p>@endif
                <p>Written down by {{ $purchase->user?->name ?? 'a removed account' }}</p>
                @if ($purchase->note)<p class="mt-3 rounded-lg bg-green-50 p-3">{{ $purchase->note }}</p>@endif
            </section>
            @unless ($off)
                <section class="panel">
                    <p class="text-sm text-muted">Still to pay</p><p class="text-3xl font-semibold">{{ taka($due) }}</p>
                    @if ($due > 0)
                        <form method="post" action="{{ route('admin.purchases.payments.store', $purchase) }}" class="mt-4 space-y-4 border-t border-line pt-4">
                            @csrf
                            <x-input name="amount" type="number" min="1" max="{{ $due }}" label="I paid (taka)" :value="$due" required />
                            <x-input name="paid_on" type="date" label="Date" :value="now()->toDateString()" :max="now()->toDateString()" required />
                            <x-input name="note" label="Note" hint="Like cash, bank or bKash" maxlength="200" />
                            <button class="btn btn-primary">Save payment</button>
                        </form>
                    @endif
                </section>
                <form method="post" action="{{ route('admin.purchases.cancel', $purchase) }}" class="panel text-sm" data-confirm="Cancel this purchase? Its goods leave the stock and its payments no longer count.">
                    @csrf
                    <p class="mb-3 text-muted">Typed something wrong, or sent it all back? Cancel it, then enter it again if needed.</p>
                    <button class="btn btn-danger btn-small">Cancel purchase</button>
                </form>
            @endunless
        </div>
    </div>
</x-layouts.admin>
