<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Notification;
use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Creates and resolves approval requests. Both the tablet (create)
 * and the cloud (resolve) call into this — the shape of the row is
 * identical on both sides, so the sync layer doesn't care which
 * environment a row was born in.
 */
class NotificationService
{
    public function __construct(private OrderVoidService $voids)
    {
    }

    /**
     * Cashier requests approval to void an order.
     */
    public function requestVoid(Order $order, User $requester, string $reason, ?string $note): Notification
    {
        $reasonLabels = [
            'wrong_item'   => 'Wrong item',
            'changed_mind' => 'Customer changed mind',
            'walked_away'  => 'Customer walked away',
            'duplicate'    => 'Rang up twice',
            'other'        => 'Other',
        ];

        $notification = Notification::create([
            'order_id' => $order->order_id,
            'requested_by' => $requester->user_id,
            'type' => 'void_request',
            'title' => "Void request · Order #{$order->order_number}",
            'message' => ($reasonLabels[$reason] ?? $reason)
                .(filled($note) ? ' — '.$note : ''),
            'payload' => [
                'order_number' => $order->order_number,
                'order_total' => (float) $order->total,
                'reason' => $reason,
                'note' => $note,
            ],
            'status' => 'pending',
        ]);

        AuditLog::record(
            $requester->user_id,
            'notification.created',
            "Requested void approval for order #{$order->order_number} ("
                .($reasonLabels[$reason] ?? $reason).')'
        );

        return $notification;
    }

    /**
     * Admin approves or denies a pending notification.
     *
     * On approval of a void_request, the order is voided here — in the same
     * transaction as the notification status change — so a single-environment
     * deployment (sync off) doesn't leave an approved request with no effect.
     * The void itself is idempotent, so a later tablet pull can safely
     * re-apply it without double-restocking.
     */
    public function resolve(Notification $notification, User $resolver, string $decision): Notification
    {
        if ($notification->status !== 'pending') {
            throw new \RuntimeException('This notification has already been resolved.');
        }

        if (! in_array($decision, ['approved', 'denied'], true)) {
            throw new \InvalidArgumentException('Decision must be approved or denied.');
        }

        DB::transaction(function () use ($notification, $resolver, $decision) {
            $notification->update([
                'status' => $decision,
                'resolved_by' => $resolver->user_id,
                'resolved_at' => now(),
            ]);

            if ($decision === 'approved'
                && $notification->type === 'void_request'
                && $notification->order) {

                $payload = $notification->payload ?? [];

                $this->voids->void(
                    $notification->order,
                    $resolver,
                    $payload['reason'] ?? 'other',
                    $payload['note'] ?? null,
                    "{$resolver->name} (approved for {$notification->requestedBy?->name})",
                );
            }

            AuditLog::record(
                $resolver->user_id,
                'notification.'.$decision,
                ucfirst($decision)." void request for order #"
                    .($notification->payload['order_number'] ?? $notification->order_id)
                    ." (requested by {$notification->requestedBy?->name})"
            );
        });

        return $notification;
    }

    /**
     * Cashier cancels their own pending request.
     */
    public function cancel(Notification $notification, User $actor): Notification
    {
        if ($notification->status !== 'pending') {
            throw new \RuntimeException('This notification has already been resolved.');
        }

        if ($notification->requested_by !== $actor->user_id) {
            throw new \RuntimeException('You can only cancel your own requests.');
        }

        $notification->update([
            'status' => 'cancelled',
            'resolved_at' => now(),
        ]);

        AuditLog::record(
            $actor->user_id,
            'notification.cancelled',
            "Cancelled void request for order #"
                .($notification->payload['order_number'] ?? $notification->order_id)
        );

        return $notification;
    }
}