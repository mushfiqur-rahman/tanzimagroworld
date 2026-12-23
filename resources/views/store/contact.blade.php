<x-layouts.store :title="__('Contact us')" :description="__('Phone number, WhatsApp, address and opening hours of Tanzim Agro World in Satkhira, Bangladesh.')">
    <x-slot:head><x-json-ld :data="$schema" /></x-slot:head>
    <div class="wrap max-w-4xl pt-4">
        <x-breadcrumbs :items="[__('Contact us') => route('contact')]" />
        <h1 class="text-3xl">{{ __('Contact us') }}</h1>
        <p class="mt-2 text-muted">{{ __('Questions about a product or an order? Call or message us. If it is about an order, have the order number ready.') }}</p>
        <ul class="mt-6 grid gap-4 sm:grid-cols-2">
            @foreach (array_filter([
                ['fa-solid fa-phone', __('Phone'), num($contact['phone']), 'tel:'.$contact['phone'], true],
                ['fa-brands fa-whatsapp', 'WhatsApp', __('Message us on WhatsApp'), $settings->whatsappUrl(), filled($contact['whatsapp'])],
                ['fa-brands fa-facebook', 'Facebook', __('Facebook page'), $contact['facebook'], filled($contact['facebook'])],
                ['fa-solid fa-location-dot', __('Address'), $contact['address'], null, true],
                ['fa-regular fa-clock', __('Opening hours'), $contact['hours'], null, filled($contact['hours'])],
            ], fn ($way) => $way[4]) as [$icon, $name, $text, $url])
                <li class="panel flex items-center gap-4">
                    <span class="grid size-12 shrink-0 place-items-center rounded-full bg-green-50 text-xl text-green-700"><i class="{{ $icon }}" aria-hidden="true"></i></span>
                    <div class="min-w-0">
                        <h2 class="text-sm font-normal text-muted">{{ $name }}</h2>
                        @if ($url)<a class="link text-lg" href="{{ $url }}" @if (! str_starts_with($url, 'tel:')) target="_blank" rel="noopener" @endif>{{ $text }}</a>@else<p class="text-lg">{{ $text }}</p>@endif
                    </div>
                </li>
            @endforeach
        </ul>
        <div class="mt-6 flex flex-wrap gap-3">
            <a class="btn btn-primary" href="{{ route('track') }}">{{ __('Track order') }}</a>
            <a class="btn btn-outline" href="{{ route('faq') }}">{{ __('Questions and answers') }}</a>
        </div>
    </div>
</x-layouts.store>
