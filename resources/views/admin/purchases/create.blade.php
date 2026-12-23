@php
    $sizes = $products->map(fn ($p) => $p->variants->mapWithKeys(fn ($v) => [$v->id => "{$p->name}, {$v->label} (".($v->stock === null ? 'not counted' : "{$v->stock} in stock").')']))->collapseWithKeys();
    $rows = array_values((array) old('items', [['variant_id' => $variant]]));
@endphp
<x-layouts.admin title="New purchase">
    <form method="post" action="{{ route('admin.purchases.store') }}" class="space-y-6" data-purchase>
        @csrf
        <section class="panel grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <h2 class="font-semibold sm:col-span-2 xl:col-span-4">Who did you buy from?</h2>
            <x-select name="supplier_id" label="Supplier" :options="$suppliers" :value="$supplier" empty="Someone new" />
            <x-input name="supplier_name" label="Name, when new" maxlength="80" />
            <x-input name="supplier_phone" label="Phone, when new" maxlength="30" />
            <x-input name="bill_no" label="Bill number" maxlength="60" />
        </section>
        <section class="panel" data-rows>
            <h2 class="font-semibold">What did you buy?</h2>
            <p class="mb-4 text-sm text-muted">Bought in bulk? Enter the jars or packs you fill from it. A size that was not counted yet is counted from now on.</p>
            @foreach ($errors->get('items*') as $messages)@foreach ((array) $messages as $message)<p class="mb-2 text-sm text-danger" role="alert">{{ $message }}</p>@endforeach @endforeach
            <div class="space-y-3" data-row-list>@foreach ($rows as $i => $row)@include('admin.purchases.item-row')@endforeach</div>
            <template>@include('admin.purchases.item-row', ['i' => '__i__', 'row' => []])</template>
            <button type="button" class="btn btn-outline btn-small mt-3" data-add-row><i class="fa-solid fa-plus" aria-hidden="true"></i>Add another</button>
        </section>
        <section class="panel grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <h2 class="font-semibold sm:col-span-2 xl:col-span-4">What did it cost?</h2>
            <x-input name="other_cost" type="number" min="0" label="Transport and other cost" :value="0" hint="Shared out over the cost price" />
            <x-input name="paid" type="number" min="0" label="Paid now" :value="0" hint="The rest is what you owe" />
            <x-input name="bought_on" type="date" label="Date" :value="now()->toDateString()" :max="now()->toDateString()" required />
            <x-input name="note" label="Note" maxlength="500" />
            <p class="text-lg sm:col-span-2 xl:col-span-4" aria-live="polite">Total: <b data-total>৳0</b>, still to pay: <b data-due>৳0</b></p>
        </section>
        <button class="btn btn-primary">Save purchase</button>
    </form>
</x-layouts.admin>
