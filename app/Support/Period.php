<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

/** The days a report is about, from "from" and "to" in the address. This month when left out. */
final readonly class Period
{
    public function __construct(public CarbonImmutable $from, public CarbonImmutable $to) {}

    public static function of(Request $request): self
    {
        $data = $request->validate([
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
        ]);

        return new self(
            CarbonImmutable::parse($data['from'] ?? now()->startOfMonth())->startOfDay(),
            CarbonImmutable::parse($data['to'] ?? now())->endOfDay(),
        );
    }

    /** @return array<string, array{from: string, to: string}> Name => values for a link. */
    public static function shortcuts(): array
    {
        $today = CarbonImmutable::today();
        $lastMonth = $today->subMonthNoOverflow();
        $days = fn (CarbonImmutable $from, CarbonImmutable $to) => ['from' => $from->toDateString(), 'to' => $to->toDateString()];

        return [
            'Today' => $days($today, $today),
            'Yesterday' => $days($today->subDay(), $today->subDay()),
            'This month' => $days($today->startOfMonth(), $today),
            'Last month' => $days($lastMonth->startOfMonth(), $lastMonth->endOfMonth()),
            'This year' => $days($today->startOfYear(), $today),
        ];
    }
}
