@props(['light' => false])
<a href="{{ route('home') }}" class="inline-flex items-center gap-2.5">
    <svg viewBox="0 0 40 40" class="size-10 shrink-0" aria-hidden="true">
        <rect width="40" height="40" rx="12" class="fill-green-700" />
        <path d="M11 29c0-10 6-16 18-18-1 12-7 18-17 18m-1 0 9-9" fill="none" stroke="#fff" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" />
        <circle cx="28" cy="28" r="3" fill="#e9b949" />
    </svg>
    <span @class(['text-lg leading-5 font-bold whitespace-nowrap', 'text-white' => $light, 'text-green-800' => ! $light])>Tanzim<br>Agro World</span>
</a>
