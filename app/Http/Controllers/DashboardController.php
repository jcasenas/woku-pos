<?php

namespace App\Http\Controllers;

use App\Models\Ingredient;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Admin/super admin landing page. Every figure here is a live query,
     * not stored data — will read as zero/empty until the POS and
     * Inventory modules are built and real transactions start flowing in.
     */
    public function index(): View
    {
        $today = today();

        $todaysSalesTotal = Order::whereDate('created_at', $today)
            ->where('status', 'completed')
            ->sum('total');

        $todaysOrderCount = Order::whereDate('created_at', $today)
            ->where('status', 'completed')
            ->count();

        $lowStockCount = Ingredient::where('is_active', true)
            ->whereColumn('quantity_on_hand', '<=', 'min_stock_threshold')
            ->count();

        $topSeller = OrderItem::query()
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->join('menu_items', 'menu_items.id', '=', 'order_items.menu_item_id')
            ->whereDate('orders.created_at', $today)
            ->where('orders.status', 'completed')
            ->select('menu_items.name', DB::raw('SUM(order_items.quantity) as qty_sold'))
            ->groupBy('menu_items.name')
            ->orderByDesc('qty_sold')
            ->first();

        $lowStockItems = Ingredient::where('is_active', true)
            ->whereColumn('quantity_on_hand', '<=', 'min_stock_threshold')
            ->orderBy('quantity_on_hand')
            ->limit(5)
            ->get();

        return view('dashboard', [
            'todaysSalesTotal' => $todaysSalesTotal,
            'todaysOrderCount' => $todaysOrderCount,
            'lowStockCount' => $lowStockCount,
            'topSeller' => $topSeller,
            'lowStockItems' => $lowStockItems,
            'activeMenuItemCount' => MenuItem::where('is_active', true)->count(),
        ]);
    }
}
