<?php

namespace App\Repositories;

use App\Models\Task;
use App\Traits\SubdivisionAccess;
use Illuminate\Database\Eloquent\Collection;
use Carbon\Carbon;

class TaskRepository
{
    use SubdivisionAccess;

    /**
     * Fetch tasks for analytics with applied filters.
     *
     * @param  array  $filters [from, to, employee_id, department_id, visible_user_ids]
     * @return Collection|Task[]
     */
    public function getTasksForAnalytics(array $filters): Collection
    {
        if (array_key_exists('restrict_department_ids', $filters) && $filters['restrict_department_ids'] === []) {
            return collect();
        }

        $query = Task::query()
            ->with(['responsible', 'departments'])
            ->whereNotNull('responsible_id');

        if (! empty($filters['visible_user_ids'])) {
            $query->whereIn('responsible_id', $filters['visible_user_ids']);
        }

        if (! empty($filters['employee_id'])) {
            $query->where('responsible_id', $filters['employee_id']);
        }

        if (! empty($filters['department_id'])) {
            $query->whereHas('departments', function ($q) use ($filters) {
                $q->where('departments.id', $filters['department_id']);
            });
        }

        if (! empty($filters['restrict_department_ids'])) {
            $ids = $filters['restrict_department_ids'];
            $query->whereHas('departments', function ($q) use ($ids) {
                $q->whereIn('departments.id', $ids);
            });
        }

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
