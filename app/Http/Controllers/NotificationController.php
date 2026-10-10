<?php

namespace App\Http\Controllers;

use App\Models\Notification;
use App\Services\NotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * The bell icon dropdown. Admins see pending requests they can
 * resolve; cashiers see their own request history and statuses.
 */
class NotificationController extends Controller
{
    public function __construct(private NotificationService $service)
    {
    }

    /**
     * Returns the notification panel content as JSON. Polled by the
     * Alpine component every 30 seconds while the panel is open, or
     * on demand when the user clicks the bell.
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        $query = Notification::with(['order', 'requestedBy', 'resolvedBy'])
            ->latest('notification_id');

        // Cashiers only see their own requests.
        if ($user->isCashier()) {
            $query->where('requested_by', $user->user_id);
        }

        $items = $query->limit(20)->get()->map(fn (Notification $n) => $this->present($n, $user));

        $pendingCount = $user->isCashier()
            ? Notification::where('requested_by', $user->user_id)->pending()->count()
            : Notification::pending()->count();

        return response()->json([
            'items' => $items,
            'pending_count' => $pendingCount,
        ]);
    }

    public function approve(Request $request, Notification $notification): JsonResponse
    {
        $this->authorizeAdmin($request);

        try {
            $this->service->resolve($notification, $request->user(), 'approved');
        } catch (\RuntimeException $e) {
            return response()->json(['error' => $e->getMessage()], 422);
        }

        return response()->json($this->present($notification->fresh(), $request->user()));
    }

    public function deny(Request $request, Notification $notification): JsonResponse
    {
        $this->authorizeAdmin($request);

        try {
            $this->service->resolve($notification, $request->user(), 'denied');
        } catch (\RuntimeException $e) {
            return response()->json(['error' => $e->getMessage()], 422);
        }

        return response()->json($this->present($notification->fresh(), $request->user()));
    }

    public function cancel(Request $request, Notification $notification): JsonResponse
    {
        try {
            $this->service->cancel($notification, $request->user());
        } catch (\RuntimeException $e) {
            return response()->json(['error' => $e->getMessage()], 422);
        }

        return response()->json($this->present($notification->fresh(), $request->user()));
    }

    private function authorizeAdmin(Request $request): void
    {
        abort_unless(
            $request->user()->isAdmin() || $request->user()->isSuperAdmin(),
            403,
            'Only admins can resolve approval requests.'
        );
    }

    /**
     * Shape a notification for the frontend. Same structure on both
     * sides so the Alpine component doesn't need role branching.
     */
    private function present(Notification $n, $viewer): array
    {
        return [
            'id' => $n->notification_id,
            'type' => $n->type,
            'type_label' => $n->typeLabel(),
            'title' => $n->title,
            'message' => $n->message,
            'status' => $n->status,
            'status_label' => $n->statusLabel(),
            'order_number' => $n->payload['order_number'] ?? null,
            'order_total' => $n->payload['order_total'] ?? null,
            'reason' => $n->payload['reason'] ?? null,
            'note' => $n->payload['note'] ?? null,
            'requested_by_name' => $n->requestedBy?->name ?? '—',
            'resolved_by_name' => $n->resolvedBy?->name,
            'created_at' => $n->created_at->diffForHumans(),
            'resolved_at' => $n->resolved_at?->diffForHumans(),
            'can_resolve' => ($viewer->isAdmin() || $viewer->isSuperAdmin()) && $n->status === 'pending',
            'can_cancel' => $viewer->user_id === $n->requested_by && $n->status === 'pending',
        ];
    }
}