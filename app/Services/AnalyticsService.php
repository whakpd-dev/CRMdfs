<?php

namespace App\Services;

use App\Repositories\TaskRepository;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class AnalyticsService
{
    public function __construct(private TaskRepository $tasks) {}

    /**
     * Return analytics metrics array for table rendering.
     *
     * @param  array  $filters
     * @return array{rows: array<int,array<string,mixed>>, totals: array<string,mixed>}
     */
    public function getMetrics(array $filters): array
    {
        $tasks = $this->tasks->getTasksForAnalytics($filters);

        // Period filter applies only to completed tasks block.
        $periodFrom = !empty($filters['from']) ? Carbon::createFromFormat('Y-m', $filters['from'])->startOfMonth() : null;
        $periodTo   = !empty($filters['to'])   ? Carbon::createFromFormat('Y-m', $filters['to'])->endOfMonth()   : null;

        $grouped = $tasks->groupBy('responsible_id');
        $rows = [];
        $totals = $this->emptyMetricsRow('ИТОГО');

        foreach ($grouped as $userId => $userTasks) {
            $user = $userTasks->first()->responsible;
            $label = trim($user->name . ' ' . $user->surname . ' ' . $user->position);
            $row = $this->calculateRow($label, $userTasks, $periodFrom, $periodTo);
            $this->accumulateTotals($totals, $row);
            $rows[] = $row;
        }

        // Calculate total percentages after totals aggregated
        $this->recalculatePercentages($totals);

        return compact('rows', 'totals');
    }

    private function calculateRow(string $label, Collection $tasks, ?Carbon $from, ?Carbon $to): array
    {
        $row = $this->emptyMetricsRow($label);
        $row['total'] = $tasks->count();

        foreach ($tasks as $task) {
            $completionDate = $task->completion_date;
            $completedAt = $task->completed_at;
            $now = Carbon::now();
            $status = $task->status;

            // Completed block – only archived tasks (status completed)
            if ($status === 'completed') {
                // Skip if outside period filter
                if ($from && $to && (!$completedAt || $completedAt->lt($from) || $completedAt->gt($to))) {
                    // outside selected period
                } else {
                    $diffSeconds = $completedAt?->diffInSeconds($completionDate, false) ?? 0;
                    if ($diffSeconds >= 0) {
                        $row['on_time_qty']++;
                    } elseif ($diffSeconds > -86400) { // less than 1 day overdue
                        $row['overdue1_qty']++;
                    } else {
                        $row['overdue_gt1_qty']++;
                    }
                }
            } else { // Open tasks
                $targetTime = $completedAt ?? $now;
                $diffSeconds = $targetTime->diffInSeconds($completionDate, false);
                if ($diffSeconds >= 0) {
                    $row['open_ok_qty']++;
                } else {
                    $row['open_overdue_qty']++;
                }
            }
        }

        $this->recalculatePercentages($row);
        return $row;
    }

    private function recalculatePercentages(array &$row): void
    {
        $total = $row['total'] ?: 1; // prevent /0
        $row['on_time_pct'] = round($row['on_time_qty'] / $total * 100);
        $row['overdue1_pct'] = round($row['overdue1_qty'] / $total * 100);
        $row['overdue_gt1_pct'] = round($row['overdue_gt1_qty'] / $total * 100);
        $row['open_ok_pct'] = round($row['open_ok_qty'] / $total * 100);
        $row['open_overdue_pct'] = round($row['open_overdue_qty'] / $total * 100);
    }

    private function accumulateTotals(array &$totals, array $row): void
    {
        foreach ($totals as $key => $value) {
            if ($key === 'assignee') {
                continue;
            }
            if (str_ends_with($key, '_qty') || $key === 'total') {
                $totals[$key] += $row[$key];
            }
        }
    }

    private function emptyMetricsRow(string $label): array
    {
        return [
            'assignee' => $label,
            'total' => 0,
            'on_time_qty' => 0,
            'on_time_pct' => 0,
            'overdue1_qty' => 0,
            'overdue1_pct' => 0,
            'overdue_gt1_qty' => 0,
            'overdue_gt1_pct' => 0,
            'open_ok_qty' => 0,
            'open_ok_pct' => 0,
            'open_overdue_qty' => 0,
            'open_overdue_pct' => 0,
        ];
    }
}
