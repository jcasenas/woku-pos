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
 *
 * super_admin never appears here — User::visibleTo() hides it from the
 * staff filter dropdown, and every table below excludes its rows too (in
 * practice super_admin can't reach the routes that would create either kind
 * of row, since it never touches the admin or cashier panels, but this
 * stays defensive in case that ever changes).
 */
class AuditController extends Controller
{
    public function index(Request $request): View
    {
        $tab = in_array($request->query('tab'), ['orders', 'logins', 'activity'], true) ? $request->query('tab') : 'orders';

        $from = $request->filled('from') ? $request->date('from')->startOfDay() : today()->subDays(6)->startOfDay();
        $to = $request->filled('to') ? $request->date('to')->endOfDay() : today()->endOfDay();

        // "From" can't be later than "To". This is a GET filter form, not a
        // POST — redirecting back() on a validation failure would land on
        // whatever page was visited *before* Audit, not Audit itself — so
        // the check is handled inline and shown directly in the view instead.
        // The invalid values stay in the date inputs so the person can see
        // and fix their mistake; the query itself falls back to a safe range.
        $formFrom = $from->toDateString();
        $formTo = $to->toDateString();

        $dateRangeError = null;
        if ($from->gt($to)) {
            $dateRangeError = 'The "To" date can\'t be earlier than the "From" date.';
            $to = $from->copy()->endOfDay();
        }

        $userId = $request->integer('user') ?: null;
        $type = array_key_exists((string) $request->query('type'), AuditLog::TYPES) ? $request->query('type') : null;

        // Fetched unscoped on purpose: this is the one place that needs to
        // know which id IS the super_admin, specifically to exclude it below.
        // User::visibleTo() would return nothing here for a non-super_admin
        // viewer, since it filters by role != super_admin — the opposite of
        // what's needed to build this list.
        $hiddenIds = User::withoutGlobalScopes()->where('role', 'super_admin')->pluck('user_id')->all();

        $data = ['tab' => $tab, 'from' => $from, 'to' => $to, 'formFrom' => $formFrom, 'formTo' => $formTo, 'userId' => $userId, 'type' => $type, 'dateRangeError' => $dateRangeError];

        if ($tab === 'orders') {
            $orders = Order::query()
                ->whereBetween('created_at', [$from, $to])
                ->when($userId, fn ($query) => $query->where('cashier_id', $userId))
                ->when($hiddenIds, fn ($query) => $query->whereNotIn('cashier_id', $hiddenIds));

            $completed = (clone $orders)->completed()->with('cashier')->withSum('items', 'quantity')->get();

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
                'voided' => (clone $orders)->voided()->count(),
                'voidedSales' => (float) (clone $orders)->voided()->sum('total'),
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

        // Only cashiers actually ring up sales, so restrict the filter
        // dropdown to cashier accounts. Listing admins here was confusing —
        // selecting an admin always produced an empty table.
        $data['staff'] = User::visibleTo($request->user())
            ->where('role', 'cashier')
            ->orderBy('name')
            ->get(['user_id', 'name', 'role']);

        return view('audit.index', $data);
    }
}