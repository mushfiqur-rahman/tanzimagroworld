<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Reports;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReportController extends Controller
{
    public function __invoke(Request $request, Reports $reports): View
    {
        $data = $request->validate([
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
        ]);
        $from = CarbonImmutable::parse($data['from'] ?? now()->startOfMonth())->startOfDay();
        $to = CarbonImmutable::parse($data['to'] ?? now())->endOfDay();

        return view('admin.reports', [
            'from' => $from,
            'to' => $to,
            'profit' => $reports->profit($from, $to),
            'sales' => $reports->sales($from, $to),
            'top' => $reports->topProducts($from, $to, 15),
        ]);
    }
}
