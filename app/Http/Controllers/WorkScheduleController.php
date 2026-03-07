<?php
namespace App\Http\Controllers;

use App\Models\WorkSchedule;
use App\Models\Subdivision;
use App\Models\ScheduleTag;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class WorkScheduleController extends Controller
{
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

        $users = $schedules->pluck('user')->unique('id')->filter()->values();

        // Sort users
        if ($sortBy === 'subdivision') {
            $users = $users->sortBy(function ($user) use ($sortDir) {
                return $user->subdivision?->name ?? 'zzz';
            }, SORT_STRING, $sortDir === 'desc');
        } else {
            $users = $users->sortBy(function ($user) {
                return $user->name . ' ' . $user->surname;
            }, SORT_STRING, $sortDir === 'desc');
        }

        // Calculate hours per user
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

        $subdivisions = Subdivision::ordered()->get();

        // Load schedule tags
        $scheduleTags = [];
        if (\Illuminate\Support\Facades\Schema::hasTable('schedule_tags')) {
            $scheduleTags = ScheduleTag::all()->keyBy('shift_type');
        }

        return view('schedule.index', compact(
            'schedules', 'dates', 'users', 'from', 'to',
            'subdivisions', 'subdivisionId', 'sortBy', 'sortDir',
            'userHours', 'scheduleTags', 'view'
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

        $users = $schedules->pluck('user')->unique('id')->filter()->values()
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
        $from = $request->input('from', now()->startOfMonth()->format('Y-m-d'));
        $to = $request->input('to', now()->endOfMonth()->format('Y-m-d'));
        $subdivisionId = $request->input('subdivision_id');

        $query = WorkSchedule::with('user')
            ->whereBetween('date', [$from, $to])
            ->whereNotNull('user_id');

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
}
