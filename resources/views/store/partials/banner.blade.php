{{-- A picture when one is uploaded, otherwise the title on a flat colour with a drawing. --}}
@php
    $ground = match ($banner->art) { 'bottle' => 'bg-green-950 text-white', 'mango' => 'bg-green-100 text-ink', default => 'bg-honey-200 text-ink' };
@endphp
<a href="{{ $banner->url ? url($banner->url) : route('products.index') }}" class="group relative block h-full w-full overflow-hidden rounded-xl {{ $ground }}">
    @if ($banner->imageUrl())
        <img src="{{ $banner->imageUrl() }}" alt="{{ $banner->title }}" class="h-full w-full object-cover" @if ($eager ?? false) fetchpriority="high" @else loading="lazy" @endif>
    @else
        <div @class(['flex h-full items-center gap-2 p-6 sm:p-10', 'flex-col justify-center text-center lg:gap-4 lg:p-6' => $side])>
            <div @class(['relative z-10', 'max-w-[62%]' => ! $side])>
                <{{ $tag }} @class(['font-bold leading-tight', 'text-2xl sm:text-4xl xl:text-5xl xl:leading-tight' => ! $side, 'text-2xl' => $side])>{{ $banner->title }}</{{ $tag }}>
                @if ($banner->subtitle)<p class="mt-3 sm:text-lg">{{ $banner->subtitle }}</p>@endif
                @if ($banner->button_text)<span class="btn btn-primary mt-5">{{ $banner->button_text }}</span>@endif
            </div>
            <x-art :name="$banner->art ?? 'jar'" @class(['absolute -right-4 bottom-0 h-[70%] sm:right-4 sm:h-[95%] lg:h-[70%] xl:h-[95%]' => ! $side, 'h-40' => $side]) />
        </div>
    @endif
</a>
