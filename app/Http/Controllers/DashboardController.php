<?php

namespace App\Http\Controllers;

use App\Services\DashboardService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request, DashboardService $dashboard): View
    {
        $range = in_array($request->integer('range'), [7, 30], true) ? $request->integer('range') : 7;

        return view('dashboard', [
            'kpis' => $dashboard->kpis(today()),
            'chart' => $dashboard->chart($dashboard->dailySeries(today(), $range)),
            'range' => $range,
        ]);
    }
}
