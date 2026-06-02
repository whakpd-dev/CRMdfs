<?php

namespace App\Services;

use App\Models\Schedule;
use App\Models\Subdivision;
use App\Models\Task;
use App\Models\User;
use App\Models\WorkSchedule;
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
     * @param  bool  $latestOnly  Generate only the latest due, not all catch-up
     * @param  int  $cap  Safety cap for maximum occurrences to return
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
                        $runAtUtc = CarbonImmutable::parse($date->run_at.' UTC');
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
                        if (count($occurrences) >= $cap && ! $latestOnly) {
                            break;
                        }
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
                        if (! $dayExists) {
                            continue;
                        }
                        $runAtTz = CarbonImmutable::create($cursor->year, $cursor->month, $day, (int) substr($time, 0, 2), (int) substr($time, 3, 2), 0, $tz);
                        if ($runAtTz->lessThanOrEqualTo($nowTz) && $runAtTz->greaterThan($baseline)) {
                            $occurrences[] = Carbon::parse($runAtTz)->utc();
                            if (count($occurrences) >= $cap && ! $latestOnly) {
                                break 2;
                            }
                        }
                    }
                    $cursor = $cursor->addMonth();
                }
                break;

            case 'from_1c_schedule':
                $last = $this->latestScheduledFor($schedule);
                $baseline = $last
                    ? CarbonImmutable::parse($last)->setTimezone($tz)
                    : $schedule->task->created_at->copy()->setTimezone($tz);
                $time = $schedule->time ?: config('scheduling.default_time', '09:00');
                $hour = (int) substr($time, 0, 2);
                $minute = (int) substr($time, 3, 2);

                $template = $schedule->task;
                $templateResponsibleIds = $this->templateResponsibleUserIds($template);

                // After the last generated instance, only look at later calendar days.
                // For a brand-new template, include the creation day (time check below still applies).
                if ($last) {
                    $query = WorkSchedule::where('date', '>', $baseline->startOfDay()->toDateString());
                } else {
                    $query = WorkSchedule::where('date', '>=', $baseline->startOfDay()->toDateString());
                }

                $query->where('date', '<=', $nowTz->toDateString())
                    ->whereNotNull('user_id')
                    ->where('shift_type', '!=', 'day_off');

                $this->apply1cWorkScheduleScope($query, $template, $templateResponsibleIds);

                $workDays = $query->orderBy('date')->get()->unique('date');

                $weekDaysFilter = $schedule->week_days;
                if (! empty($weekDaysFilter)) {
                    $weekDaysFilter = array_values(array_unique(array_map('intval', (array) $weekDaysFilter)));
                    $workDays = $workDays->filter(function ($wd) use ($weekDaysFilter) {
                        $date = $wd->date;
                        $dow = $date instanceof \Carbon\CarbonInterface
                            ? (int) $date->dayOfWeek
                            : (int) CarbonImmutable::parse((string) $date)->dayOfWeek;

                        return in_array($dow, $weekDaysFilter, true);
                    });
                }

                foreach ($workDays as $wd) {
                    $runAtTz = CarbonImmutable::parse($wd->date->format('Y-m-d')." {$hour}:{$minute}:00", $tz);
                    if ($runAtTz->lessThanOrEqualTo($nowTz) && $runAtTz->greaterThan($baseline)) {
                        $occurrences[] = Carbon::parse($runAtTz)->utc();
                        if (count($occurrences) >= $cap && ! $latestOnly) {
                            break;
                        }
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
                    if (count($occurrences) >= $cap && ! $latestOnly) {
                        break;
                    }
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
        $is1cMode = $schedule->mode === 'from_1c_schedule';
        $position = $template->responsible_position;
        $subdivisionId = $template->responsible_subdivision_id;
        $templateObserverIds = $template->relationLoaded('observers')
            ? $template->observers->pluck('id')->all()
            : $template->observers()->pluck('users.id')->all();

        $templateResponsibleIds = $this->templateResponsibleUserIds($template);

        foreach ($occurrences as $occurrenceUtc) {
            $tz = $schedule->timezone ?: config('app.timezone');
            $scheduledDate = $occurrenceUtc->copy()->setTimezone($tz)->format('Y-m-d');

            if ($is1cMode && ! empty($templateResponsibleIds)) {
                $responsibleUserIds = $this->findWorkingTemplateResponsiblesOnDate(
                    $scheduledDate, $templateResponsibleIds, $subdivisionId
                );
                if (empty($responsibleUserIds)) {
                    Log::warning('Scheduled task skipped (1C): selected responsibles not on work schedule for date', [
                        'schedule_id' => $schedule->id,
                        'task_id' => $template->id,
                        'scheduled_date' => $scheduledDate,
                        'responsible_position' => $position,
                        'responsible_subdivision_id' => $subdivisionId,
                        'template_responsible_ids' => $templateResponsibleIds,
                    ]);

                    continue;
                }
            } elseif ($is1cMode && $position) {
                $responsibleUserIds = $this->findWorkingUsersByPositionOnDate(
                    $scheduledDate, $position, $subdivisionId
                );
                if (empty($responsibleUserIds)) {
                    Log::warning('Scheduled task skipped (1C): no responsible users by position', [
                        'schedule_id' => $schedule->id,
                        'task_id' => $template->id,
                        'scheduled_date' => $scheduledDate,
                        'responsible_position' => $position,
                        'responsible_subdivision_id' => $subdivisionId,
                    ]);

                    continue;
                }
            } elseif ($is1cMode && ! $position && $subdivisionId) {
                $subdivisionIds = $this->getSubdivisionIdsWithDescendants($subdivisionId);
                $wsQuery = WorkSchedule::query()
                    ->where('date', $scheduledDate)
                    ->whereNotNull('user_id')
                    ->where('shift_type', '!=', 'day_off');
                $this->applySubdivisionFilter($wsQuery, $subdivisionIds);
                $workingUserIds = $wsQuery->orderBy('id')
                    ->pluck('user_id')
                    ->unique()
                    ->values()
                    ->all();

                if (! empty($templateResponsibleIds)) {
                    $responsibleUserIds = array_values(array_intersect($workingUserIds, $templateResponsibleIds));
                } else {
                    $responsibleUserIds = ! empty($workingUserIds) ? [$workingUserIds[0]] : [];
                }

                if (empty($responsibleUserIds)) {
                    Log::warning(empty($templateResponsibleIds)
                        ? 'Scheduled task skipped (1C): no work schedule row in subdivision tree'
                        : 'Scheduled task skipped (1C): no template responsibles on work schedule for date (subdivision)', [
                            'schedule_id' => $schedule->id,
                            'task_id' => $template->id,
                            'scheduled_date' => $scheduledDate,
                            'responsible_position' => null,
                            'responsible_subdivision_id' => $subdivisionId,
                            'template_responsible_ids' => $templateResponsibleIds,
                        ]);

                    continue;
                }
            } elseif (! $is1cMode && $position) {
                $responsibleUserIds = $this->findWorkingUsersByPositionOnDate(
                    $scheduledDate, $position, $subdivisionId
                );
                if (! empty($templateResponsibleIds)) {
                    $responsibleUserIds = array_values(array_intersect($responsibleUserIds, $templateResponsibleIds));
                }
                if (empty($responsibleUserIds)) {
                    Log::warning('Scheduled task skipped (month_days): no responsible users by position on work schedule', [
                        'schedule_id' => $schedule->id,
                        'task_id' => $template->id,
                        'scheduled_date' => $scheduledDate,
                        'responsible_position' => $position,
                        'responsible_subdivision_id' => $subdivisionId,
                    ]);

                    continue;
                }
            } else {
                $responsibleUserIds = [null];
            }

            if ($schedule->single_per_branch && count($responsibleUserIds) > 1) {
                $allBranchUserIds = $responsibleUserIds;
                $responsibleUserIds = [$responsibleUserIds[0]];
            } else {
                $allBranchUserIds = null;
            }

            foreach ($responsibleUserIds as $userId) {
                $dedupeQuery = Task::where('schedule_id', $schedule->id)
                    ->where('scheduled_for', $occurrenceUtc->copy()->setTimezone('UTC'));
                if ($allBranchUserIds !== null) {
                    // single_per_branch: one task per branch per day regardless of user
                } elseif ($userId !== null) {
                    $dedupeQuery->where('responsible_id', $userId);
                }
                if ($dedupeQuery->exists()) {
                    continue;
                }

                DB::beginTransaction();
                try {
                    $newTask = $template->replicate();
                    $newTask->task_number = null;
                    $newTask->status = 'created';
                    $newTask->schedule_id = $schedule->id;
                    $newTask->is_reviewed = false;
                    $newTask->reviewer_id = null;
                    $newTask->completed_at = null;
                    $newTask->finished_at = null;
                    $newTask->rejected_at = null;
                    $newTask->waiting_after_resolution_at = null;
                    $newTask->scheduled_for = $occurrenceUtc->copy()->setTimezone('UTC');
                    $newTask->is_template = false;

                    if ($userId !== null) {
                        $newTask->responsible_id = $userId;
                    } elseif ($template->responsible_position && ! $template->responsible_id && ! $is1cMode) {
                        $deptIds = $template->departments()->pluck('departments.id')->all();
                        $userByPosition = User::where('position', $template->responsible_position)
                            ->whereNull('deleted_at')
                            ->when(! empty($deptIds), function ($q) use ($deptIds) {
                                $q->whereHas('departments', fn ($q2) => $q2->whereIn('department_id', $deptIds));
                            })
                            ->first();
                        if ($userByPosition) {
                            $newTask->responsible_id = $userByPosition->id;
                        }
                    }

                    $this->setCompletionDate($newTask, $schedule, $template, $occurrenceUtc);

                    $newTask->save();

                    $deptIds = $template->departments()->pluck('departments.id')->all();
                    if (! empty($deptIds)) {
                        $newTask->departments()->sync($deptIds);
                    }

                    if ($allBranchUserIds !== null) {
                        $newTask->responsibles()->sync($allBranchUserIds);
                    } elseif ($userId !== null) {
                        $newTask->responsibles()->sync([$userId]);
                    } else {
                        $responsibleIds = $template->responsibles()->pluck('users.id')->all();
                        if (! empty($responsibleIds)) {
                            $newTask->responsibles()->sync($responsibleIds);
                        }
                    }

                    if (! empty($templateObserverIds)) {
                        $newTask->observers()->sync($templateObserverIds);
                    }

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
                    if (Str::contains(Str::lower($e->getMessage()), ['unique', 'duplicate'])) {
                        continue;
                    }
                    throw $e;
                }
            }
        }

        return $created;
    }

    /**
     * Users explicitly chosen on the template (multi-select + primary responsible).
     * When non-empty in from_1c_schedule mode, only these users can receive generated tasks,
     * and only if they appear on the 1C work schedule for that date.
     */
    private function templateResponsibleUserIds(Task $template): array
    {
        $ids = $template->relationLoaded('responsibles')
            ? $template->responsibles->pluck('id')->all()
            : $template->responsibles()->pluck('users.id')->all();

        if ($template->responsible_id) {
            $ids[] = $template->responsible_id;
        }

        return array_values(array_unique(array_filter($ids)));
    }

    /**
     * Scope work_schedules query for 1C recurrence: explicit template responsibles take priority
     * (match by user_id on the shift row, not users.position string).
     */
    private function apply1cWorkScheduleScope($query, Task $template, array $templateResponsibleIds): void
    {
        $position = $template->responsible_position;
        $subdivisionId = $template->responsible_subdivision_id;
        $subdivisionIds = $subdivisionId ? $this->getSubdivisionIdsWithDescendants($subdivisionId) : [];

        if (! empty($templateResponsibleIds)) {
            $query->whereIn('user_id', $templateResponsibleIds);
            if (! empty($subdivisionIds)) {
                $this->applySubdivisionFilter($query, $subdivisionIds);
            }

            return;
        }

        if ($position) {
            $query->whereHas('user', function ($q) use ($position) {
                $q->whereNull('deleted_at')
                    ->where('position', $position);
            });
            if (! empty($subdivisionIds)) {
                $this->applySubdivisionFilter($query, $subdivisionIds);
            }
        } elseif (! empty($subdivisionIds)) {
            $this->applySubdivisionFilter($query, $subdivisionIds);
        }
    }

    /**
     * Template responsibles who have a non-day-off shift on the given date.
     */
    private function findWorkingTemplateResponsiblesOnDate(string $date, array $userIds, ?int $subdivisionId): array
    {
        $query = WorkSchedule::query()
            ->where('date', $date)
            ->whereIn('user_id', $userIds)
            ->whereNotNull('user_id')
            ->where('shift_type', '!=', 'day_off');

        if ($subdivisionId) {
            $subdivisionIds = $this->getSubdivisionIdsWithDescendants($subdivisionId);
            $this->applySubdivisionFilter($query, $subdivisionIds);
        }

        return $query->pluck('user_id')
            ->unique()
            ->values()
            ->all();
    }

    /**
     * Users on a work day with the given position. If $subdivisionId is set, only rows whose
     * work_schedules.subdivision_id falls in that branch (1C shift location) — not users.subdivision_id.
     */
    private function findWorkingUsersByPositionOnDate(string $date, string $position, ?int $subdivisionId): array
    {
        $subdivisionIds = $subdivisionId ? $this->getSubdivisionIdsWithDescendants($subdivisionId) : [];

        $query = WorkSchedule::query()
            ->where('date', $date)
            ->whereNotNull('user_id')
            ->where('shift_type', '!=', 'day_off')
            ->whereHas('user', function ($q) use ($position) {
                $q->whereNull('deleted_at')
                    ->where('position', $position);
            });

        if (! empty($subdivisionIds)) {
            $this->applySubdivisionFilter($query, $subdivisionIds);
        }

        return $query->pluck('user_id')
            ->unique()
            ->values()
            ->all();
    }

    /**
     * Recursively collect a subdivision and all its descendants.
     */
    private function getSubdivisionIdsWithDescendants(int $subdivisionId): array
    {
        $ids = [$subdivisionId];
        $children = Subdivision::where('parent_id', $subdivisionId)->pluck('id')->all();
        foreach ($children as $childId) {
            $ids = array_merge($ids, $this->getSubdivisionIdsWithDescendants($childId));
        }

        return $ids;
    }

    /**
     * Apply subdivision filter to a work_schedules query.
     * Matches by subdivision_id OR by subdivision_name when the ID column is NULL
     * (covers rows synced from 1C where only the name was stored).
     */
    private function applySubdivisionFilter($query, array $subdivisionIds): void
    {
        $names = Subdivision::whereIn('id', $subdivisionIds)->pluck('name')->all();

        $query->where(function ($q) use ($subdivisionIds, $names) {
            $q->whereIn('subdivision_id', $subdivisionIds);
            if (! empty($names)) {
                $q->orWhere(function ($q2) use ($names) {
                    $q2->whereNull('subdivision_id')
                        ->whereIn('subdivision_name', $names);
                });
            }
        });
    }

    private function setCompletionDate(Task $newTask, Schedule $schedule, Task $template, Carbon $occurrenceUtc): void
    {
        if ($schedule->days_to_complete === null) {
            return;
        }

        $tz = $schedule->timezone ?: config('app.timezone');
        $hour = 18;
        $minute = 0;
        if ($template->completion_date) {
            $templateCompletionTz = Carbon::parse($template->completion_date)->setTimezone($tz);
            $hour = $templateCompletionTz->hour;
            $minute = $templateCompletionTz->minute;
        }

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

        $newTask->completion_date = $completionDate;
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
        if ($day < 1 || $day > 31) {
            return false;
        }
        $dt = CarbonImmutable::create($year, $month, 1, 0, 0, 0);
        $max = $dt->endOfMonth()->day;

        return $day <= $max;
    }
}
