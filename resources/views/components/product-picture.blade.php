@props(['product', 'eager' => false])
@if ($image = $product->images->first())
    <img src="{{ $image->url() }}" alt="{{ $image->alt ?: $product->localName() }}" loading="{{ $eager ? 'eager' : 'lazy' }}" {{ $attributes->class('object-cover') }}>
@else
    <x-art :name="$product->art ?? 'jar'" {{ $attributes->class('bg-green-50 p-4') }} />
@endif
