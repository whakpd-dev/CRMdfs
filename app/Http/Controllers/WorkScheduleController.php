<?php
namespace App\Http\Controllers;

use App\Models\WorkSchedule;
use App\Models\Subdivision;
use App\Models\ScheduleTag;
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
        $sortBy = $request->input('sort_by', 'name');
        $sortDir = $request->input('sort_dir', 'asc');
        $view = $request->input('view', 'table');

        $query = WorkSchedule::with('user.subdivision')
            ->whereBetween('date', [$from, $to])
            ->whereNotNull('user_id');

        $this->applyVisibleUsersFilter($query);

        if ($subdivisionId) {
            $subdivision = Subdivision::find($subdivisionId);
            if ($subdivision) {
                $userIds = $subdivision->allUsers()->pluck('id')->toArray();
                $query->whereIn('user_id', $userIds);
            }
        }

        $schedules = $query->orderBy('date')->orderBy('user_id')->get();

        $dates = [];
        $cursor = $from->copy();
        while ($cursor->lte($to)) {
            $dates[] = $cursor->copy();
            $cursor->addDay();
        }

        $users = $schedules->pluck('user')->filter()->unique('id')->values();

        if ($sortBy === 'subdivision') {
            $users = $users->sortBy(function ($user) use ($sortDir) {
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
                if ($entry->shift_start && $entry->shift_end) {
                    $start = Carbon::parse($entry->shift_start);
                    $end = Carbon::parse($entry->shift_end);
                    $totalMinutes += $end->diffInMinutes($start);
                }
            }
            $userHours[$user->id] = round($totalMinutes / 60, 1);
        }

        $subdivisions = $this->getVisibleSubdivisions();

        $scheduleTags = [];
        if (\Illuminate\Support\Facades\Schema::hasTable('schedule_tags')) {
            $scheduleTags = ScheduleTag::all()->keyBy('shift_type');
        }

        $canMark = $this->canManageSchedule();

        return view('schedule.index', compact(
            'schedules', 'dates', 'users', 'from', 'to',
            'subdivisions', 'subdivisionId', 'sortBy', 'sortDir',
            'userHours', 'scheduleTags', 'view', 'canMark'
        ));
    }

    public function export(Request $request)
    {
        $from = $request->input('from') ? Carbon::parse($request->input('from')) : now()->startOfWeek();
        $to = $request->input('to') ? Carbon::parse($request->input('to')) : now()->endOfWeek();
        $subdivisionId = $request->input('subdivision_id');

        $query = WorkSchedule::with('user.subdivision')
            ->whereBetween('date', [$from, $to])
            ->whereNotNull('user_id');

        $this->applyVisibleUsersFilter($query);

        if ($subdivisionId) {
            $subdivision = Subdivision::find($subdivisionId);
            if ($subdivision) {
                $userIds = $subdivision->allUsers()->pluck('id')->toArray();
                $query->whereIn('user_id', $userIds);
            }
        }

        $schedules = $query->orderBy('date')->orderBy('user_id')->get();

        $dates = [];
        $cursor = $from->copy();
        while ($cursor->lte($to)) {
            $dates[] = $cursor->copy();
            $cursor->addDay();
        }

        $users = $schedules->pluck('user')->filter()->unique('id')->values()
            ->sortBy(fn($u) => $u->name . ' ' . $u->surname);

        // Build CSV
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
                $row = [
                    $user->name . ' ' . $user->surname,
                    $user->position ?? '',
                    $user->subdivision?->name ?? '',
                ];

                $totalMinutes = 0;
                foreach ($dates as $date) {
                    $entry = $schedules->first(fn($s) => $s->user_id === $user->id && $s->date->format('Y-m-d') === $date->format('Y-m-d'));
                    if ($entry && $entry->shift_start) {
                        $cell = substr($entry->shift_start, 0, 5);
                        if ($entry->shift_end) {
                            $cell .= '-' . substr($entry->shift_end, 0, 5);
                            $start = Carbon::parse($entry->shift_start);
                            $end = Carbon::parse($entry->shift_end);
                            $totalMinutes += $end->diffInMinutes($start);
                        }
                        $row[] = $cell;
                    } else {
                        $row[] = '—';
                    }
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

        $query = WorkSchedule::with('user')
            ->whereBetween('date', [$from, $to])
            ->whereNotNull('user_id');

        $this->applyVisibleUsersFilter($query);

        if ($subdivisionId) {
            $subdivision = Subdivision::find($subdivisionId);
            if ($subdivision) {
                $userIds = $subdivision->allUsers()->pluck('id')->toArray();
                $query->whereIn('user_id', $userIds);
            }
        }

        $schedules = $query->get();

        $tagColors = [];
        if (\Illuminate\Support\Facades\Schema::hasTable('schedule_tags')) {
            $tagColors = ScheduleTag::all()->pluck('color', 'shift_type')->toArray();
        }

        $events = $schedules->map(function ($s) use ($tagColors) {
            $title = ($s->user?->name ?? '') . ' ' . ($s->user?->surname ?? '');
            if ($s->shift_start) {
                $title .= ' ' . substr($s->shift_start, 0, 5);
                if ($s->shift_end) $title .= '-' . substr($s->shift_end, 0, 5);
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

        $query = WorkSchedule::with('user.subdivision')
            ->whereDate('date', $date)
            ->whereNotNull('user_id');

        $this->applyVisibleUsersFilter($query);

        if ($subdivisionId) {
            $subdivision = Subdivision::find($subdivisionId);
            if ($subdivision) {
                $userIds = $subdivision->allUsers()->pluck('id')->toArray();
                $query->whereIn('user_id', $userIds);
            }
        }

        $schedules = $query->get();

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
                'subdivision' => $s->user?->subdivision?->name ?? null,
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
        ]);

        $visibleIds = $this->getVisibleUserIds();
        if ($visibleIds !== null && !in_array((int)$request->user_id, $visibleIds)) {
            return response()->json(['success' => false, 'message' => 'Нет доступа к этому сотруднику'], 403);
        }

        $tag = ScheduleTag::where('shift_type', $request->shift_type)->first();

        $schedule = WorkSchedule::updateOrCreate(
            ['user_id' => $request->user_id, 'date' => $request->date],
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
        ]);

        $visibleIds = $this->getVisibleUserIds();
        if ($visibleIds !== null && !in_array((int)$request->user_id, $visibleIds)) {
            return response()->json(['success' => false, 'message' => 'Нет доступа'], 403);
        }

        WorkSchedule::where('user_id', $request->user_id)
            ->whereDate('date', $request->date)
            ->where('source', 'manual')
            ->delete();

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
}
