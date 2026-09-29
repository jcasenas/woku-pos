<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Order;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Admin-only. Four views over the same date range:
 *  - Orders: what each cashier rang up
 *  - Voids:  what was cancelled, why, and who approved it
 *  - Logins: when people logged in and out
 *  - Activity: what people did (restocks, price changes, user changes, exports...)
 *
 * super_admin never appears here — User::visibleTo() hides it from the
 * staff filter dropdown, and every table below excludes its rows too.
 */
class AuditController extends Controller
{
    public function index(Request $request): View
    {
        $tab = in_array($request->query('tab'), ['orders', 'voids', 'logins', 'activity'], true)
            ? $request->query('tab')
            : 'orders';

        $from = $request->filled('from') ? $request->date('from')->startOfDay() : today()->subDays(6)->startOfDay();
        $to = $request->filled('to') ? $request->date('to')->endOfDay() : today()->endOfDay();

        $formFrom = $from->toDateString();
        $formTo = $to->toDateString();

        $dateRangeError = null;
        if ($from->gt($to)) {
            $dateRangeError = 'The "To" date can\'t be earlier than the "From" date.';
            $to = $from->copy()->endOfDay();
        }

        $userId = $request->integer('user') ?: null;
        $type = array_key_exists((string) $request->query('type'), AuditLog::TYPES) ? $request->query('type') : null;

        $hiddenIds = User::withoutGlobalScopes()->where('role', 'super_admin')->pluck('user_id')->all();

        $data = [
            'tab' => $tab,
            'from' => $from,
            'to' => $to,
            'formFrom' => $formFrom,
            'formTo' => $formTo,
            'userId' => $userId,
            'type' => $type,
            'dateRangeError' => $dateRangeError,
        ];

        if ($tab === 'orders') {
            $orders = Order::query()
                ->whereBetween('created_at', [$from, $to])
                ->when($userId, fn ($query) => $query->where('cashier_id', $userId))
                ->when($hiddenIds, fn ($query) => $query->whereNotIn('cashier_id', $hiddenIds));

            $completed = (clone $orders)->completed()->with('cashier')->withSum('items', 'quantity')->get();
            $voided    = (clone $orders)->voided()->with('cashier')->withSum('items', 'quantity')->get();

            $data += [
                'rows' => (clone $orders)->with('cashier')->withSum('items', 'quantity')->latest('order_id')->paginate(20)->withQueryString(),
                'perCashier' => $completed->groupBy('cashier_id')->map(fn ($group) => [
                    'name' => $group->first()->cashier->name ?? '—',
                    'orders' => $group->count(),
                    'cups' => (int) $group->sum('items_sum_quantity'),
                    'sales' => (float) $group->sum('total'),
                ])->sortByDesc('sales')->values(),
                'totalOrders' => $completed->count(),
                'totalSales' => (float) $completed->sum('total'),
                'voided' => $voided->count(),
                'voidedSales' => (float) $voided->sum('total'),
            ];
        } elseif ($tab === 'voids') {
            $voids = Order::with(['cashier', 'items.menuItem', 'items.toppings'])
                ->voided()
                ->whereBetween('created_at', [$from, $to])
                ->when($userId, fn ($query) => $query->where('cashier_id', $userId))
                ->when($hiddenIds, fn ($query) => $query->whereNotIn('cashier_id', $hiddenIds))
                ->latest('order_id')
                ->paginate(20)
                ->withQueryString();

            $orderNumbers = $voids->pluck('order_number')->all();

            $voidLogs = collect();
            if (! empty($orderNumbers)) {
                $voidLogs = AuditLog::with('user')
                    ->where('action', 'order.voided')
                    ->where(function ($query) use ($orderNumbers) {
                        foreach ($orderNumbers as $number) {
                            $query->orWhere('description', 'like', "Voided order #{$number}%");
                        }
                    })
                    ->get()
                    ->keyBy(function ($log) {
                        if (preg_match('/#([\w\-]+)/', (string) $log->description, $m)) {
                            return $m[1];
                        }
                        return '';
                    });
            }

            $data += [
                'voids' => $voids,
                'voidLogs' => $voidLogs,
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

        $data['staff'] = User::visibleTo($request->user())
            ->where('role', 'cashier')
            ->orderBy('name')
            ->get(['user_id', 'name', 'role']);

        return view('audit.index', $data);
    }
}