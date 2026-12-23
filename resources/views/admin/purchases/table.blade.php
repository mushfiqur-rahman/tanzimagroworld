{{-- $purchases: with supplier, items and payments loaded --}}
<x-admin.table :heads="['Purchase', 'Supplier', 'Goods', 'Cost', 'Still to pay']" :rows="$purchases" empty="No purchases yet.">
    @foreach ($purchases as $p)
        <tr>
            <td class="whitespace-nowrap"><a class="link" href="{{ route('admin.purchases.show', $p) }}">{{ $p->number() }}</a><br><span class="text-muted">{{ $p->bought_on->format('j M Y') }}</span></td>
            <td>{{ $p->supplier->name }}</td>
            <td>{{ $p->items->map(fn ($i) => "{$i->product_name}, {$i->variant_label} × {$i->qty}")->implode('; ') }}</td>
            <td>{{ taka($p->total) }}</td>
            <td>@if ($p->cancelled_at)<x-badge tone="red">Cancelled</x-badge>@elseif ($p->due() > 0)<b class="text-danger">{{ taka($p->due()) }}</b>@else<x-badge tone="green">Paid</x-badge>@endif</td>
        </tr>
    @endforeach
</x-admin.table>
