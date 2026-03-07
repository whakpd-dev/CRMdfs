<?php

namespace App\Services;

use App\Models\Schedule;
use App\Models\Task;
use App\Models\User;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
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

        // Removed debug logging - timezone conversion now working correctly

        $mode = $schedule->mode ?: 'every_n_days';
        $occurrences = [];

        switch ($mode) {
            case 'on_specific_dates':
                // schedule_dates.run_at stored in UTC, but we need to respect schedule timezone for comparison
                $dates = $schedule->scheduleDates()->where('selected', true)->orderBy('run_at')->get();
                foreach ($dates as $date) {
                    // Convert stored UTC time to schedule timezone for comparison
                    if ($date->run_at instanceof Carbon) {
                        // IMPORTANT: Laravel auto-casts to app timezone, but we stored as UTC
                        // We need to reinterpret the time value as if it was UTC
                        $timeString = $date->run_at->format('Y-m-d H:i:s');
                        $runAtUtc = CarbonImmutable::createFromFormat('Y-m-d H:i:s', $timeString, 'UTC');
                        $runAtTz = $runAtUtc->setTimezone($tz);
                    } else {
                        // Fallback for string values
                        $runAtUtc = CarbonImmutable::parse($date->run_at . ' UTC');
                        $runAtTz = $runAtUtc->setTimezone($tz);
                    }

                    // Compare in schedule timezone
                    if ($runAtTz->lessThanOrEqualTo($nowTz)) {
                        // Store as UTC for consistency
                        $occurrenceUtc = Carbon::parse($runAtTz)->utc();
                        $occurrences[] = $occurrenceUtc;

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
                        $runAtTz = CarbonImmutable::create($cursor->year, $cursor->month, $day, (int) substr($time, 0, 2), (int) substr($time, 3, 2), 0, $tz);
                        if ($runAtTz->lessThanOrEqualTo($nowTz) && $runAtTz->greaterThan($baseline)) {
                            $occurrences[] = Carbon::parse($runAtTz)->utc();
                            if (count($occurrences) >= $cap && !$latestOnly) break 2;
                        }
                    }
                    $cursor = $cursor->addMonth();
                }
                break;

            case 'from_1c_schedule':
                $last = $this->latestScheduledFor($schedule);
                $baseline = $last ? CarbonImmutable::parse($last)->setTimezone($tz) : $schedule->task->created_at->copy()->setTimezone($tz);
                $time = $schedule->time ?: config('scheduling.default_time', '09:00');
                $hour = (int) substr($time, 0, 2);
                $minute = (int) substr($time, 3, 2);

                $workDays = \App\Models\WorkSchedule::where('date', '>', $baseline->toDateString())
                    ->where('date', '<=', $nowTz->toDateString())
                    ->whereNotNull('user_id')
                    ->where('shift_type', '!=', 'day_off')
                    ->orderBy('date')
                    ->get()
                    ->unique('date');

                foreach ($workDays as $wd) {
                    $runAtTz = CarbonImmutable::parse($wd->date->format('Y-m-d') . " {$hour}:{$minute}:00", $tz);
                    if ($runAtTz->lessThanOrEqualTo($nowTz) && $runAtTz->greaterThan($baseline)) {
                        $occurrences[] = Carbon::parse($runAtTz)->utc();
                        if (count($occurrences) >= $cap && !$latestOnly) break;
                    }
                }
                break;

            case 'every_n_days':
            default:
                $cycle = max((int) $schedule->cycle, 0);
                if ($cycle < 1) {
                    // nothing to do for invalid cycle
                    return [];
                }

                // Use schedule.time if available, otherwise default time
                $time = $schedule->time ?: config('scheduling.default_time', '09:00');
                $hour = (int) substr($time, 0, 2);
                $minute = (int) substr($time, 3, 2);

                // Baseline: last scheduled_for (in tz) or template created_at (in tz)
                $last = $this->latestScheduledFor($schedule);
                $baseline = $last ? CarbonImmutable::parse($last)->setTimezone($tz) : $schedule->task->created_at->copy()->setTimezone($tz);

                // Start from the day after baseline, with the scheduled time in the schedule's timezone
                $next = $baseline->addDays($cycle)->setTime($hour, $minute, 0);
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
                $newTask->is_template = false; // Generated tasks are not templates

                // Auto-assign by position if responsible_position is set and responsible_id is empty
                if ($template->responsible_position && !$template->responsible_id) {
                    $deptIds = $template->departments()->pluck('departments.id')->all();
                    $userByPosition = User::where('position', $template->responsible_position)
                        ->when(!empty($deptIds), function ($q) use ($deptIds) {
                            $q->whereHas('departments', fn($q2) => $q2->whereIn('department_id', $deptIds));
                        })
                        ->first();
                    if ($userByPosition) {
                        $newTask->responsible_id = $userByPosition->id;
                    }
                }

                // For 1C schedule mode, determine responsible from work schedule
                if ($schedule->mode === 'from_1c_schedule') {
                    $tz = $schedule->timezone ?: config('app.timezone');
                    $scheduledDate = $occurrenceUtc->copy()->setTimezone($tz)->format('Y-m-d');
                    $workEntry = \App\Models\WorkSchedule::where('date', $scheduledDate)
                        ->whereNotNull('user_id')
                        ->first();
                    if ($workEntry) {
                        $newTask->responsible_id = $workEntry->user_id;
                    }
                }

                // Set completion_date if days_to_complete is specified
                if ($schedule->days_to_complete !== null) {
                    $tz = $schedule->timezone ?: config('app.timezone');

                    // Extract time from template's completion_date, or default to 18:00
                    $hour = 18;
                    $minute = 0;
                    if ($template->completion_date) {
                        $templateCompletionTz = Carbon::parse($template->completion_date)->setTimezone($tz);
                        $hour = $templateCompletionTz->hour;
                        $minute = $templateCompletionTz->minute;
                    }

                    // Log::info($tz);
                    // Log::info($hour);
                    // Log::info($minute);

                    // When days_to_complete is 0, set completion_date equal to scheduled_for with template's time
                    if ($schedule->days_to_complete === 0) {
                        $completionDate = $occurrenceUtc->copy()
                            ->setTimezone($tz)
                            ->setTime($hour, $minute, 0);
                    } else {
                        $completionDate = $occurrenceUtc->copy()
                            ->setTimezone($tz)
                            ->addDays($schedule->days_to_complete)
                            ->setTime($hour, $minute, 0);
                    }

                    // Log::info($completionDate);
                    $newTask->completion_date = $completionDate;
                }

                $newTask->save();

                // Departments sync by IDs
                $deptIds = $template->departments()->pluck('departments.id')->all();
                if (!empty($deptIds)) {
                    $newTask->departments()->sync($deptIds);
                }

                // Sync responsibles from template
                $responsibleIds = $template->responsibles()->pluck('users.id')->all();
                if (!empty($responsibleIds)) {
                    $newTask->responsibles()->sync($responsibleIds);
                }

                // Clone subtasks fully per available fields; clear state
                foreach ($template->subtasks as $subtask) {
                    $newTask->subtasks()->create([
                        'title' => $subtask->title,
                        'is_completed' => false,
                        'requires_media_confirmation' => $subtask->requires_media_confirmation ?? false,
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
