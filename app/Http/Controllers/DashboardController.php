<?php

namespace App\Http\Controllers;

use App\Services\DashboardService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request, DashboardService $dashboard): View
    {
        $today = today();
        $range = in_array((int) $request->query('range'), [7, 30], true)
            ? (int) $request->query('range')
            : 7;

        return view('dashboard.index', [
            'kpis' => $dashboard->todaysSummary($today),
            'low' => $dashboard->lowStock(),
            'nearExpiry' => $dashboard->nearExpiry(),
            'recentOrders' => $dashboard->recentOrders(),
            'topSellers' => $dashboard->topSellers($today->copy()->startOfDay(), $today->copy()->endOfDay()),
            'chart' => $dashboard->chart($range, $today),
            'range' => $range,
        ]);
    }
}