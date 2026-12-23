@props(['product'])
@php $variant = $product->mainVariant(); @endphp
<article class="relative flex h-full flex-col overflow-hidden rounded-xl border border-line bg-white">
    <a href="{{ route('products.show', $product) }}" class="block" tabindex="-1" aria-hidden="true">
        <x-product-picture :$product class="aspect-square w-full" />
    </a>
    <div class="absolute inset-x-2 top-2 flex flex-wrap items-start gap-1">
        @if ($product->is_combo)<span class="tag bg-green-950 text-white">{{ __('Combo') }}</span>@endif
        @if ($product->badge)<span class="tag bg-green-700 text-white">{{ $product->badge }}</span>@endif
        @if ($variant->amountOff())<span class="tag ml-auto bg-honey-400 text-ink">{{ __('Save :amount', ['amount' => taka($variant->amountOff())]) }}</span>@endif
    </div>
    <div class="flex grow flex-col p-3">
        <h3 class="font-medium"><a href="{{ route('products.show', $product) }}" class="hover:text-green-800">{{ $product->localName() }}</a></h3>
        <p class="text-sm text-muted">{{ $variant->localLabel() }}</p>
        <p class="mt-1 mb-3 flex flex-wrap items-baseline gap-x-2">
            <span class="text-lg font-semibold text-green-800">{{ taka($variant->price) }}</span>
            @if ($variant->amountOff())<s class="text-sm text-muted">{{ taka($variant->compare_at) }}</s>@endif
        </p>
        <form method="post" action="{{ route('cart.store') }}" data-cart-form class="mt-auto">
            @csrf
            <input type="hidden" name="variant_id" value="{{ $variant->id }}">
            @if ($variant->inStock())
                <button class="btn btn-outline w-full px-2 text-sm whitespace-nowrap hover:bg-green-700 hover:text-white sm:text-base"><i class="fa-solid fa-cart-shopping" aria-hidden="true"></i>{{ __('Add to cart') }}</button>
            @else
                <button class="btn btn-outline w-full" disabled>{{ __('Out of stock') }}</button>
            @endif
        </form>
    </div>
</article>
