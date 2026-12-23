<x-layouts.admin title="Suppliers">
    <form method="post" action="{{ route('admin.suppliers.store') }}" class="panel mb-6 grid items-end gap-3 sm:grid-cols-2 xl:grid-cols-5">
        @csrf
        <h2 class="font-semibold sm:col-span-2 xl:col-span-5">Add supplier</h2>
        @include('admin.suppliers.fields', ['supplier' => null])
        <div><button class="btn btn-primary">Add</button></div>
    </form>
    <x-admin.table :heads="['Supplier', 'Phone', 'Purchases', 'Bought for', 'You owe']" :rows="$suppliers" empty="No suppliers yet.">
        @foreach ($suppliers as $s)
            @php $due = $s->purchases->sum(fn ($p) => $p->due()); @endphp
            <tr><td><a class="link" href="{{ route('admin.suppliers.show', $s) }}">{{ $s->name }}</a></td><td>{{ $s->phone }}</td><td>{{ $s->purchases->count() }}</td><td>{{ taka($s->purchases->sum('total')) }}</td><td @class(['font-semibold text-danger' => $due > 0])>{{ taka($due) }}</td></tr>
        @endforeach
    </x-admin.table>
</x-layouts.admin>
