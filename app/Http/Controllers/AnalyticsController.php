<?php

namespace App\Http\Controllers;

use App\Traits\SubdivisionAccess;
use Illuminate\Http\Request;

use App\Services\AnalyticsService;

class AnalyticsController extends Controller
{
    use SubdivisionAccess;

    public function __construct(private AnalyticsService $analytics) {}

    public function index()
    {
        if ($this->isAdmin() || $this->hasGlobalTaskAndAnalyticsScope()) {
            $employees = \App\Models\User::orderBy('surname')->orderBy('name')->get(['id', 'surname', 'name']);
            $departments = \App\Models\Department::orderBy('name')->get(['id', 'name']);
        } else {
            $coIds = $this->getCoBoardUserIds();
            $employees = \App\Models\User::whereIn('id', $coIds)->orderBy('surname')->orderBy('name')->get(['id', 'surname', 'name']);
            $allowedDeptIds = $this->getAllowedBoardDepartmentIds();
            if ($allowedDeptIds === []) {
                $departments = collect();
            } else {
                $departments = \App\Models\Department::whereIn('id', $allowedDeptIds)->orderBy('name')->get(['id', 'name']);
            }
        }

        return view('analytics.index', compact('employees', 'departments'));
    }

    /**
     * Return analytics table HTML fragment and chart data for AJAX.
     */
    public function data(Request $request)
    {
        $filters = $request->only(['from', 'to', 'employee_id', 'department_id']);

        if ($this->isAdmin() || $this->hasGlobalTaskAndAnalyticsScope()) {
            // без ограничений
        } else {
            $filters['visible_user_ids'] = $this->getCoBoardUserIds();
            $allowedDeptIds = $this->getAllowedBoardDepartmentIds();
            if ($allowedDeptIds === []) {
                $filters['restrict_department_ids'] = [];
            } else {
                $filters['restrict_department_ids'] = $allowedDeptIds;
                if (! empty($filters['department_id'])
                    && ! in_array((int) $filters['department_id'], $allowedDeptIds, true)) {
                    $filters['department_id'] = null;
                }
            }
        }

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

        // Bar chart: tasks per employee
        $barChart = [
            'labels' => array_map(fn($r) => $r['assignee'], $data['rows']),
            'on_time' => array_map(fn($r) => $r['on_time_qty'], $data['rows']),
            'overdue' => array_map(fn($r) => $r['overdue1_qty'] + $r['overdue_gt1_qty'], $data['rows']),
            'open' => array_map(fn($r) => $r['open_ok_qty'] + $r['open_overdue_qty'], $data['rows']),
        ];

        // Summary metrics
        $metrics = [
            'total' => $totals['total'],
            'completed' => $totals['on_time_qty'] + $totals['overdue1_qty'] + $totals['overdue_gt1_qty'],
            'overdue' => $totals['open_overdue_qty'],
            'completion_pct' => $totals['total'] > 0
                ? round(($totals['on_time_qty'] + $totals['overdue1_qty'] + $totals['overdue_gt1_qty']) / $totals['total'] * 100)
                : 0,
        ];

        return response()->json(compact('html', 'chart', 'barChart', 'metrics'));
    }
}
