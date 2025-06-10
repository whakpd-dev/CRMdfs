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

    public function department_id($value)
    {
        if (!empty($value)) {
            $this->builder->whereHas('departments', function ($query) use ($value) {
                $query->where('departments.id', $value);
            });
        }
    }

    public function responsible_id($value)
    {
        if (!empty($value)) {
            $this->builder->where('responsible_id', $value);
        }
    }

    public function user_id($value)
    {
        if (!empty($value)) {
            $this->builder->where('user_id', $value);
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
}
