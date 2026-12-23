{{-- $movements: with variant.product, user, order and purchase loaded --}}
<x-admin.table :heads="['When', 'Product', 'Change', 'Why', 'Who']" :rows="$movements" empty="No changes yet.">
    @foreach ($movements as $m)
        <tr>
            <td class="whitespace-nowrap">{{ $m->created_at->format('j M Y, g:i A') }}</td>
            <td>{{ $m->variant ? "{$m->variant->product->name}, {$m->variant->label}" : 'Deleted product' }}</td>
            <td>{{ $m->change > 0 ? '+' : '' }}{{ $m->change }}</td>
            <td>
                {{ $m->reason }}
                @if ($m->order && auth()->user()->can('orders.view'))<a class="link" href="{{ route('admin.orders.show', $m->order) }}">{{ $m->order->number }}</a>@endif
                @if ($m->purchase && auth()->user()->can('purchases.manage'))<a class="link" href="{{ route('admin.purchases.show', $m->purchase) }}">{{ $m->purchase->number() }}</a>@endif
                @if ($m->loss && auth()->user()->can('products.manage'))<span class="text-danger">{{ taka($m->loss) }} lost</span>@endif
                @if ($m->note)<br><span class="text-muted">{{ $m->note }}</span>@endif
            </td>
            <td>{{ $m->user?->name ?? 'Customer' }}</td>
        </tr>
    @endforeach
</x-admin.table>
