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
use Illuminate\Validation\ValidationException;

class PosController extends Controller
{
    public function index(StockAvailability $availability): View
        {
            // Cache the menu setup for 10 minutes
            $data = \Illuminate\Support\Facades\Cache::remember('pos.menu_data', 60, function () use ($availability) {
                $menuItems = MenuItem::with('ingredients')
                    ->active()
                    ->whereDoesntHave('ingredients', fn ($q) => $q->where('is_active', false))
                    ->orderBy('category')
                    ->orderBy('menu_name')
                    ->get();

                $toppings = Topping::with('ingredients')
                    ->active()
                    ->whereDoesntHave('ingredients', fn ($q) => $q->where('is_active', false))
                    ->get();

                $stock = $availability->stockLevels();
                $menuRecipes = $availability->menuRecipes($menuItems);
                $toppingRecipes = $availability->toppingRecipes($toppings);

                $maxByMenu = $menuItems->mapWithKeys(
                    fn ($item) => [$item->menu_item_id => $availability->maxCups($menuRecipes[$item->menu_item_id], $stock)]
                )->all();

                $maxByTopping = $toppings->mapWithKeys(
                    fn ($topping) => [$topping->topping_id => $availability->maxCups($toppingRecipes[$topping->topping_id], $stock)]
                )->all();

                return compact('menuItems', 'toppings', 'maxByMenu', 'maxByTopping');
            });

            return view('pos.index', [
                'menuItemsByCategory' => $data['menuItems']->groupBy('category'),
                'toppings' => $data['toppings'],
                'nextOrderNumber' => Order::nextOrderNumber(),
                'completedReceipt' => $this->justCompleted(),
                'maxCupsByMenuItem' => $data['maxByMenu'],
                'maxCupsByTopping' => $data['maxByTopping'],
                'cartRestore' => $this->restoreCart($data['menuItems'], $data['toppings'], $data['maxByMenu'], $data['maxByTopping']),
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
        } catch (ValidationException $e) {
            // OrderService can throw for discount / payment / combo rules.
            // Pass through so the cart and inputs are restored on redirect.
            return back()->withErrors($e->errors())->withInput();
        }

        return redirect()->route('pos.index')->with('receipt_order', $order->order_id);
    }

    /**
     * Rebuild the Alpine cart from old('items') after a failed submit so
     * the cashier doesn't lose their work. Returns the shape the client
     * cart uses: uid, menu_item_id, name, has_toppings, base_price,
     * base_topping_id, extra_topping_id, quantity, unit_price, line_total.
     *
     * @param  \Illuminate\Support\Collection  $menuItems
     * @param  \Illuminate\Support\Collection  $toppings
     */
    private function restoreCart($menuItems, $toppings, array $maxByMenu, array $maxByTopping): array
    {
        $old = old('items', []);

        if (empty($old) || ! is_array($old)) {
            return [];
        }

        $menuById = $menuItems->keyBy('menu_item_id');
        $toppingById = $toppings->keyBy('topping_id');

        $cart = [];
        $uid = 1;

        foreach ($old as $line) {
            $menuItem = $menuById->get($line['menu_item_id'] ?? null);
            if (! $menuItem) {
                continue;
            }

            $toppingIds = array_filter($line['topping_ids'] ?? [], fn ($id) => $id !== '' && $id !== null);

            $baseId = '';
            $extraId = '';

            foreach ($toppingIds as $tid) {
                $topping = $toppingById->get($tid);
                if (! $topping) {
                    continue;
                }
                if ($topping->topping_type === 'base' && $baseId === '') {
                    $baseId = $topping->topping_id;
                } elseif ($topping->topping_type === 'extra' && $extraId === '') {
                    $extraId = $topping->topping_id;
                }
            }

            $quantity = max(1, (int) ($line['quantity'] ?? 1));
            $basePrice = (float) $menuItem->base_price;
            $baseToppingPrice = $baseId !== '' ? (float) $toppingById->get($baseId)->price : 0.0;
            $extraToppingPrice = $extraId !== '' ? (float) $toppingById->get($extraId)->price : 0.0;
            $unitPrice = round($basePrice + $baseToppingPrice + $extraToppingPrice, 2);

            $cart[] = [
                'uid' => $uid++,
                'menu_item_id' => $menuItem->menu_item_id,
                'name' => $menuItem->menu_name,
                'has_toppings' => (bool) $menuItem->has_toppings,
                'base_price' => $basePrice,
                'base_topping_id' => $baseId,
                'extra_topping_id' => $extraId,
                'quantity' => $quantity,
                'unit_price' => $unitPrice,
                'line_total' => round($unitPrice * $quantity, 2),
            ];
        }

        return $cart;
    }
}