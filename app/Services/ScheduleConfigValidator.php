<?php

namespace App\Services;

use Carbon\CarbonImmutable;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ScheduleConfigValidator
{
    /**
     * Validate and normalize schedule configuration from request data.
     * Returns normalized array: [mode, timezone, cycle, month_days, time, dates, days_to_complete]
     * - dates: array of ['run_at_utc' => CarbonImmutable, 'selected' => bool]
     * Note: timezone is not user-configurable. We always use Asia/Omsk (or app.timezone).
     *
     * @throws ValidationException
     */
    public function validateAndNormalize(array $data): array
    {
        $errors = [];

        $mode = $data['mode'] ?? null;
        $cycle = $data['cycle'] ?? null;
        $everyNDaysTime = $data['every_n_days_time'] ?? null;
        $monthDays = $data['month_days'] ?? null;
        $monthTime = $data['month_time'] ?? null;
        $defaultTime = $data['default_time'] ?? null;
        $dates = $data['dates'] ?? null;
        $daysToComplete = $data['days_to_complete'] ?? null;
        $weekDays = $data['week_days'] ?? null;
        $singlePerBranch = (bool) ($data['single_per_branch'] ?? false);
        // Timezone is fixed to app timezone (Asia/Omsk per project decision)
        $timezone = config('app.timezone', 'Asia/Omsk');
        // Default mode if legacy input with only cycle is provided
        if (!$mode && $cycle !== null) {
            $mode = 'every_n_days';
        }

        // No timezone validation needed; it's fixed

        if (!$mode) {
            // No scheduling requested
            if (!empty($errors)) {
                throw ValidationException::withMessages($errors);
            }
            return [
                'mode' => null,
                'timezone' => $timezone,
                'cycle' => null,
                'month_days' => [],
                'week_days' => [],
                'single_per_branch' => false,
                'time' => null,
                'dates' => [],
                'days_to_complete' => null,
            ];
        }

        if (!in_array($mode, ['every_n_days', 'on_specific_dates', 'on_month_days', 'from_1c_schedule'])) {
            $errors['mode'][] = 'Mode must be one of: every_n_days, on_specific_dates, on_month_days, from_1c_schedule.';
        }

        // Validate days_to_complete if provided
        if ($daysToComplete !== null) {
            if (!is_numeric($daysToComplete)) {
                $errors['days_to_complete'][] = 'Days to complete must be a number.';
            } else {
                $daysToComplete = (int) $daysToComplete;
                if ($daysToComplete < 0 || $daysToComplete > 365) {
                    $errors['days_to_complete'][] = 'Days to complete must be between 0 and 365.';
                }
            }
        }

        $normalizedDates = [];
        $nowTz = CarbonImmutable::now($timezone);

        if ($mode === 'every_n_days') {
            if (!is_numeric($cycle)) {
                $errors['cycle'][] = 'Cycle must be an integer (days).';
            } else {
                $cycle = (int) $cycle;
                if ($cycle < 1) {
                    $errors['cycle'][] = 'Cycle must be >= 1.';
                }
            }
            // Validate time for every_n_days mode
            $everyNDaysTimeValue = $everyNDaysTime ?: config('scheduling.default_time', '14:00');
            if (!$this->isValidTime($everyNDaysTimeValue)) {
                $errors['every_n_days_time'][] = 'Invalid time format. Expected HH:MM (24-hour).';
            }
        } elseif ($mode === 'on_specific_dates') {
            if (!is_array($dates)) {
                $errors['dates'][] = 'Dates must be an array of objects.';
            } else {
                $defaultTimeValue = $defaultTime ?: config('scheduling.default_time', '14:00');
                if (!$this->isValidTime($defaultTimeValue)) {
                    $errors['default_time'][] = 'Invalid time format. Expected HH:MM (24-hour).';
                }

                $seen = [];
                foreach ($dates as $i => $item) {
                    $d = Arr::get($item, 'date');
                    $t = Arr::get($item, 'time', $defaultTimeValue);
                    $sel = (bool) Arr::get($item, 'selected', true);

                    if (!$this->isValidDate($d)) {
                        $errors["dates.$i.date"][] = 'Invalid date format. Expected YYYY-MM-DD.';
                        continue;
                    }
                    if (!$this->isValidTime($t)) {
                        $errors["dates.$i.time"][] = 'Invalid time format. Expected HH:MM (24-hour).';
                        continue;
                    }

                    $runAt = CarbonImmutable::parse($d . ' ' . $t, $timezone);
                    if ($runAt->lessThanOrEqualTo($nowTz)) {
                        $errors["dates.$i"][] = 'Date/time must be in the future.';
                        continue;
                    }
                    $runAtUtc = $runAt->setTimezone('UTC');
                    $key = $runAtUtc->toIso8601String();
                    if (isset($seen[$key])) {
                        // exact duplicate datetime
                        continue;
                    }
                    $seen[$key] = true;
                    $normalizedDates[] = [
                        'run_at_utc' => $runAtUtc,
                        'selected' => $sel,
                    ];
                }

                // Sort by ascending run_at
                usort($normalizedDates, fn($a, $b) => $a['run_at_utc']->getTimestamp() <=> $b['run_at_utc']->getTimestamp());
            }
        } elseif ($mode === 'from_1c_schedule') {
            if (is_array($weekDays)) {
                $weekDays = array_values(array_unique(array_map('intval', $weekDays)));
                foreach ($weekDays as $wd) {
                    if ($wd < 0 || $wd > 6) {
                        $errors['week_days'][] = 'Each weekday must be between 0 (Sun) and 6 (Sat).';
                        break;
                    }
                }
            } else {
                $weekDays = [];
            }
            $defaultTimeValue = $defaultTime ?: config('scheduling.default_time', '09:00');
            if (! $this->isValidTime($defaultTimeValue)) {
                $errors['default_time'][] = 'Invalid time format. Expected HH:MM (24-hour).';
            }
        } elseif ($mode === 'on_month_days') {
            if (!is_array($monthDays)) {
                $errors['month_days'][] = 'month_days must be an array of integers.';
            } else {
                $monthDays = array_values(array_unique(array_map('intval', $monthDays)));
                sort($monthDays);
                foreach ($monthDays as $i => $day) {
                    if ($day < 1 || $day > 31) {
                        $errors['month_days'][] = 'Each day must be between 1 and 31.';
                        break;
                    }
                }
            }
            // time optional; default to configured default
            $monthTimeValue = $monthTime ?: config('scheduling.default_time', '14:00');
            if (!$this->isValidTime($monthTimeValue)) {
                $errors['month_time'][] = 'Invalid time format. Expected HH:MM (24-hour).';
            }
        }

        if (!empty($errors)) {
            throw ValidationException::withMessages($errors);
        }

        return [
            'mode' => $mode,
            'timezone' => $timezone,
            'cycle' => $mode === 'every_n_days' ? $cycle : null,
            'month_days' => $mode === 'on_month_days' ? $monthDays : [],
            'week_days' => $mode === 'from_1c_schedule' ? ($weekDays ?: []) : [],
            'single_per_branch' => $singlePerBranch,
            'time' => $mode === 'on_specific_dates'
                ? ($defaultTime ?: config('scheduling.default_time', '14:00'))
                : ($mode === 'on_month_days'
                    ? $monthTimeValue
                    : ($mode === 'every_n_days'
                        ? ($everyNDaysTime ?: config('scheduling.default_time', '14:00'))
                        : ($mode === 'from_1c_schedule'
                            ? ($defaultTime ?: config('scheduling.default_time', '09:00'))
                            : null))),
            'dates' => $mode === 'on_specific_dates' ? $normalizedDates : [],
            'days_to_complete' => $daysToComplete,
        ];
    }

    private function isValidDate(?string $date): bool
    {
        if (!$date) return false;
        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) === 1;
    }

    private function isValidTime(?string $time): bool
    {
        if (!$time) return false;
        return preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $time) === 1;
    }
}
