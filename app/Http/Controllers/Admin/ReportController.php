<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Reports;
use App\Support\Period;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReportController extends Controller
{
    public function __invoke(Request $request, Reports $reports): View
    {
        $period = Period::of($request);

        return view('admin.reports', [
            'period' => $period,
            'profit' => $reports->profit($period->from, $period->to),
            'sales' => $reports->sales($period->from, $period->to),
            'top' => $reports->topProducts($period->from, $period->to, 15),
        ]);
    }
}
