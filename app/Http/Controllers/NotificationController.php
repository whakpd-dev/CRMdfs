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
            ->map(fn(InternalNotification $n) => [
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
     * Show notifications page.
     */
    public function index()
    {
        return view('notifications.index');
    }

    /**
     * DataTables server-side list for notifications page.
     */
    public function list(Request $request): JsonResponse
    {
        $user   = $request->user();
        $start  = (int) $request->get('start', 0);
        $length = (int) $request->get('length', 10);
        $search = $request->get('search', ['value' => null])['value'];
        $draw   = (int) $request->get('draw');

        $baseQuery = InternalNotification::where('user_id', $user->id);

        $recordsTotal = $baseQuery->count();

        if ($search) {
            $baseQuery = $baseQuery->where('data->title', 'like', "%{$search}%");
        }

        $recordsFiltered = $baseQuery->count();

        $items = $baseQuery->orderByDesc('created_at')
            ->skip($start)
            ->take($length)
            ->get();

        $data = $items->map(function (InternalNotification $n) {
            $text = $n->data['title'] ?? $n->type_code;
            $status = $n->read_at ? 'Прочитано' : 'Непрочитано';
            $taskId = $n->data['task_id'] ?? null;
            $taskUrl = $taskId ? route('tasks.index', ['task_id' => $taskId]) : null;
            $linkedText = $taskUrl ? "<a href='{$taskUrl}'>{$text}</a>" : $text;
            return [
                'text'    => $linkedText,
                'status'  => $status,
                'date'    => $n->created_at->format('d.m.Y H:i'),
                'id'      => $n->id,
                'task_id' => $taskId,
            ];
        });

        return response()->json([
            'draw'            => $draw,
            'recordsTotal'    => $recordsTotal,
            'recordsFiltered' => $recordsFiltered,
            'data'            => $data,
        ]);
    }

    /**
     * Paginated notifications for the dashboard widget.
     */
    public function dashboard(Request $request): JsonResponse
    {
        $user = $request->user();
        $page = max(1, (int) $request->get('page', 1));
        $perPage = min(20, max(5, (int) $request->get('per_page', 8)));

        $query = InternalNotification::where('user_id', $user->id);
        $total = $query->count();
        $lastPage = max(1, (int) ceil($total / $perPage));

        if ($page > $lastPage) {
            $page = $lastPage;
        }

        $items = (clone $query)
            ->latest()
            ->forPage($page, $perPage)
            ->get()
            ->map(fn (InternalNotification $notification) => [
                'id' => $notification->id,
                'title' => $notification->data['title'] ?? $notification->type_code,
                'task_id' => $notification->data['task_id'] ?? null,
                'task_url' => isset($notification->data['task_id'])
                    ? route('index', ['task_id' => $notification->data['task_id']])
                    : null,
                'read_at' => $notification->read_at?->toDateTimeString(),
                'ago' => $notification->created_at->diffForHumans(),
            ]);

        return response()->json([
            'items' => $items,
            'page' => $page,
            'per_page' => $perPage,
            'total' => $total,
            'last_page' => $lastPage,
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
