<?php

namespace App\Repositories;

use App\Models\Task;
use Illuminate\Database\Eloquent\Collection;
use Carbon\Carbon; // added for date filtering

class TaskRepository
{
    /**
     * Fetch tasks for analytics with applied filters.
     *
     * @param  array  $filters [from, to, employee_id, department_id]
     * @return Collection|Task[]
     */
    public function getTasksForAnalytics(array $filters): Collection
    {
        $query = Task::query()
            ->with(['responsible', 'departments'])
            ->whereNotNull('responsible_id');

        // Employee filter
        if (!empty($filters['employee_id'])) {
            $query->where('responsible_id', $filters['employee_id']);
        }

        // Department filter – via task's many-to-many departments
        if (!empty($filters['department_id'])) {
            $query->whereHas('departments', function ($q) use ($filters) {
                $q->where('departments.id', $filters['department_id']);
            });
        }

        // Period filter: include open tasks unconditionally and completed tasks within selected month range
        $from = !empty($filters['from']) ? Carbon::createFromFormat('Y-m', $filters['from'])->startOfMonth() : null;
        $to   = !empty($filters['to'])   ? Carbon::createFromFormat('Y-m', $filters['to'])->endOfMonth()   : null;

        if ($from && $to) {
            $query->where(function ($q) use ($from, $to) {
                $q->where('status', '!=', 'completed')
                   ->orWhereBetween('completed_at', [$from, $to]);
            });
        }

        return $query->get();
    }
}
