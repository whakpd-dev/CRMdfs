<?php
namespace App\Http\Controllers;

use App\Models\Holiday;
use App\Models\Task;
use App\Models\User;
use App\Services\BirthdayVisibilityService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class EventController extends Controller
{
    public function __construct(
        private readonly BirthdayVisibilityService $birthdayVisibility
    ) {
        $this->middleware('auth');
    }

    public function dashboardWidget(): JsonResponse
    {
        $today = Carbon::today();
        $weekAhead = $today->copy()->addDays(7);

        $currentUser = auth()->user();
        $visibleUserIds = $this->birthdayVisibility->getVisibleUserIds($currentUser);

        $baseQuery = User::whereNotNull('birth_date')
            ->whereIn('id', $visibleUserIds);

        $todayBirthdays = (clone $baseQuery)
            ->whereMonth('birth_date', $today->month)
            ->whereDay('birth_date', $today->day)
            ->get(['id', 'name', 'surname', 'birth_date', 'position']);

        $upcomingBirthdays = (clone $baseQuery)
            ->where(function ($q) use ($today, $weekAhead) {
                for ($d = $today->copy()->addDay(); $d->lte($weekAhead); $d->addDay()) {
                    $q->orWhere(function ($q2) use ($d) {
                        $q2->whereMonth('birth_date', $d->month)->whereDay('birth_date', $d->day);
                    });
                }
            })
            ->get(['id', 'name', 'surname', 'birth_date', 'position'])
            ->sortBy(function ($user) use ($today) {
                $date = Carbon::parse($user->birth_date)->year($today->year);
                if ($date->lt($today)) {
                    $date->addYear();
                }

                return $date->timestamp;
            })
            ->values();

        $workAnniversaries = User::whereNotNull('date_of_entry')
            ->whereMonth('date_of_entry', $today->month)
            ->whereDay('date_of_entry', $today->day)
            ->where('date_of_entry', '<', $today)
            ->whereIn('id', $visibleUserIds)
            ->get(['id', 'name', 'surname', 'date_of_entry', 'position']);

        $todayHoliday = Holiday::whereMonth('date', $today->month)
            ->whereDay('date', $today->day)
            ->first();

        $tasksQuery = Task::query()
            ->with(['labels:id,name,color', 'departments:id,name'])
            ->whereDoesntHave('schedule')
            ->whereNotNull('completion_date')
            ->whereBetween('completion_date', [$today->copy()->startOfDay(), $weekAhead->copy()->endOfDay()])
            ->where('status', '!=', 'completed')
            ->where(function ($q) use ($currentUser) {
                $userId = $currentUser->id;
                $q->where('user_id', $userId)
                    ->orWhere('responsible_id', $userId)
                    ->orWhereHas('responsibles', fn ($rq) => $rq->where('users.id', $userId))
                    ->orWhereHas('observers', fn ($oq) => $oq->where('users.id', $userId));
            })
            ->orderBy('completion_date');

        $upcomingTasks = $tasksQuery->limit(20)->get()->map(fn (Task $task) => [
            'id' => $task->id,
            'display_number' => $task->display_number,
            'title' => $task->title,
            'completion_date' => $task->completion_date?->toDateTimeString(),
            'url' => route('index', ['task_id' => $task->id]),
            'labels' => $task->labels->map(fn ($label) => [
                'name' => $label->name,
                'color' => $label->color,
            ])->values(),
        ]);

        return response()->json([
            'today_birthdays' => $todayBirthdays,
            'upcoming_birthdays' => $upcomingBirthdays,
            'work_anniversaries' => $workAnniversaries->map(function ($u) use ($today) {
                $u->years = $today->diffInYears(Carbon::parse($u->date_of_entry));
                return $u;
            }),
            'holiday' => $todayHoliday,
            'upcoming_tasks' => $upcomingTasks,
        ]);
    }

}
