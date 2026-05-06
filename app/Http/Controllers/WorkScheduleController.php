<?php
namespace App\Http\Controllers;

use App\Models\WorkSchedule;
use App\Models\Subdivision;
use App\Models\ScheduleTag;
use App\Models\Task;
use App\Models\TaskLabel;
use App\Models\UserExternalMapping;
use App\Models\User;
use App\Traits\SubdivisionAccess;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class WorkScheduleController extends Controller
{
    use SubdivisionAccess;

    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index(Request $request)
    {
        $from = $request->input('from') ? Carbon::parse($request->input('from')) : now()->startOfWeek();
        $to = $request->input('to') ? Carbon::parse($request->input('to')) : now()->endOfWeek();
        $subdivisionId = $request->input('subdivision_id');
        $search = $request->input('search');
        $sortBy = $request->input('sort_by', 'name');
        $sortDir = $request->input('sort_dir', 'asc');
        $view = $request->input('view', 'table');

        $query = WorkSchedule::with(['user.subdivision', 'subdivision'])
            ->whereBetween('date', [$from, $to])
            ->whereNotNull('user_id');

        $this->applyVisibleUsersFilter($query);

        if ($subdivisionId) {
            $query->where('work_schedules.subdivision_id', $subdivisionId);
        }

        $schedules = $query->orderBy('date')->orderBy('user_id')->orderBy('subdivision_id')->get();

        $dates = [];
        $cursor = $from->copy();
        while ($cursor->lte($to)) {
            $dates[] = $cursor->copy();
            $cursor->addDay();
        }

        if ($subdivisionId) {
            $subdivision = Subdivision::find($subdivisionId);
            if ($subdivision) {
                $allSubUsers = $subdivision->allUsers()->filter(fn($u) => !$u->trashed());
            } else {
                $allSubUsers = collect();
            }
            $scheduleUsers = $schedules->pluck('user')->filter()->unique('id');
            $users = $allSubUsers->merge($scheduleUsers)->unique('id')->values();
        } else {
            $users = $schedules->pluck('user')->filter()->unique('id')->values();
        }

        if ($search) {
            $searchLower = mb_strtolower($search);
            $users = $users->filter(function ($user) use ($searchLower) {
                $full = mb_strtolower($user->name . ' ' . $user->surname . ' ' . ($user->position ?? ''));
                return str_contains($full, $searchLower);
            })->values();
        }

        $userScheduleSubdivisionLabels = [];
        foreach ($schedules->groupBy('user_id') as $userId => $group) {
            $userScheduleSubdivisionLabels[$userId] = $group->map(
                fn ($s) => $s->subdivision?->name ?? $s->subdivision_name
            )->filter()->unique()->values();
        }

        if ($sortBy === 'subdivision') {
            $users = $users->sortBy(function ($user) use ($userScheduleSubdivisionLabels) {
                $labels = $userScheduleSubdivisionLabels[$user->id] ?? collect();
                if ($labels->isNotEmpty()) {
                    return $labels->sort()->values()->implode(', ');
                }

                return $user->subdivision?->name ?? 'zzz';
            }, SORT_STRING, $sortDir === 'desc');
        } else {
            $users = $users->sortBy(function ($user) {
                return $user->name . ' ' . $user->surname;
            }, SORT_STRING, $sortDir === 'desc');
        }

        $userHours = [];
        foreach ($users as $user) {
            $totalMinutes = 0;
            foreach ($schedules->where('user_id', $user->id) as $entry) {
                $totalMinutes += $this->calculateShiftMinutes($entry->shift_start, $entry->shift_end);
            }
            $userHours[$user->id] = round($totalMinutes / 60, 1);
        }

        $subdivisions = $this->getVisibleSubdivisions()
            ->sortBy('name')
            ->values();

        $scheduleTags = [];
        if (\Illuminate\Support\Facades\Schema::hasTable('schedule_tags')) {
            $scheduleTags = ScheduleTag::all()->keyBy('shift_type');
        }

        $canMark = $this->canManageSchedule();

        $taskLabelsMap = $this->loadTaskLabelsForPeriod($from, $to, $users->pluck('id')->all());
        $allTaskLabels = TaskLabel::all();

        return view('schedule.index', compact(
            'schedules', 'dates', 'users', 'from', 'to',
            'subdivisions', 'subdivisionId', 'sortBy', 'sortDir',
            'userHours', 'scheduleTags', 'view', 'canMark',
            'search', 'taskLabelsMap', 'allTaskLabels', 'userScheduleSubdivisionLabels'
        ));
    }

    public function export(Request $request)
    {
        $from = $request->input('from') ? Carbon::parse($request->input('from')) : now()->startOfWeek();
        $to = $request->input('to') ? Carbon::parse($request->input('to')) : now()->endOfWeek();
        $subdivisionId = $request->input('subdivision_id');

        $query = WorkSchedule::with(['user.subdivision', 'subdivision'])
            ->whereBetween('date', [$from, $to])
            ->whereNotNull('user_id');

        $this->applyVisibleUsersFilter($query);

        if ($subdivisionId) {
            $query->where('work_schedules.subdivision_id', $subdivisionId);
        }

        $schedules = $query->orderBy('date')->orderBy('user_id')->orderBy('subdivision_id')->get();

        $dates = [];
        $cursor = $from->copy();
        while ($cursor->lte($to)) {
            $dates[] = $cursor->copy();
            $cursor->addDay();
        }

        if ($subdivisionId) {
            $subdivision = Subdivision::find($subdivisionId);
            $allSubUsers = $subdivision ? $subdivision->allUsers()->filter(fn($u) => !$u->trashed()) : collect();
            $scheduleUsers = $schedules->pluck('user')->filter()->unique('id');
            $users = $allSubUsers->merge($scheduleUsers)->unique('id')->values()
                ->sortBy(fn($u) => $u->name . ' ' . $u->surname);
        } else {
            $users = $schedules->pluck('user')->filter()->unique('id')->values()
                ->sortBy(fn($u) => $u->name . ' ' . $u->surname);
        }

        $headers = ['Сотрудник', 'Должность', 'Подразделение'];
        foreach ($dates as $date) {
            $headers[] = $date->format('d.m') . ' ' . $date->locale('ru')->shortDayName;
        }
        $headers[] = 'Итого часов';

        $filename = 'schedule_' . $from->format('Y-m-d') . '_' . $to->format('Y-m-d') . '.csv';

        $callback = function () use ($users, $dates, $schedules, $headers) {
            $handle = fopen('php://output', 'w');
            fprintf($handle, chr(0xEF).chr(0xBB).chr(0xBF));
            fputcsv($handle, $headers, ';');

            foreach ($users as $user) {
                $subLabels = $schedules->where('user_id', $user->id)
                    ->map(fn ($s) => $s->subdivision?->name ?? $s->subdivision_name)
                    ->filter()
                    ->unique()
                    ->values();
                $subCol = $subLabels->isEmpty()
                    ? ($user->subdivision?->name ?? '')
                    : ($subLabels->count() > 1 ? $subLabels->implode(', ') : $subLabels->first());

                $row = [
                    $user->name . ' ' . $user->surname,
                    $user->position ?? '',
                    $subCol,
                ];

                $totalMinutes = 0;
                foreach ($dates as $date) {
                    $entries = $schedules->filter(
                        fn ($s) => $s->user_id === $user->id && $s->date->format('Y-m-d') === $date->format('Y-m-d')
                    );
                    $parts = [];
                    foreach ($entries as $entry) {
                        if (! $entry->shift_start) {
                            continue;
                        }
                        $cell = substr($entry->shift_start, 0, 5);
                        if ($entry->shift_end) {
                            $cell .= '-' . substr($entry->shift_end, 0, 5);
                            $totalMinutes += $this->calculateShiftMinutes($entry->shift_start, $entry->shift_end);
                        }
                        $branch = $entry->subdivision?->name ?? $entry->subdivision_name;
                        if ($branch) {
                            $cell .= ' ('.$branch.')';
                        }
                        $parts[] = $cell;
                    }
                    $row[] = $parts !== [] ? implode('; ', $parts) : '—';
                }
                $row[] = round($totalMinutes / 60, 1);
                fputcsv($handle, $row, ';');
            }

            fclose($handle);
        };

        return response()->stream($callback, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ]);
    }

    public function calendarData(Request $request): JsonResponse
    {
        $from = $request->input('from') ?? $request->input('start', now()->startOfMonth()->format('Y-m-d'));
        $to = $request->input('to') ?? $request->input('end', now()->endOfMonth()->format('Y-m-d'));
        $subdivisionId = $request->input('subdivision_id');

        $query = WorkSchedule::with(['user', 'subdivision'])
            ->whereBetween('date', [$from, $to])
            ->whereNotNull('user_id');

        $this->applyVisibleUsersFilter($query);

        if ($subdivisionId) {
            $query->where('work_schedules.subdivision_id', $subdivisionId);
        }

        $schedules = $query->orderBy('user_id')->orderBy('subdivision_id')->get();

        $tagColors = [];
        if (\Illuminate\Support\Facades\Schema::hasTable('schedule_tags')) {
            $tagColors = ScheduleTag::all()->pluck('color', 'shift_type')->toArray();
        }

        $events = $schedules->map(function ($s) use ($tagColors) {
            $title = ($s->user?->name ?? '') . ' ' . ($s->user?->surname ?? '');
            if ($s->shift_start) {
                $title .= ' ' . substr($s->shift_start, 0, 5);
                if ($s->shift_end) {
                    $title .= '-'.substr($s->shift_end, 0, 5);
                }
            }
            $calBranch = $s->subdivision?->name ?? $s->subdivision_name;
            if ($calBranch) {
                $title .= ' · '.$calBranch;
            }

            return [
                'title' => trim($title),
                'start' => $s->date->format('Y-m-d'),
                'color' => $tagColors[$s->shift_type] ?? '#28a745',
                'extendedProps' => [
                    'user_id' => $s->user_id,
                    'shift_type' => $s->shift_type,
                ],
            ];
        });

        return response()->json($events);
    }

    public function dayDetails(Request $request): JsonResponse
    {
        $date = $request->input('date');
        $subdivisionId = $request->input('subdivision_id');

        if (!$date) {
            return response()->json(['error' => 'Date is required'], 400);
        }

        $query = WorkSchedule::with(['user.subdivision', 'subdivision'])
            ->whereDate('date', $date)
            ->whereNotNull('user_id');

        $this->applyVisibleUsersFilter($query);

        if ($subdivisionId) {
            $query->where('work_schedules.subdivision_id', $subdivisionId);
        }

        $schedules = $query->orderBy('user_id')->orderBy('subdivision_id')->get();

        $tagColors = [];
        $tagNames = [];
        if (\Illuminate\Support\Facades\Schema::hasTable('schedule_tags')) {
            $tags = ScheduleTag::all();
            $tagColors = $tags->pluck('color', 'shift_type')->toArray();
            $tagNames = $tags->pluck('name', 'shift_type')->toArray();
        }

        $workers = $schedules->map(function ($s) use ($tagColors, $tagNames) {
            return [
                'id' => $s->user_id,
                'name' => ($s->user?->name ?? '') . ' ' . ($s->user?->surname ?? ''),
                'position' => $s->user?->position ?? null,
                'subdivision' => $s->subdivision?->name ?? $s->subdivision_name ?? null,
                'shift_start' => $s->shift_start ? substr($s->shift_start, 0, 5) : null,
                'shift_end' => $s->shift_end ? substr($s->shift_end, 0, 5) : null,
                'shift_type' => $s->shift_type,
                'tag_name' => $tagNames[$s->shift_type] ?? $s->shift_type,
                'tag_color' => $tagColors[$s->shift_type] ?? '#28a745',
            ];
        });

        return response()->json([
            'date' => $date,
            'date_formatted' => Carbon::parse($date)->locale('ru')->isoFormat('D MMMM YYYY, dddd'),
            'workers_count' => $workers->count(),
            'workers' => $workers,
        ]);
    }

    protected function canManageSchedule(): bool
    {
        $user = auth()->user();
        return $user && $user->hasAnyRole(['Super-Admin', 'Администратор', 'Руководитель компании', 'Руководитель отдела']);
    }

    public function storeMark(Request $request): JsonResponse
    {
        if (!$this->canManageSchedule()) {
            return response()->json(['success' => false, 'message' => 'Нет доступа'], 403);
        }

        $request->validate([
            'user_id' => 'required|integer|exists:users,id',
            'date' => 'required|date',
            'shift_type' => 'required|string',
            'subdivision_id' => 'nullable|integer|exists:subdivisions,id',
        ]);

        $visibleIds = $this->getVisibleUserIds();
        if ($visibleIds !== null && !in_array((int)$request->user_id, $visibleIds)) {
            return response()->json(['success' => false, 'message' => 'Нет доступа к этому сотруднику'], 403);
        }

        $tag = ScheduleTag::where('shift_type', $request->shift_type)->first();

        $targetUser = User::find($request->user_id);
        if ($request->has('subdivision_id')) {
            $subdivisionId = $request->filled('subdivision_id')
                ? (int) $request->input('subdivision_id')
                : null;
        } else {
            $subdivisionId = $targetUser?->subdivision_id;
        }

        $schedule = WorkSchedule::updateOrCreate(
            ['user_id' => $request->user_id, 'date' => $request->date, 'subdivision_id' => $subdivisionId],
            [
                'shift_type' => $request->shift_type,
                'shift_start' => $request->input('shift_start'),
                'shift_end' => $request->input('shift_end'),
                'source' => 'manual',
            ]
        );

        return response()->json([
            'success' => true,
            'message' => 'Метка сохранена',
            'schedule' => $schedule,
            'tag_color' => $tag?->color ?? '#6c757d',
            'tag_name' => $tag?->name ?? $request->shift_type,
        ]);
    }

    public function deleteMark(Request $request): JsonResponse
    {
        if (!$this->canManageSchedule()) {
            return response()->json(['success' => false, 'message' => 'Нет доступа'], 403);
        }

        $request->validate([
            'user_id' => 'required|integer',
            'date' => 'required|date',
            'subdivision_id' => 'nullable|integer|exists:subdivisions,id',
        ]);

        $visibleIds = $this->getVisibleUserIds();
        if ($visibleIds !== null && !in_array((int)$request->user_id, $visibleIds)) {
            return response()->json(['success' => false, 'message' => 'Нет доступа'], 403);
        }

        $manualQuery = WorkSchedule::where('user_id', $request->user_id)
            ->whereDate('date', $request->date)
            ->where('source', 'manual');

        if ($request->exists('subdivision_id')) {
            $sid = $request->input('subdivision_id');
            $target = (clone $manualQuery);
            if ($sid === null || $sid === '') {
                $target->whereNull('subdivision_id');
            } else {
                $target->where('subdivision_id', $sid);
            }
            $deleted = $target->delete();

            return $deleted > 0
                ? response()->json(['success' => true, 'message' => 'Метка удалена'])
                : response()->json(['success' => false, 'message' => 'Метка не найдена'], 404);
        }

        $manualRows = (clone $manualQuery)->get();
        if ($manualRows->isEmpty()) {
            return response()->json(['success' => false, 'message' => 'Нет ручных меток за этот день'], 404);
        }

        $bySub = $manualRows->groupBy(fn ($r) => $r->subdivision_id === null ? '_null' : (string) $r->subdivision_id);
        if ($manualRows->count() > 1 || $bySub->count() > 1) {
            return response()->json([
                'success' => false,
                'message' => 'За этот день несколько меток — выберите подразделение для удаления.',
            ], 422);
        }

        $manualQuery->delete();

        return response()->json(['success' => true, 'message' => 'Метка удалена']);
    }

    public function mappings()
    {
        $mappings = UserExternalMapping::with('user')
            ->where('external_system', '1c')
            ->orderBy('created_at', 'desc')
            ->get();

        $users = User::orderBy('name')->get();

        return view('schedule.mappings', compact('mappings', 'users'));
    }

    public function storeMapping(Request $request)
    {
        $request->validate([
            'user_id' => 'required|integer|exists:users,id',
            'external_id' => 'required|string|max:255',
        ]);

        UserExternalMapping::updateOrCreate(
            ['external_system' => '1c', 'external_id' => $request->external_id],
            ['user_id' => $request->user_id]
        );

        return redirect()->route('schedule.mappings')->with('success', 'Сопоставление добавлено');
    }

    public function destroyMapping(UserExternalMapping $mapping)
    {
        $mapping->delete();
        return redirect()->route('schedule.mappings')->with('success', 'Сопоставление удалено');
    }

    /**
     * Load task labels grouped by (user_id, date) for displaying in schedule cells.
     */
    private function loadTaskLabelsForPeriod(Carbon $from, Carbon $to, array $userIds): array
    {
        if (empty($userIds)) {
            return [];
        }

        $tasks = Task::with('labels')
            ->whereHas('labels')
            ->where(function ($q) use ($from, $to) {
                $q->whereBetween('completion_date', [$from->startOfDay(), $to->endOfDay()])
                  ->orWhereBetween('scheduled_for', [$from->startOfDay(), $to->endOfDay()]);
            })
            ->where(function ($q) use ($userIds) {
                $q->whereIn('responsible_id', $userIds)
                  ->orWhereHas('responsibles', function ($q2) use ($userIds) {
                      $q2->whereIn('users.id', $userIds);
                  });
            })
            ->whereNotIn('status', ['completed', 'closed'])
            ->get();

        $map = [];
        foreach ($tasks as $task) {
            $taskDate = $task->scheduled_for
                ? Carbon::parse($task->scheduled_for)->format('Y-m-d')
                : ($task->completion_date ? Carbon::parse($task->completion_date)->format('Y-m-d') : null);

            if (!$taskDate) continue;

            $responsibleIds = collect([$task->responsible_id])
                ->merge($task->responsibles->pluck('id'))
                ->filter()
                ->unique()
                ->intersect($userIds);

            foreach ($responsibleIds as $uid) {
                $key = $uid . '_' . $taskDate;
                if (!isset($map[$key])) {
                    $map[$key] = [];
                }
                foreach ($task->labels as $label) {
                    $map[$key][] = [
                        'task_id' => $task->id,
                        'task_title' => $task->title,
                        'label_name' => $label->name,
                        'label_color' => $label->color,
                    ];
                }
            }
        }

        return $map;
    }

    /**
     * Calculate shift duration in minutes.
     * Handles overnight shifts (e.g., 21:00-07:00) by rolling end time to next day.
     */
    private function calculateShiftMinutes(?string $shiftStart, ?string $shiftEnd): int
    {
        if (! $shiftStart || ! $shiftEnd) {
            return 0;
        }

        $start = Carbon::parse($shiftStart);
        $end = Carbon::parse($shiftEnd);
        if ($end->lessThanOrEqualTo($start)) {
            $end = $end->addDay();
        }

        return $start->diffInMinutes($end);
    }
}
