<?php

namespace App\Http\Controllers;

use App\Models\Notification;
use App\Models\Order;
use App\Models\User;
use App\Services\NotificationService;
use App\Services\OrderVoidService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class OrderController extends Controller
{
    public function void(Request $request, Order $order, OrderVoidService $voids): RedirectResponse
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

        $actor = $approver->user_id === $request->user()->user_id
            ? $approver->name
            : $approver->name.' (approved for '.$request->user()->name.')';

        $voids->void($order, $approver, $data['reason'], $data['note'] ?? null, $actor);

        return back()->with('status', "Order #{$order->order_number} was voided.");
    }

    /**
     * Cashier sends a void approval request to the admin's device.
     * Creates the notification locally; it syncs to the cloud on the
     * next push. The admin resolves on their device, and the tablet
     * pulls the resolution on the next pull, at which point the void
     * is performed by the approval processor.
     */
    public function requestVoid(
        Request $request,
        Order $order,
        NotificationService $notifications,
    ): RedirectResponse {
        abort_if($order->order_status === 'voided', 404, 'This order is already voided.');

        if ($request->user()->isCashier() && $order->cashier_id !== $request->user()->user_id) {
            abort(403, 'You can only request a void on your own orders.');
        }

        // One open request per order at a time.
        $existing = Notification::where('order_id', $order->order_id)
            ->where('type', 'void_request')
            ->where('status', 'pending')
            ->first();

        if ($existing) {
            return back()->with('status', 'A void request for this order is already pending.');
        }

        try {
            $data = $request->validate([
                'reason' => ['required', Rule::in([
                    'wrong_item', 'changed_mind', 'walked_away', 'duplicate', 'other',
                ])],
                'note' => ['nullable', 'string', 'max:255'],
            ]);
        } catch (ValidationException $e) {
            return back()
                ->withInput()
                ->with('void_modal_order_id', $order->order_id)
                ->withErrors($e->errors());
        }

        $notifications->requestVoid(
            $order,
            $request->user(),
            $data['reason'],
            $data['note'] ?? null,
        );

        return back()->with('status',
            "Admin notified — waiting for approval on order #{$order->order_number}."
        );
    }
}