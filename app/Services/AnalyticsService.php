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


        $grouped = $tasks->groupBy('responsible_id');
        $rows = [];
        $totals = $this->emptyMetricsRow('ИТОГО');

        foreach ($grouped as $userId => $userTasks) {
            $user = $userTasks->first()->responsible;
            $label = $user
                ? trim($user->name . ' ' . $user->surname . ' ' . $user->position)
                : 'Неизвестный сотрудник';
            $row = $this->calculateRow($label, $userTasks);
            $this->accumulateTotals($totals, $row);
            $rows[] = $row;
        }

        // Calculate total percentages after totals aggregated
        $this->recalculatePercentages($totals);

        return compact('rows', 'totals');
    }

    private function calculateRow(string $label, Collection $tasks): array
    {
        $row = $this->emptyMetricsRow($label);
        $row['total'] = $tasks->count();

        foreach ($tasks as $task) {
            $completionDate = $task->completion_date;
            $completedAt = $task->completed_at;
            $now = Carbon::now();
            $status = $task->status;
            $wasRejected = (bool) $task->rejected_at;

            // Completed tasks that were previously rejected count as 'rejected' only
            if ($status === 'completed' && $wasRejected) {
                $row['rejected_qty']++;
                continue;
            }

            // Additional categorical counters
            if ($status === 'rejected') {
                $row['rejected_qty']++;
            }
            if ($status === 'waiting_after_resolution') {
                $row['waiting_after_resolution_qty']++;
            }

            // Completed block – only archived tasks (status completed)
            if ($status === 'completed') {
                // Priority 1: Use completion_status if available (user-selected)
                if ($task->completion_status) {
                    switch ($task->completion_status) {
                        case 'В срок':
                            $row['on_time_qty']++;
                            break;
                        case 'Просроч. до 1 дня':
                            $row['overdue1_qty']++;
                            break;
                        case 'Просроч. > 1 дня':
                            $row['overdue_gt1_qty']++;
                            break;
                    }
                } else {
                    // Priority 2: Fallback to computed status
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
        $row['rejected_pct'] = round($row['rejected_qty'] / $total * 100);
        $row['waiting_after_resolution_pct'] = round($row['waiting_after_resolution_qty'] / $total * 100);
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
            'rejected_qty' => 0,
            'rejected_pct' => 0,
            'waiting_after_resolution_qty' => 0,
            'waiting_after_resolution_pct' => 0,
        ];
    }
}
