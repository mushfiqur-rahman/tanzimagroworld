{{-- $period: App\Support\Period, $route: the page it is for --}}
<form class="panel mb-6 grid items-end gap-3 sm:grid-cols-3">
    <x-input name="from" type="date" label="From" :value="$period->from->toDateString()" />
    <x-input name="to" type="date" label="To" :value="$period->to->toDateString()" />
    <button class="btn btn-outline">Show</button>
    <p class="flex flex-wrap gap-x-4 gap-y-2 text-sm sm:col-span-3">@foreach (App\Support\Period::shortcuts() as $text => $days)<a class="link" href="{{ route($route, $days) }}">{{ $text }}</a>@endforeach</p>
</form>
