@php $tabs = ['' => 'All', 'low' => "Low ({$totals['low']})", 'out' => "Sold out ({$totals['out']})", 'uncounted' => "Not counted ({$totals['uncounted']})"]; @endphp
<x-layouts.admin title="Stock">
    @can('purchases.manage')<x-slot:actions><a class="btn btn-primary" href="{{ route('admin.purchases.create') }}"><i class="fa-solid fa-plus" aria-hidden="true"></i>New purchase</a></x-slot:actions> @endcan
    @can('products.manage')<p class="panel mb-4">Goods in stock had cost you <b>{{ taka($totals['value']) }}</b> <span class="text-sm text-muted">Sizes without a cost price are not in this amount.</span></p>@endcan
    <form class="panel mb-4 flex flex-wrap items-end gap-3">
        <x-input name="q" type="search" label="Product" :value="request('q')" wide="grow" maxlength="80" />
        @if (request('show'))<input type="hidden" name="show" value="{{ request('show') }}">@endif
        <button class="btn btn-outline">Search</button>
    </form>
    <nav class="mb-4 flex flex-wrap gap-2" aria-label="Which sizes">
        @foreach ($tabs as $key => $text)<a href="{{ route('admin.inventory.index', array_filter(['show' => $key, 'q' => request('q')])) }}" @if (request('show', '') === $key) aria-current="page" @endif class="btn btn-outline btn-small aria-[current=page]:bg-green-700 aria-[current=page]:text-white">{{ $text }}</a>@endforeach
    </nav>
    <x-admin.table :heads="['Product', 'In stock and warning level', 'Sold in 30 days', 'Lasts about', ...(auth()->user()->can('products.manage') ? ['Cost each'] : []), '']" :rows="$variants" empty="Nothing here.">
        @foreach ($variants as $v)
            @php $n = $sold[$v->id] ?? 0; @endphp
            <tr>
                <td><a class="link" href="{{ route('admin.inventory.show', $v) }}">{{ $v->product->name }}</a><br>{{ $v->label }} @if ($v->stock !== null && $v->stock <= 0)<x-badge tone="red">Sold out</x-badge>@elseif ($v->isLow())<x-badge tone="amber">Low</x-badge>@endif</td>
                <td>@can('products.manage')<form method="post" action="{{ route('admin.inventory.update', $v) }}" class="flex items-center gap-2">@csrf @method('put')<input name="stock" type="number" min="0" value="{{ $v->stock }}" class="control w-36" aria-label="Stock of {{ $v->product->name }}, {{ $v->label }}" placeholder="Not counted"><input name="low_stock" type="number" min="0" value="{{ $v->low_stock }}" class="control w-24" aria-label="Warning level" required><button class="btn btn-outline btn-small">Save</button></form>@else {{ $v->stock ?? 'Not counted' }} @endcan</td>
                <td>{{ $n }}</td>
                <td>{{ $v->stock > 0 && $n > 0 ? (int) floor($v->stock / $n * 30).' days' : '' }}</td>
                @can('products.manage')<td>{{ $v->cost === null ? 'Not set' : taka($v->cost) }}</td>@endcan
                <td>@can('purchases.manage')<a class="btn btn-outline btn-small" href="{{ route('admin.purchases.create', ['variant' => $v->id]) }}">Buy more</a>@endcan</td>
            </tr>
        @endforeach
    </x-admin.table>
    <p class="mt-3 text-sm text-muted">Leave the stock empty to sell a size without counting it.</p>
    <h2 class="mt-8 mb-3 font-semibold">Latest changes</h2>
    @include('admin.partials.stock-history')
</x-layouts.admin>
