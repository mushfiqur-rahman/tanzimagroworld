@php $valid = $purchases->whereNull('cancelled_at'); @endphp
<x-layouts.admin :title="$supplier->name">
    <x-slot:actions><a class="btn btn-outline" href="{{ route('admin.suppliers.index') }}">All suppliers</a><a class="btn btn-primary" href="{{ route('admin.purchases.create', ['supplier' => $supplier->id]) }}"><i class="fa-solid fa-plus" aria-hidden="true"></i>New purchase</a></x-slot:actions>
    <dl class="mb-6 grid gap-4 sm:grid-cols-3">
        @foreach (['Bought for' => $valid->sum('total'), 'Paid' => $valid->sum('total') - $valid->sum(fn ($p) => $p->due()), 'You still owe' => $valid->sum(fn ($p) => $p->due())] as $text => $amount)
            <div class="panel"><dt class="text-sm text-muted">{{ $text }}</dt><dd class="mt-1 text-3xl font-semibold">{{ taka($amount) }}</dd></div>
        @endforeach
    </dl>
    @include('admin.purchases.table')
    <form method="post" action="{{ route('admin.suppliers.update', $supplier) }}" class="panel mt-6 grid items-end gap-3 sm:grid-cols-2 xl:grid-cols-5">
        @csrf @method('put')
        <h2 class="font-semibold sm:col-span-2 xl:col-span-5">Change supplier</h2>
        @include('admin.suppliers.fields')
        <div><button class="btn btn-outline">Save</button></div>
    </form>
    @if ($purchases->isEmpty())<div class="mt-4"><x-admin.delete :action="route('admin.suppliers.destroy', $supplier)" question="Delete this supplier?" /></div>@endif
</x-layouts.admin>
