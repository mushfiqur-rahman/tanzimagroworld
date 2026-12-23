<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ModerationStatus;
use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\ReturnRequest;
use App\Models\Review;
use App\Services\Cashbook;
use App\Services\Reports;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Reports $reports, Cashbook $cashbook): View
    {
        $month = [now()->startOfMonth(), now()];

        return view('admin.dashboard', [
            'today' => $reports->sales(now()->startOfDay(), now()),
            'month' => $reports->sales(...$month),
            'money' => $cashbook->summary(now(), now()),
            'owed' => $cashbook->owedToSuppliers(),
            'cash' => $reports->cashToCollect(),
            'days' => $reports->salesPerDay(14),
            'counts' => $reports->statusCounts(),
            'top' => $reports->topProducts(...$month),
            'low' => $reports->lowStock(),
            'waiting' => Order::query()->where('status', OrderStatus::New)->with('items')->oldest()->limit(6)->get(),
            'returns' => ReturnRequest::query()->where('status', ModerationStatus::Pending)->count(),
            'reviews' => Review::query()->where('status', ModerationStatus::Pending)->count(),
        ]);
    }
}
