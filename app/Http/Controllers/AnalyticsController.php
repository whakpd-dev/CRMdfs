<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

use App\Services\AnalyticsService;

class AnalyticsController extends Controller
{
    public function __construct(private AnalyticsService $analytics) {}

    /**
     * Display the Analytics overview page.
     *
     * @return \Illuminate\Contracts\View\View
     */
    public function index()
    {
        $employees = \App\Models\User::orderBy('surname')->orderBy('name')->get(['id', 'surname', 'name']);
        $departments = \App\Models\Department::orderBy('name')->get(['id', 'name']);
        return view('analytics.index', compact('employees', 'departments'));
    }

    /**
     * Return analytics table HTML fragment and chart data for AJAX.
     */
    public function data(Request $request)
    {
        $filters = $request->only(['from', 'to', 'employee_id', 'department_id']);
        $data = $this->analytics->getMetrics($filters);
        $html = view('components.analytics.table', $data)->render();
        $totals = $data['totals'];
        $chart = [
            'labels' => [
                'В срок',
                'Просроч. до 1 дня',
                'Просроч. > 1 дня',
                'Открытые без проср.',
                'Открытые с проср.'
            ],
            'values' => [
                $totals['on_time_pct'],
                $totals['overdue1_pct'],
                $totals['overdue_gt1_pct'],
                $totals['open_ok_pct'],
                $totals['open_overdue_pct'],
            ],
        ];
        return response()->json(compact('html', 'chart'));
    }
}
