<?php
namespace App\Http\Controllers;

use App\Models\Holiday;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class EventController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function dashboardWidget(): JsonResponse
    {
        $today = Carbon::today();
        $weekAhead = $today->copy()->addDays(7);

        $todayBirthdays = User::whereNotNull('birth_date')
            ->whereMonth('birth_date', $today->month)
            ->whereDay('birth_date', $today->day)
            ->get(['id', 'name', 'surname', 'birth_date']);

        $upcomingBirthdays = User::whereNotNull('birth_date')
            ->where(function ($q) use ($today, $weekAhead) {
                for ($d = $today->copy()->addDay(); $d->lte($weekAhead); $d->addDay()) {
                    $q->orWhere(function ($q2) use ($d) {
                        $q2->whereMonth('birth_date', $d->month)->whereDay('birth_date', $d->day);
                    });
                }
            })
            ->get(['id', 'name', 'surname', 'birth_date']);

        $workAnniversaries = User::whereNotNull('date_of_entry')
            ->whereMonth('date_of_entry', $today->month)
            ->whereDay('date_of_entry', $today->day)
            ->where('date_of_entry', '<', $today)
            ->get(['id', 'name', 'surname', 'date_of_entry']);

        $todayHoliday = Holiday::whereMonth('date', $today->month)
            ->whereDay('date', $today->day)
            ->first();

        return response()->json([
            'today_birthdays' => $todayBirthdays,
            'upcoming_birthdays' => $upcomingBirthdays,
            'work_anniversaries' => $workAnniversaries->map(function ($u) use ($today) {
                $u->years = $today->diffInYears(Carbon::parse($u->date_of_entry));
                return $u;
            }),
            'holiday' => $todayHoliday,
        ]);
    }
}
