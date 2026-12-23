<x-layouts.admin :title="$variant->product->name.', '.$variant->label">
    <x-slot:actions>
        <a class="btn btn-outline" href="{{ route('admin.inventory.index') }}">All stock</a>
        @can('purchases.manage')<a class="btn btn-primary" href="{{ route('admin.purchases.create', ['variant' => $variant->id]) }}"><i class="fa-solid fa-plus" aria-hidden="true"></i>Buy more</a>@endcan
    </x-slot:actions>
    <dl class="mb-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="panel"><dt class="text-sm text-muted">In stock</dt><dd class="mt-1 text-3xl font-semibold">{{ $variant->stock ?? 'Not counted' }}</dd></div>
        <div class="panel"><dt class="text-sm text-muted">Ordered in the last 30 days</dt><dd class="mt-1 text-3xl font-semibold">{{ $sold }}</dd></div>
        @can('products.manage')
            <div class="panel"><dt class="text-sm text-muted">Cost each</dt><dd class="mt-1 text-3xl font-semibold">{{ $variant->cost === null ? 'Not set' : taka($variant->cost) }}</dd><dd class="text-sm text-muted">You sell it for {{ taka($variant->price) }}</dd></div>
            <div class="panel"><dt class="text-sm text-muted">The stock had cost you</dt><dd class="mt-1 text-3xl font-semibold">{{ taka(max(0, (int) $variant->stock) * (int) $variant->cost) }}</dd></div>
        @endcan
    </dl>
    @can('products.manage')
        <div class="mb-6 grid items-start gap-6 lg:grid-cols-2">
            <form method="post" action="{{ route('admin.inventory.update', $variant) }}" class="panel grid items-end gap-4 sm:grid-cols-2">
                @csrf @method('put')
                <h2 class="font-semibold sm:col-span-2">I counted the shelf</h2>
                <x-input name="stock" type="number" min="0" label="There are" :value="$variant->stock" hint="Empty: do not count this size" />
                <x-input name="low_stock" type="number" min="0" label="Warn me at" :value="$variant->low_stock" required />
                <div><button class="btn btn-outline">Save</button></div>
            </form>
            <form method="post" action="{{ route('admin.inventory.write-off', $variant) }}" class="panel grid items-end gap-4 sm:grid-cols-2">
                @csrf
                <h2 class="font-semibold sm:col-span-2">Damaged, lost or used</h2>
                <x-input name="qty" type="number" min="1" label="How many" required />
                <x-select name="why" label="Why" :options="collect(App\Enums\StockLoss::cases())->mapWithKeys(fn ($w) => [$w->value => $w->label()])" required />
                <x-input name="note" label="Note" maxlength="200" wide="sm:col-span-2" />
                <div><button class="btn btn-outline">Take out of stock</button></div>
                <p class="text-sm text-muted">Their cost price is taken off the profit.</p>
            </form>
        </div>
    @endcan
    <h2 class="mb-3 font-semibold">History</h2>
    @include('admin.partials.stock-history')
</x-layouts.admin>
