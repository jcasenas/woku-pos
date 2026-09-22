<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Order;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Admin-only. Three views over the same date range:
 *  - Orders: what each cashier rang up
 *  - Logins: when people logged in and out
 *  - Activity: what people did (restocks, price changes, user changes, exports...)
 */
class AuditController extends Controller
{
    public function index(Request $request): View
    {
        $tab = in_array($request->query('tab'), ['orders', 'logins', 'activity'], true) ? $request->query('tab') : 'orders';

        $from = $request->filled('from') ? $request->date('from')->startOfDay() : today()->subDays(6)->startOfDay();
        $to = $request->filled('to') ? $request->date('to')->endOfDay() : today()->endOfDay();
        $userId = $request->integer('user') ?: null;
        $type = array_key_exists((string) $request->query('type'), AuditLog::TYPES) ? $request->query('type') : null;

        // The super admin is a hidden developer account, so its rows aren't shown to admins
        $hiddenIds = $request->user()->isSuperAdmin() ? [] : User::where('role', 'super_admin')->pluck('user_id')->all();

        $data = ['tab' => $tab, 'from' => $from, 'to' => $to, 'userId' => $userId, 'type' => $type];

        if ($tab === 'orders') {
            $orders = Order::query()
                ->whereBetween('created_at', [$from, $to])
                ->when($userId, fn ($query) => $query->where('cashier_id', $userId))
                ->when($hiddenIds, fn ($query) => $query->whereNotIn('cashier_id', $hiddenIds));

            $completed = (clone $orders)
                ->where('status', 'completed')
                ->with('cashier')
                ->withSum('orderItems', 'quantity')
                ->get();

            $data += [
                'rows' => (clone $orders)->with('cashier')->withSum('orderItems', 'quantity')->latest('order_id')->paginate(20)->withQueryString(),
                'perCashier' => $completed->groupBy('cashier_id')->map(fn ($group) => [
                    'name' => $group->first()->cashier->name ?? '—',
                    'orders' => $group->count(),
                    'cups' => (int) $group->sum('order_items_sum_quantity'),
                    'sales' => (float) $group->sum('total'),
                ])->sortByDesc('sales')->values(),
                'totalOrders' => $completed->count(),
                'totalSales' => (float) $completed->sum('total'),
                'voided' => (clone $orders)->where('status', '!=', 'completed')->count(),
            ];
        } else {
            $data['rows'] = AuditLog::with('user')
                ->when($tab === 'logins',
                    fn ($query) => $query->whereIn('action', ['auth.login', 'auth.logout']),
                    fn ($query) => $query->whereNotIn('action', ['auth.login', 'auth.logout']))
                ->when($tab === 'activity' && $type, fn ($query) => $query->where('action', 'like', $type.'.%'))
                ->whereBetween('created_at', [$from, $to])
                ->when($userId, fn ($query) => $query->where('user_id', $userId))
                ->when($hiddenIds, fn ($query) => $query->whereNotIn('user_id', $hiddenIds))
                ->latest('id')
                ->paginate(25)
                ->withQueryString();
        }

        $data['staff'] = User::when($hiddenIds, fn ($query) => $query->whereNotIn('user_id', $hiddenIds))->orderBy('name')->get(['user_id', 'name', 'role']);

        return view('audit.index', $data);
    }
}
