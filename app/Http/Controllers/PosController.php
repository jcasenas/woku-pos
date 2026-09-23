<?php

namespace App\Http\Controllers;

use App\Exceptions\InsufficientStockException;
use App\Http\Requests\StoreOrderRequest;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\Topping;
use App\Services\OrderService;
use App\Services\StockAvailability;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class PosController extends Controller
{
    public function index(StockAvailability $availability): View
    {
        $menuItems = MenuItem::with('ingredients')
            ->active()
            ->orderBy('category')
            ->orderBy('menu_name')
            ->get();

        $toppings = Topping::with('ingredients')->active()->get();

        $stock = $availability->stockLevels();
        $menuRecipes = $availability->menuRecipes($menuItems);
        $toppingRecipes = $availability->toppingRecipes($toppings);

        return view('pos.index', [
            // Grouped for the three menu tabs (Woku Fan / Fruit Soda / Canned Drink)
            'menuItemsByCategory' => $menuItems->groupBy('category'),
            'toppings' => $toppings,
            'nextOrderNumber' => Order::nextOrderNumber(),
            'completedReceipt' => $this->justCompleted(),
            // Used by the screen to gray out anything current stock can't cover
            'maxCupsByMenuItem' => $menuItems->mapWithKeys(
                fn ($item) => [$item->menu_item_id => $availability->maxCups($menuRecipes[$item->menu_item_id], $stock)]
            )->all(),
            'maxCupsByTopping' => $toppings->mapWithKeys(
                fn ($topping) => [$topping->topping_id => $availability->maxCups($toppingRecipes[$topping->topping_id], $stock)]
            )->all(),
        ]);
    }

    private function justCompleted(): ?Order
    {
        $orderId = session('receipt_order');

        return $orderId ? Order::with('items.menuItem', 'items.toppings', 'cashier')->find($orderId) : null;
    }

    public function store(StoreOrderRequest $request, OrderService $orders): RedirectResponse
    {
        try {
            $order = $orders->createOrder($request->validated(), $request->user());
        } catch (InsufficientStockException $e) {
            return back()->withErrors(['stock' => $e->getMessage()])->withInput();
        }

        return redirect()->route('pos.index')->with('receipt_order', $order->order_id);
    }
}
