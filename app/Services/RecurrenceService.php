<?php

namespace App\Services;

use App\Models\Schedule;
use App\Models\Task;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class RecurrenceService
{
    /**
     * Compute due occurrences (scheduled_for datetimes, UTC) up to now, respecting mode.
     *
     * @param Schedule $schedule
     * @param bool $latestOnly Generate only the latest due, not all catch-up
     * @param int $cap Safety cap for maximum occurrences to return
     * @return Carbon[] array of Carbon instances in UTC (ascending)
     */
    public function computeDueOccurrences(Schedule $schedule, bool $latestOnly = false, int $cap = 100): array
    {
        $tz = $schedule->timezone ?: config('app.timezone');
        $nowTz = CarbonImmutable::now($tz);

        $mode = $schedule->mode ?: 'every_n_days';
        $occurrences = [];

        switch ($mode) {
            case 'on_specific_dates':
                // schedule_dates.run_at stored in UTC; compare to now in UTC
                $nowUtc = CarbonImmutable::now('UTC');
                $dates = $schedule->scheduleDates()->where('selected', true)->orderBy('run_at')->get();
                foreach ($dates as $date) {
                    if ($date->run_at instanceof Carbon) {
                        $runAtUtc = $date->run_at->copy()->setTimezone('UTC');
                    } else {
                        $runAtUtc = CarbonImmutable::parse($date->run_at, 'UTC');
                    }
                    if ($runAtUtc->lessThanOrEqualTo($nowUtc)) {
                        $occurrences[] = Carbon::parse($runAtUtc)->utc();
                        if ($latestOnly) {
                            // continue collecting to get the last; will slice later
                        }
                        if (count($occurrences) >= $cap && !$latestOnly) break;
                    }
                }
                break;

            case 'on_month_days':
                $monthDays = (array) ($schedule->month_days ?? []);
                sort($monthDays);
                $time = $schedule->time ?: config('scheduling.default_time', '14:00');

                // Determine baseline: last generated scheduled_for (in schedule tz), else template created_at
                $last = $this->latestScheduledFor($schedule);
                $baseline = $last ? CarbonImmutable::parse($last)->setTimezone($tz) : $schedule->task->created_at->copy()->setTimezone($tz);

                // From month of baseline up to current month, enumerate each configured day
                $cursor = $baseline->startOfMonth();
                $endMonth = $nowTz->endOfMonth();

                while ($cursor->lessThanOrEqualTo($endMonth)) {
                    foreach ($monthDays as $day) {
                        $dayExists = $this->dayExistsInMonth($cursor->year, $cursor->month, $day);
                        if (!$dayExists) continue;
                        $runAtTz = CarbonImmutable::create($cursor->year, $cursor->month, $day, (int) substr($time,0,2), (int) substr($time,3,2), 0, $tz);
                        if ($runAtTz->lessThanOrEqualTo($nowTz) && $runAtTz->greaterThan($baseline)) {
                            $occurrences[] = Carbon::parse($runAtTz)->utc();
                            if (count($occurrences) >= $cap && !$latestOnly) break 2;
                        }
                    }
                    $cursor = $cursor->addMonth();
                }
                break;

            case 'every_n_days':
            default:
                $cycle = max((int) $schedule->cycle, 0);
                if ($cycle < 1) {
                    // nothing to do for invalid cycle
                    return [];
                }

                // Baseline: last scheduled_for (in tz) or template created_at (in tz)
                $last = $this->latestScheduledFor($schedule);
                $baseline = $last ? CarbonImmutable::parse($last)->setTimezone($tz) : $schedule->task->created_at->copy()->setTimezone($tz);

                // Keep the original time-of-day from baseline
                $timeOfDay = [$baseline->hour, $baseline->minute, $baseline->second];

                $next = $baseline->addDays($cycle)->setTime($timeOfDay[0], $timeOfDay[1], $timeOfDay[2]);
                while ($next->lessThanOrEqualTo($nowTz)) {
                    $occurrences[] = Carbon::parse($next)->utc();
                    if ($latestOnly) {
                        // move to next and continue; we'll return only last occurrence later
                    }
                    if (count($occurrences) >= $cap && !$latestOnly) break;
                    $next = $next->addDays($cycle);
                }
                break;
        }

        // If latestOnly requested, keep only the last occurrence
        if ($latestOnly && count($occurrences) > 1) {
            $occurrences = [end($occurrences)];
        }

        // Ensure ascending order
        usort($occurrences, function ($a, $b) {
            return $a->getTimestamp() <=> $b->getTimestamp();
        });

        return $occurrences;
    }

    /**
     * Actually generate tasks for given occurrences (UTC datetimes), idempotent.
     *
     * @return int Number of tasks created
     */
    public function generateTasksFor(Schedule $schedule, array $occurrences): int
    {
        $created = 0;
        $template = $schedule->task;

        foreach ($occurrences as $occurrenceUtc) {
            // Application-level dedupe before attempting create
            $exists = Task::where('schedule_id', $schedule->id)
                ->where('scheduled_for', $occurrenceUtc->copy()->setTimezone('UTC'))
                ->exists();
            if ($exists) {
                continue;
            }

            DB::beginTransaction();
            try {
                $newTask = $template->replicate();
                $newTask->status = 'created';
                $newTask->schedule_id = $schedule->id;
                $newTask->is_reviewed = false;
                $newTask->reviewer_id = null;
                $newTask->completed_at = null;
                $newTask->finished_at = null;
                $newTask->rejected_at = null;
                $newTask->waiting_after_resolution_at = null;
                $newTask->scheduled_for = $occurrenceUtc->copy()->setTimezone('UTC');
                $newTask->save();

                // Departments sync by IDs
                $deptIds = $template->departments()->pluck('departments.id')->all();
                if (!empty($deptIds)) {
                    $newTask->departments()->sync($deptIds);
                }

                // Clone subtasks fully per available fields; clear state
                foreach ($template->subtasks as $subtask) {
                    $newTask->subtasks()->create([
                        'title' => $subtask->title,
                        'is_completed' => false,
                    ]);
                }

                DB::commit();
                $created++;
            } catch (\Throwable $e) {
                DB::rollBack();
                // If unique index blocked us, skip; else rethrow
                if (Str::contains(Str::lower($e->getMessage()), ['unique', 'duplicate'])) {
                    continue;
                }
                throw $e;
            }
        }

        return $created;
    }

    private function latestScheduledFor(Schedule $schedule): ?Carbon
    {
        $latest = $schedule->scheduledTasks()
            ->whereNotNull('scheduled_for')
            ->orderByDesc('scheduled_for')
            ->first();
        if ($latest) {
            return $latest->scheduled_for instanceof Carbon ? $latest->scheduled_for : Carbon::parse($latest->scheduled_for, 'UTC');
        }

        // fallback: latest by created_at
        $latestByCreated = $schedule->scheduledTasks()->orderByDesc('created_at')->first();
        return $latestByCreated ? ($latestByCreated->created_at instanceof Carbon ? $latestByCreated->created_at : Carbon::parse($latestByCreated->created_at)) : null;
    }

    private function dayExistsInMonth(int $year, int $month, int $day): bool
    {
        if ($day < 1 || $day > 31) return false;
        $dt = CarbonImmutable::create($year, $month, 1, 0, 0, 0);
        $max = $dt->endOfMonth()->day;
        return $day <= $max;
    }
}
