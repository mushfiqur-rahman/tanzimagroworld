<x-layouts.admin title="Profit report">
    @include('admin.partials.period', ['route' => 'admin.reports'])
    <div class="grid items-start gap-6 lg:grid-cols-2">
        <section class="panel">
            <h2 class="font-semibold">Delivered orders</h2><p class="mb-4 text-sm text-muted">Counted on the day they were delivered: {{ $profit['orders'] }} orders</p>
            <dl class="divide-y divide-line">
                @foreach ([['Income, with delivery charges', $profit['income']], ['Other income', $profit['other']], ['What the sold goods had cost you', -$profit['goods']], ['Courier cost, with returned parcels', -$profit['courier']], ['Damaged, lost or used goods', -$profit['lost']], ['Expenses', -$profit['expenses']]] as [$text, $amount])<div class="flex justify-between py-2"><dt>{{ $text }}</dt><dd>{{ taka($amount) }}</dd></div>@endforeach
                <div class="flex justify-between py-3 text-xl font-semibold"><dt>Profit</dt><dd @class(['text-danger' => $profit['profit'] < 0, 'text-green-800' => $profit['profit'] >= 0])>{{ taka($profit['profit']) }}</dd></div>
            </dl>
            @if ($profit['missing_costs'])<p class="mt-3 rounded-lg bg-honey-100 p-3 text-sm text-honey-800">{{ $profit['missing_costs'] }} sold lines have no cost price, so the real profit is lower. Enter what you buy under Purchases, or add "Your cost" to each size on the product page.</p>@endif
            <p class="mt-3 text-sm text-muted">Goods you bought count here when they are sold, not when you buy them. See <a class="link" href="{{ route('admin.money.index') }}">Money in and out</a> for what was paid and received.</p>
        </section>
        <section class="panel">
            <h2 class="font-semibold">Ordered in this period</h2><p class="mb-4 text-sm text-muted">{{ $sales['orders'] }} orders worth {{ taka($sales['sales']) }}, without cancelled and returned ones</p>
            <table class="data"><thead><tr><th scope="col">Product</th><th scope="col">Sold</th><th scope="col">Sales</th></tr></thead><tbody>@foreach ($top as $p)<tr><td>{{ $p->name }}</td><td>{{ $p->qty }}</td><td>{{ taka($p->sales) }}</td></tr>@endforeach</tbody></table>
        </section>
    </div>
</x-layouts.admin>
