<?php

namespace App\Http\Controllers;

use App\Models\InternalNotification;
use App\Services\InternalNotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class NotificationController extends Controller
{
    public function __construct(private InternalNotificationService $service)
    {
        $this->middleware('auth');
    }

    /**
     * Return latest notifications and unread count for navbar dropdown.
     */
    public function dropdown(Request $request): JsonResponse
    {
        $user = $request->user();
        $items = $this->service->latestForDropdown($user)
            ->map(fn (InternalNotification $n) => [
                'id'         => $n->id,
                'type_code'  => $n->type_code,
                'data'       => $n->data,
                'created_at' => $n->created_at->toDateTimeString(),
                'ago'        => $n->created_at->diffForHumans(),
                'read_at'    => $n->read_at?->toDateTimeString(),
            ]);

        return response()->json([
            'unread_count' => $this->service->unreadCount($user),
            'items'        => $items,
        ]);
    }

    /**
     * Mark a single notification as read.
     */
    public function markRead(InternalNotification $notification, Request $request): JsonResponse
    {
        if ($notification->user_id !== $request->user()->id) {
            abort(403);
        }
        $this->service->markViewed($notification);
        return response()->json(['success' => true]);
    }

    /**
     * Mark all current user's notifications as read.
     */
    public function markAllRead(Request $request): JsonResponse
    {
        $this->service->markAllViewed($request->user());
        return response()->json(['success' => true]);
    }
}
