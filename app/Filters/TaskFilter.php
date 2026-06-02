<?php

namespace App\Filters;

use Illuminate\Database\Eloquent\Builder;

class TaskFilter extends QueryFilter
{
    public function search($value)
    {
        // Handle DataTables search parameter which can be an array with 'value' and 'regex' keys
        if (is_array($value) && isset($value['value'])) {
            $searchValue = $value['value'];
        } else {
            $searchValue = $value;
        }

        if ($searchValue == null || is_array($searchValue)) {
            return;
        }

        if (!empty($searchValue)) {
            $this->builder->where(function ($q) use ($searchValue) {
                $q->where('title', 'like', "%{$searchValue}%")
                    ->orWhere('description', 'like', "%{$searchValue}%");
                $number = preg_replace('/\D+/', '', (string) $searchValue);
                if ($number !== '') {
                    $q->orWhere('task_number', (int) $number);
                }
            });
        }
    }

    public function cycling($value)
    {
        // Convert various input formats to boolean
        $isCycling = filter_var($value, FILTER_VALIDATE_BOOLEAN);

        if ($isCycling) {
            $this->builder->has('schedule');
        } else {
            $this->builder->whereDoesntHave('schedule');
        }
    }

    public function reviewed($value)
    {
        // Convert various input formats to boolean
        $isReviewed = filter_var($value, FILTER_VALIDATE_BOOLEAN);

        $this->builder->where('is_reviewed', $isReviewed);
    }

    public function draw($value)
    {
        // This is just to capture the draw parameter from DataTables
        // No need to modify the query
    }

    public function start($value)
    {
        // This is handled in the repository
    }

    public function length($value)
    {
        // This is handled in the repository
    }

    public function departmentId($value)
    {
        if (!empty($value)) {
            $this->builder->whereHas('departments', function ($query) use ($value) {
                $query->where('departments.id', $value);
            });
        }
    }

    public function taskNumber($value)
    {
        if (!empty($value)) {
            $number = preg_replace('/\D+/', '', (string) $value);
            if ($number !== '') {
                $this->builder->where('task_number', (int) $number);
            }
        }
    }

    public function title($value)
    {
        if (!empty($value)) {
            $this->builder->where('title', 'like', '%'.$value.'%');
        }
    }

    public function responsibleId($value)
    {
        if (!empty($value)) {
            $this->builder->where(function ($q) use ($value) {
                $q->where('responsible_id', $value)
                  ->orWhereHas('responsibles', function ($q2) use ($value) {
                      $q2->where('users.id', $value);
                  });
            });
        }
    }

    public function responsible_ids($value)
    {
        if (!empty($value)) {
            $ids = is_array($value) ? $value : explode(',', $value);
            $this->builder->where(function ($q) use ($ids) {
                $q->whereIn('responsible_id', $ids)
                  ->orWhereHas('responsibles', function ($q2) use ($ids) {
                      $q2->whereIn('users.id', $ids);
                  });
            });
        }
    }

    public function userId($value)
    {
        if (!empty($value)) {
            $this->builder->where('user_id', $value);
        }
    }

    public function observerId($value)
    {
        if (!empty($value)) {
            $this->builder->whereHas('observers', function ($query) use ($value) {
                $query->where('users.id', $value);
            });
        }
    }

    public function showCompleted($value)
    {
        // Convert various input formats to boolean
        $showCompleted = filter_var($value, FILTER_VALIDATE_BOOLEAN);

        if ($showCompleted) {
            $this->builder->where('status', 'completed');
        } else {
            $this->builder->where('status', '!=', 'completed');
        }
    }

    public function completedAtFrom($value)
    {
        if (!empty($value)) {
            try {
                // Parse the date in dd.mm.yyyy format and convert to Asia/Omsk timezone
                $date = \Carbon\Carbon::createFromFormat('d.m.Y', $value, 'Asia/Omsk');
                // Set to start of day in Omsk timezone, then convert to UTC for database
                $startOfDay = $date->startOfDay()->utc();

                $this->builder->where('completed_at', '>=', $startOfDay);
            } catch (\Exception $e) {
                // If date parsing fails, ignore the filter
                return;
            }
        }
    }

    public function completedAtTo($value)
    {
        if (!empty($value)) {
            try {
                // Parse the date in dd.mm.yyyy format and convert to Asia/Omsk timezone
                $date = \Carbon\Carbon::createFromFormat('d.m.Y', $value, 'Asia/Omsk');
                // Set to end of day in Omsk timezone, then convert to UTC for database
                $endOfDay = $date->endOfDay()->utc();

                $this->builder->where('completed_at', '<=', $endOfDay);
            } catch (\Exception $e) {
                // If date parsing fails, ignore the filter
                return;
            }
        }
    }

    public function sortBy($value)
    {
        if (!empty($value)) {
            $validSortOptions = ['completion_date', 'priority', 'created_at'];
            
            if (in_array($value, $validSortOptions)) {
                // Store sort field for use in sortDirection method
                $this->builder->getModel()->sortField = $value;
            }
            
            // Note: completion_status sorting is handled by EloquentTaskRepository custom logic
        }
    }

    public function sortDirection($value)
    {
        if (!empty($value)) {
            $validDirections = ['asc', 'desc'];
            
            if (in_array($value, $validDirections)) {
                // Get the sort field from the model or default to created_at
                $sortField = $this->builder->getModel()->sortField ?? 'created_at';
                
                if ($sortField === 'priority') {
                    // Custom priority sorting: high, medium, low
                    $priorityOrder = $value === 'asc' 
                        ? "FIELD(priority, 'high', 'medium', 'low')"
                        : "FIELD(priority, 'low', 'medium', 'high')";
                    
                    $this->builder->orderByRaw($priorityOrder);
                } else {
                    // Standard sorting for finished_at and created_at
                    $this->builder->orderBy($sortField, $value);
                }
            }
        }
    }

    public function sortDirectionNew($value)
    {
        // Alias for sortDirection to handle the new parameter name
        $this->sortDirection($value);
    }
}
