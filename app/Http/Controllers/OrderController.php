<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Ingredient;
use App\Models\Order;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class OrderController extends Controller
{
    public function void(Request $request, Order $order): RedirectResponse
    {
        abort_if($order->order_status === 'voided', 404, 'This order is already voided.');

        if ($request->user()->isCashier() && $order->cashier_id !== $request->user()->user_id) {
            abort(403, 'You can only void your own orders.');
        }

        $reopen = fn (array $errors = []) => back()
            ->withInput()
            ->with('void_modal_order_id', $order->order_id)
            ->withErrors($errors);

        try {
            $data = $request->validate([
                'reason' => ['required', Rule::in([
                    'wrong_item',
                    'changed_mind',
                    'walked_away',
                    'duplicate',
                    'other',
                ])],
                'note' => ['nullable', 'string', 'max:255'],
                'admin_username' => ['required', 'string'],
                'admin_password' => ['required', 'string'],
            ]);
        } catch (ValidationException $e) {
            return $reopen($e->errors());
        }

        $approver = User::where('username', $data['admin_username'])->first();

        $credentialsValid = $approver
            && $approver->is_active
            && ($approver->isAdmin() || $approver->isSuperAdmin())
            && Hash::check($data['admin_password'], $approver->password);

        if (! $credentialsValid) {
            return $reopen(['admin_password' => 'Incorrect admin credentials.']);
        }

        $reasonLabels = [
            'wrong_item'   => 'Wrong item',
            'changed_mind' => 'Customer changed mind',
            'walked_away'  => 'Customer walked away',
            'duplicate'    => 'Rang up twice',
            'other'        => 'Other',
        ];

        // Restock canned drinks only. A can that was never opened goes
        // back in the fridge; food that was already prepared cannot be
        // un-made. Non-canned ingredients are left as-is — if a food cup
        // was rung up but not actually made, the next stock count will
        // surface the discrepancy.
        $restocked = $this->restockCannedDrinks($order);

        $order->update(['order_status' => 'voided']);

        $actor = $approver->user_id === $request->user()->user_id
            ? $approver->name
            : $approver->name.' (approved for '.$request->user()->name.')';

        AuditLog::record(
            $approver->user_id,
            'order.voided',
            "Voided order #{$order->order_number} (₱".number_format((float) $order->total, 2).'): '
                . $reasonLabels[$data['reason']]
                . (filled($data['note'] ?? null) ? ' — '.$data['note'] : '')
                . " · by {$actor}"
        );

        if ($restocked > 0) {
            AuditLog::record(
                $approver->user_id,
                'stock.restored',
                "Restored {$restocked} canned ".str('drink')->plural($restocked)
                    ." to stock via void of order #{$order->order_number}"
            );
        }

        return back()->with('status', "Order #{$order->order_number} was voided.");
    }

    /**
     * Puts canned drinks from a voided order back into stock. Returns the
     * number of cans restored (for the audit line). Only canned_drink
     * items are touched — a can is unambiguous physical goods, unlike a
     * prepared cup.
     */
    private function restockCannedDrinks(Order $order): int
    {
        $order->loadMissing('items.menuItem.ingredients');

        $cans = 0;

        foreach ($order->items as $item) {
            $menu = $item->menuItem;

            if (! $menu || ! $menu->isCannedDrink()) {
                continue;
            }

            // Canned drinks have a one-line recipe (the can). But we walk
            // the recipe anyway so if the schema ever changes to track
            // multiple ingredients per can, this code still works.
            foreach ($menu->ingredients as $ingredient) {
                $portion = (float) $ingredient->pivot->estimate_portion;

                Ingredient::where('ingredient_id', $ingredient->ingredient_id)
                    ->increment('current_stock', $portion * $item->quantity);
            }

            $cans += $item->quantity;
        }

        return $cans;
    }
}