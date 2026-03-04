<?php
namespace App\Http\Controllers;

use App\Models\WorkSchedule;
use App\Models\Subdivision;
use Carbon\Carbon;
use Illuminate\Http\Request;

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

        $schedules = $query->orderBy('date')->orderBy('user_id')->get();

        $dates = [];
        $cursor = $from->copy();
        while ($cursor->lte($to)) {
            $dates[] = $cursor->copy();
            $cursor->addDay();
        }

        $users = $schedules->pluck('user')->unique('id')->filter()->values();
        $subdivisions = Subdivision::ordered()->get();

        return view('schedule.index', compact('schedules', 'dates', 'users', 'from', 'to', 'subdivisions', 'subdivisionId'));
    }
}
