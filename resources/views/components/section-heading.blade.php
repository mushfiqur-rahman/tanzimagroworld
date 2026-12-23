@props(['id', 'title', 'href' => null, 'more' => null])
{{-- The heading of a row of products: a line, a short green mark and a link to the whole list. --}}
<div {{ $attributes->class('relative mb-5 flex items-end justify-between gap-4 border-b border-line pb-3 after:absolute after:-bottom-0.5 after:left-0 after:h-[3px] after:w-12 after:rounded-full after:bg-green-700') }}>
    <h2 id="{{ $id }}" class="text-xl sm:text-2xl">{{ $title }}</h2>
    @if ($href)<a class="link shrink-0 text-sm sm:text-base" href="{{ $href }}">{{ $more ?? __('View all items') }}<i class="fa-solid fa-arrow-right ml-2" aria-hidden="true"></i></a>@endif
</div>
