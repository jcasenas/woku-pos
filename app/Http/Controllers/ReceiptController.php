<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\ReceiptService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReceiptController extends Controller
{
    public function index(Request $request, ReceiptService $receipts): View
    {
        $user = $request->user();

        $date = $request->filled('date') ? $request->date('date')->toDateString() : today()->toDateString();
        $search = $request->query('q');

        $orders = $receipts
            ->orders($date, $search, $user->isCashier() ? $user->id : null)
            ->paginate(15)
            ->withQueryString();

        return view('receipts.index', [
            'orders' => $orders,
            'date' => $date,
            'search' => $search,
        ]);
    }

    public function show(Request $request, Order $order, ReceiptService $receipts): View
    {
        // Cashiers can only open receipts for their own orders
        abort_if($request->user()->isCashier() && $order->cashier_id !== $request->user()->id, 403);

        return view('receipts.show', [
            'order' => $order,
            'receipt' => $receipts->build($order),
            'autoPrint' => $request->boolean('print'),
        ]);
    }
}
