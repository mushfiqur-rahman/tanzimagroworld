<x-layouts.store :title="__('Order received')" noindex>
    <div class="wrap max-w-2xl pt-8">
        <div class="panel text-center">
            <i class="fa-solid fa-circle-check text-5xl text-green-700" aria-hidden="true"></i>
            <h1 class="mt-4 text-2xl">{{ __('We have your order') }}</h1>
            <p class="mt-2">{{ __('We will call :phone soon to confirm it.', ['phone' => num($order->phone)]) }}</p>
            <p class="mt-4 text-sm text-muted">{{ __('Order number') }}</p>
            <p class="text-2xl font-bold tracking-wide">{{ $order->number }}</p>
            <p class="mt-1 text-sm text-muted">{{ __('Keep this number. You need it and your phone number to track the order.') }}</p>
        </div>
        <div class="panel mt-4"><x-order-items :$order /></div>
        <div class="mt-6 flex flex-wrap justify-center gap-3">
            <a class="btn btn-primary" href="{{ route('track') }}">{{ __('Track order') }}</a>
            <a class="btn btn-outline" href="{{ route('products.index') }}">{{ __('Keep shopping') }}</a>
        </div>
    </div>
</x-layouts.store>
