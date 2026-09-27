<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Order;
use App\Services\ReceiptService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReceiptController extends Controller
{
    /** Most receipts printed in one go */
    private const PRINT_LIMIT = 100;

    public function index(Request $request, ReceiptService $receipts): View
    {
        $user = $request->user();

        [$date, $search] = $this->filters($request);

        $orders = $receipts
            ->orders($date, $search, $user->isCashier() ? $user->user_id : null)
            ->paginate(15)
            ->withQueryString();

        return view('receipts.index', [
            'orders' => $orders,
            'date' => $date,
            'search' => $search,
        ]);
    }

    /**
     * Live-search endpoint for the Receipts list. Returns just the table
     * body and pagination as HTML so the Alpine app can swap them in
     * without a full page reload. Same filters as index(), same
     * pagination size, same query string preservation.
     */
    public function search(Request $request, ReceiptService $receipts): JsonResponse
    {
        $user = $request->user();

        [$date, $search] = $this->filters($request);

        $orders = $receipts
            ->orders($date, $search, $user->isCashier() ? $user->user_id : null)
            ->paginate(15)
            ->withQueryString();

        return response()->json([
            'rows' => view('receipts._rows', [
                'orders' => $orders,
                'search' => $search,
            ])->render(),
            'pagination' => $orders->links()->toHtml(),
            'total' => $orders->total(),
        ]);
    }

    public function show(Request $request, Order $order, ReceiptService $receipts): View
    {
        // Cashiers can only open receipts for their own orders. Admins reach
        // this from Audit, so they can open anyone's.
        abort_if($request->user()->isCashier() && $order->cashier_id !== $request->user()->user_id, 403);

        if ($request->boolean('print')) {
            AuditLog::record($request->user()->user_id, 'receipt.printed', "Printed receipt #{$order->order_number}");
        }

        return view('receipts.show', [
            'order' => $order,
            'receipt' => $receipts->build($order),
            'autoPrint' => $request->boolean('print'),
        ]);
    }

    /**
     * Every receipt in the current list (one day, or a search), one per page.
     */
    public function printAll(Request $request, ReceiptService $receipts): View
    {
        $user = $request->user();

        [$date, $search] = $this->filters($request);

        $orders = $receipts
            ->orders($date, $search, $user->isCashier() ? $user->user_id : null)
            ->with('items.menuItem', 'items.toppings')
            ->limit(self::PRINT_LIMIT)
            ->get()
            ->reverse(); // oldest first, so they come out in the order they were rung up

        AuditLog::record($user->user_id, 'receipt.printed', "Printed {$orders->count()} receipts (".($search ? "search \"{$search}\"" : $date).')');

        return view('receipts.print-all', [
            'receipts' => $orders->map(fn ($order) => $receipts->build($order))->values(),
            'width' => config('receipt.width') >= 70 ? 80 : 58,
            'limit' => self::PRINT_LIMIT,
            'date' => $date,
            'search' => $search,
        ]);
    }

    /**
     * @return array{0: string, 1: ?string} [date, search]
     */
    private function filters(Request $request): array
    {
        $date = $request->filled('date') ? $request->date('date')->toDateString() : today()->toDateString();
        $search = $request->filled('q') ? trim((string) $request->query('q')) : null;

        return [$date, $search];
    }
}