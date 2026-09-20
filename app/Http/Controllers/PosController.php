<?php

namespace App\Http\Controllers;

use App\Exceptions\InsufficientStockException;
use App\Http\Requests\StoreOrderRequest;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\Topping;
use App\Services\OrderService;
use App\Services\ReceiptService;
use App\Services\StockAvailability;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class PosController extends Controller
{
    public function index(StockAvailability $availability, ReceiptService $receipts): View
    {
        $menuItems = MenuItem::with('menuItemIngredients')
            ->where('is_active', true)
            ->orderBy('category')
            ->orderBy('name')
            ->get();

        $toppings = Topping::with('toppingIngredients')->where('is_active', true)->get();

        return view('pos.index', [
            'menuItems' => $menuItems,
            'toppings' => $toppings,
            'cartRestore' => $this->buildCartRestore($menuItems, $toppings),
            'nextOrderNumber' => Order::nextOrderNumber(),
            // The order that was just confirmed (if any), for the summary pop-up
            'completedReceipt' => $this->justCompleted($receipts),
            // Used by the screen to gray out anything the current stock can't cover
            'stockLevels' => $availability->stockLevels(),
            'menuRecipes' => $availability->menuRecipes($menuItems),
            'toppingRecipes' => $availability->toppingRecipes($toppings),
        ]);
    }

    /**
     * After a rejected order (validation failure or insufficient stock),
     * Laravel flashes the submitted 'items' array as old input. This turns
     * that raw array back into the shape the Alpine cart expects, so the
     * cashier doesn't have to re-enter everything from scratch.
     */
    private function buildCartRestore($menuItems, $toppings): array
    {
        $restored = [];

        foreach (old('items', []) as $index => $item) {
            $menuItem = $menuItems->firstWhere('id', (int) ($item['menu_item_id'] ?? 0));
            if (! $menuItem) {
                continue;
            }

            $topping = ! empty($item['topping_id'])
                ? $toppings->firstWhere('id', (int) $item['topping_id'])
                : null;

            $quantity = max(1, (int) ($item['quantity'] ?? 1));
            $unitPrice = $menuItem->has_toppings && $topping
                ? ($menuItem->price_with_toppings ?? $menuItem->base_price)
                : $menuItem->base_price;

            $restored[] = [
                'uid' => $index + 1,
                'menu_item_id' => $menuItem->id,
                'name' => $menuItem->name,
                'has_toppings' => (bool) $menuItem->has_toppings,
                'base_price' => (float) $menuItem->base_price,
                'price_with_toppings' => $menuItem->price_with_toppings !== null ? (float) $menuItem->price_with_toppings : null,
                'topping_id' => $topping?->id ?? '',
                'quantity' => $quantity,
                'unit_price' => (float) $unitPrice,
                'line_total' => round($unitPrice * $quantity, 2),
            ];
        }

        return $restored;
    }

    private function justCompleted(ReceiptService $receipts): ?array
    {
        $orderId = session('receipt_order');

        return $orderId && ($order = Order::find($orderId)) ? $receipts->build($order) : null;
    }

    public function store(StoreOrderRequest $request, OrderService $orderService): RedirectResponse
    {
        try {
            $order = $orderService->createOrder($request->validated(), auth()->id());
        } catch (InsufficientStockException $e) {
            return back()->withErrors(['stock' => $e->getMessage()])->withInput();
        }

        return redirect()->route('pos.index')->with('receipt_order', $order->id);
    }
}
