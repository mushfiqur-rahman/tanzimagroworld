<x-layouts.store :description="__('Raw Sundarban honey, chemical-free Himsagar mango from Satkhira, wood-pressed mustard oil and fresh chui jhal. Cash on delivery all over Bangladesh.')">
    <x-slot:head>
        <x-json-ld :data="$data->shop()" />
        <x-json-ld :data="$data->questions($answers)" />
    </x-slot:head>
    <section class="wrap grid grid-cols-1 gap-4 pt-4 lg:gap-6 lg:pt-6 lg:grid-cols-[minmax(0,2fr)_minmax(0,1fr)]">
        @if ($heroBanners->isNotEmpty())
            <div class="relative" data-slider>
                <div class="slider h-72 rounded-xl sm:h-80 lg:h-full lg:min-h-80 xl:min-h-96 2xl:min-h-[28rem]">
                    @foreach ($heroBanners as $banner)
                        <div class="h-full w-full">@include('store.partials.banner', ['side' => false, 'tag' => 'h2', 'eager' => $loop->first])</div>
                    @endforeach
                </div>
                @if ($heroBanners->count() > 1)
                    <div class="absolute right-4 bottom-4 flex gap-2">
                        <button type="button" data-move="-1" class="grid size-10 place-items-center rounded-full bg-white shadow" aria-label="{{ __('Previous') }}"><i class="fa-solid fa-chevron-left" aria-hidden="true"></i></button>
                        <button type="button" data-move="1" class="grid size-10 place-items-center rounded-full bg-white shadow" aria-label="{{ __('Next') }}"><i class="fa-solid fa-chevron-right" aria-hidden="true"></i></button>
                    </div>
                @endif
            </div>
        @endif
        @if ($sideBanner)<div class="h-72 lg:h-auto">@include('store.partials.banner', ['banner' => $sideBanner, 'side' => true, 'tag' => 'h2'])</div>@endif
    </section>

    <section class="wrap mt-6">
        <ul class="grid grid-cols-2 gap-x-4 gap-y-3 rounded-xl border border-line bg-white p-4 text-sm lg:grid-cols-4">
            @foreach ([
                ['fa-hand-holding-dollar', __('Cash on delivery'), __('Pay when you have the product')],
                ['fa-truck-fast', __('Delivery all over Bangladesh'), __('Dhaka :dhaka, elsewhere :outside', ['dhaka' => $settings->get('delivery.dhaka_days'), 'outside' => $settings->get('delivery.outside_days')])],
                ['fa-seedling', __('Known sources'), __('Every page says where it comes from')],
                ['fa-rotate-left', __('Easy return'), __('We replace damaged products')],
            ] as [$icon, $head, $text])
                <li class="flex items-center gap-3"><i class="fa-solid {{ $icon }} w-8 shrink-0 text-center text-2xl text-green-700" aria-hidden="true"></i><span><b class="block font-semibold">{{ $head }}</b><span class="text-muted">{{ $text }}</span></span></li>
            @endforeach
        </ul>
    </section>

    <section class="wrap mt-12 max-w-3xl text-center">
        <h1 class="text-2xl sm:text-3xl">{{ __('Pure honey, mango and mustard oil from Satkhira') }}</h1>
        <p class="mt-3 leading-relaxed text-muted">{{ config('app.name') }}: {{ __('Raw Sundarban honey, chemical-free Himsagar mango from Satkhira, wood-pressed mustard oil and fresh chui jhal. Cash on delivery all over Bangladesh.') }}</p>
    </section>

    <section class="wrap mt-12" aria-labelledby="cats">
        <h2 id="cats" class="mb-6 text-center text-2xl">{{ __('Shop by category') }}</h2>
        <ul class="grid grid-cols-2 gap-4 md:grid-cols-4">
            @foreach ($categories as $c)
                <li><a href="{{ route('category', $c) }}" class="block rounded-2xl bg-white p-4 text-center hover:bg-green-50">
                    <x-art :name="$c->art ?? 'jar'" class="mx-auto h-28 sm:h-36" />
                    <span class="mt-2 block font-semibold">{{ $c->localName() }}</span>
                    @if ($c->blurb)<span class="text-sm text-muted">{{ $c->blurb }}</span>@endif
                </a></li>
            @endforeach
        </ul>
    </section>

    <section class="wrap mt-12" aria-labelledby="top">
        <h2 id="top" class="mb-6 text-center text-2xl">{{ __('Top selling products') }}</h2>
        <div class="grid gap-3 sm:gap-4 lg:grid-cols-2 lg:gap-6">
            @foreach ($topSelling as $product)<x-product-card-wide :$product />@endforeach
        </div>
    </section>

    @foreach ($shelves as $shelf)
        <section class="wrap mt-12" aria-labelledby="shelf-{{ $shelf->id }}">
            <div class="mb-6 flex items-baseline justify-between"><h2 id="shelf-{{ $shelf->id }}" class="text-2xl">{{ $shelf->localName() }}</h2><a class="link" href="{{ route('category', $shelf) }}">{{ __('See all') }}</a></div>
            <x-product-grid :products="$shelf->products->take(4)" />
        </section>
    @endforeach

    @if ($allProducts->count() > $topSelling->count())
        <section class="wrap mt-12" aria-labelledby="all">
            <div class="mb-6 flex items-baseline justify-between"><h2 id="all" class="text-2xl">{{ __('All products') }}</h2><a class="link" href="{{ route('products.index') }}">{{ __('See all') }}</a></div>
            <x-product-grid :products="$allProducts" />
        </section>
    @endif

    <section class="wrap mt-12 grid gap-6 lg:grid-cols-2">
        <div class="rounded-2xl bg-green-950 p-6 text-white sm:p-8">
            <h2 class="text-2xl">{{ __('How to order') }}</h2>
            <ol class="mt-5 space-y-4">
                @foreach ([__('Choose a product and a size'), __('Give your name, mobile number and address. No account needed.'), __('We call you to confirm, then send it. Pay when it arrives.')] as $i => $step)
                    <li class="flex gap-4"><span class="grid size-8 shrink-0 place-items-center rounded-full bg-honey-400 font-semibold text-ink">{{ num($i + 1) }}</span><span class="pt-1">{{ $step }}</span></li>
                @endforeach
            </ol>
        </div>
        <div class="panel sm:p-8">
            <h2 class="text-2xl">{{ __('Delivery charge') }}</h2>
            <dl class="mt-5 divide-y divide-line">
                @foreach (App\Enums\DeliveryZone::cases() as $zone)
                    <div class="flex items-center justify-between py-3"><dt>{{ $zone->label() }}<span class="block text-sm text-muted">{{ $settings->get("delivery.{$zone->value}_days") }}</span></dt><dd class="text-xl font-semibold">{{ taka($settings->get("delivery.{$zone->value}_fee")) }}</dd></div>
                @endforeach
            </dl>
            @if ($settings->get('delivery.free_over'))<p class="mt-3 text-green-800">{{ __('Free delivery on orders over :amount', ['amount' => taka($settings->get('delivery.free_over'))]) }}</p>@endif
        </div>
    </section>

    <section class="wrap mt-12" aria-labelledby="questions">
        <h2 id="questions" class="mb-6 text-center text-2xl">{{ __('Questions and answers') }}</h2>
        <x-faq :items="$answers" />
        <p class="mt-4 text-center"><a class="link" href="{{ route('faq') }}">{{ __('See all questions') }}</a></p>
    </section>

    @include('store.partials.testimonials')
</x-layouts.store>
