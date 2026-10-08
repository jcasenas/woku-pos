<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Order;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Admin-only. Four views over their own filter shape:
 *  - Orders:   what was rung up on a single day, searchable by order number
 *  - Voids:    what was cancelled, why, and who approved it (date range)
 *  - Logins:   when people logged in and out (date range)
 *  - Activity: what people did (date range)
 *
 * Orders moved from a from/to range to a single date plus a live search
 * on order number, matching the Receipts page. Voids, Logins, and
 * Activity keep the from/to range since they are scrolled rather than
 * searched.
 *
 * super_admin never appears here — User::visibleTo() hides it from the
 * staff filter dropdown, and every table below excludes its rows too.
 */
class AuditController extends Controller
{
    /** Orders per page — reused by index() and searchOrders() */
    private const ORDERS_PER_PAGE = 20;

    public function index(Request $request): View
    {
        $tab = in_array($request->query('tab'), ['orders', 'voids', 'logins', 'activity'], true)
            ? $request->query('tab')
            : 'orders';

        // Orders uses a single date; the other three use a from/to range.
        if ($tab === 'orders') {
            $ordersDate = $request->filled('date')
                ? $request->date('date')->toDateString()
                : today()->toDateString();

            $from = \Carbon\Carbon::parse($ordersDate)->startOfDay();
            $to   = \Carbon\Carbon::parse($ordersDate)->endOfDay();

            $formDate = $ordersDate;
            $formFrom = $ordersDate;
            $formTo   = $ordersDate;
            $dateRangeError = null;
        } else {
            $from = $request->filled('from') ? $request->date('from')->startOfDay() : today()->subDays(6)->startOfDay();
            $to   = $request->filled('to') ? $request->date('to')->endOfDay() : today()->endOfDay();

            $formFrom = $from->toDateString();
            $formTo   = $to->toDateString();
            $formDate = $from->toDateString();

            $dateRangeError = null;
            if ($from->gt($to)) {
                $dateRangeError = 'The "To" date can\'t be earlier than the "From" date.';
                $to = $from->copy()->endOfDay();
            }
        }

        $userId = $request->integer('user') ?: null;
        $type = array_key_exists((string) $request->query('type'), AuditLog::TYPES) ? $request->query('type') : null;
        $search = trim((string) $request->query('q'));

        $hiddenIds = User::withoutGlobalScopes()->where('role', 'super_admin')->pluck('user_id')->all();

        $data = [
            'tab' => $tab,
            'from' => $from,
            'to' => $to,
            'formFrom' => $formFrom,
            'formTo' => $formTo,
            'formDate' => $formDate,
            'userId' => $userId,
            'type' => $type,
            'search' => $search,
            'dateRangeError' => $dateRangeError,
        ];

        if ($tab === 'orders') {
            // Base filter closure, applied independently to each query so no
            // query depends on another's state.
            $applyFilters = function ($query) use ($from, $to, $search, $hiddenIds) {
                $query->whereBetween('created_at', [$from, $to])
                    ->when($search !== '', fn ($q) => $q->where('order_number', 'like', '%'.$search.'%'))
                    ->when($hiddenIds, fn ($q) => $q->whereNotIn('cashier_id', $hiddenIds));
            };

            $completed = Order::query()->tap($applyFilters)->completed()->get();
            $voided    = Order::query()->tap($applyFilters)->voided()->get();

            $data += [
                'rows' => Order::query()
                    ->tap($applyFilters)
                    ->with('cashier')
                    ->withSum('items', 'quantity')
                    ->latest('order_id')
                    ->paginate(self::ORDERS_PER_PAGE)
                    ->withQueryString(),
                'totalOrders' => $completed->count(),
                'totalSales' => (float) $completed->sum('total'),
                'voided' => $voided->count(),
                'voidedSales' => (float) $voided->sum('total'),
            ];
        }   elseif ($tab === 'voids') {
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

    /**
     * Live-search endpoint for the Orders tab. Returns just the table
     * body and pagination as HTML so the Alpine app can swap them in
     * without a full page reload. Same filters, same pagination size,
     * same query string preservation as index().
     */
    public function searchOrders(Request $request): JsonResponse
    {
        $date = $request->filled('date')
            ? $request->date('date')->toDateString()
            : today()->toDateString();

        $search = trim((string) $request->query('q'));

        $from = \Carbon\Carbon::parse($date)->startOfDay();
        $to   = \Carbon\Carbon::parse($date)->endOfDay();

        $hiddenIds = User::withoutGlobalScopes()->where('role', 'super_admin')->pluck('user_id')->all();

        $orders = Order::query()
            ->whereBetween('created_at', [$from, $to])
            ->when($search !== '', fn ($q) => $q->where('order_number', 'like', '%'.$search.'%'))
            ->when($hiddenIds, fn ($query) => $query->whereNotIn('cashier_id', $hiddenIds))
            ->with('cashier')
            ->withSum('items', 'quantity')
            ->latest('order_id')
            ->paginate(self::ORDERS_PER_PAGE)
            ->withQueryString();

        return response()->json([
            'rows' => view('audit._order_rows', [
                'rows' => $orders,
                'search' => $search,
            ])->render(),
            'pagination' => $orders->links()->toHtml(),
            'total' => $orders->total(),
        ]);
    }
}