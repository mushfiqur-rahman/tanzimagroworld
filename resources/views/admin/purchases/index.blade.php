<x-layouts.admin title="Purchases">
    <x-slot:actions><a class="btn btn-primary" href="{{ route('admin.purchases.create') }}"><i class="fa-solid fa-plus" aria-hidden="true"></i>New purchase</a></x-slot:actions>
    <dl class="mb-6 grid gap-4 sm:grid-cols-2">
        <div class="panel"><dt class="text-sm text-muted">Bought this month</dt><dd class="mt-1 text-3xl font-semibold">{{ taka($month) }}</dd></div>
        <div class="panel"><dt class="text-sm text-muted">You owe suppliers</dt><dd class="mt-1 text-3xl font-semibold">{{ taka($owed) }}</dd></div>
    </dl>
    <form class="panel mb-4 grid items-end gap-3 sm:grid-cols-3">
        <x-select name="supplier" label="Supplier" :options="$suppliers" :value="request('supplier')" empty="Everyone" />
        <x-select name="due" label="Paid or not" :options="['1' => 'Still to pay']" :value="request('due')" empty="All" />
        <button class="btn btn-outline">Show</button>
    </form>
    @include('admin.purchases.table')
</x-layouts.admin>
