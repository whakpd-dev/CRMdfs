<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class TaskRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation()
    {
        // Normalize completion_date to standard format before validation
        if ($this->filled('completion_date')) {
            try {
                // Try to parse the new dot format first
                $dt = \Carbon\Carbon::createFromFormat('d.m.Y H:i', $this->input('completion_date'), 'Asia/Omsk');
                $this->merge(['completion_date' => $dt->format('d-m-Y H:i')]);
            } catch (\Exception $e) {
                try {
                    // Fallback to old dash format for backward compatibility
                    $dt = \Carbon\Carbon::createFromFormat('d-m-Y H:i', $this->input('completion_date'), 'Asia/Omsk');
                    $this->merge(['completion_date' => $dt->format('d-m-Y H:i')]);
                } catch (\Exception $e2) {
                    // Leave as-is; validation will catch incorrect format
                }
            }
        }

        if (!$this->exists('needs_review')) {
            $this->merge(['needs_review' => false]);
        }

        if (!$this->isMethod('PUT') && !$this->isMethod('PATCH')) {
            $this->merge(['user_id' => auth()->id()]);
            $this->merge(['status' => 'created']);
        }

        // Parse comma-separated month days into array of integers
        if ($this->filled('month_days_text')) {
            $raw = $this->input('month_days_text');
            $parts = array_filter(array_map('trim', preg_split('/[\s,;]+/', $raw)));
            $days = [];
            foreach ($parts as $p) {
                if (is_numeric($p)) {
                    $v = (int) $p;
                    if ($v >= 1 && $v <= 31) {
                        $days[] = $v;
                    }
                }
            }
            $days = array_values(array_unique($days));
            sort($days);
            $this->merge(['month_days' => $days]);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'title' => 'required|string',
            'responsible_id' => 'nullable|exists:users,id',
            'observers' => 'nullable|array',
            'observers.*' => 'nullable|exists:users,id',
            'description' => 'nullable|string',
            'departments' => 'nullable|array',
            'departments.*' => 'nullable|exists:departments,id',
            'completion_date' => 'nullable|date_format:d-m-Y H:i',
            // 'estimated_time' => 'nullable|integer|max:3000',
            'status' => 'required|string',
            'priority' => 'required|string',
            'result' => 'nullable|string',
            'needs_review' => 'nullable|boolean',
            'files' => 'nullable|array',
            'files.*' => 'nullable|file',
            'uploaded_file_ids' => 'nullable|array',
            'uploaded_file_ids.*' => 'nullable|integer|exists:pending_file_uploads,id',
            'subtasks' => 'nullable|array',
            'subtasks.*.title' => 'required|string|min:1',
            // Scheduling fields
            'mode' => 'nullable|in:every_n_days,on_specific_dates,on_month_days',
            'cycle' => 'nullable|integer',
            'every_n_days_time' => 'nullable|date_format:H:i',
            'month_time' => 'nullable|date_format:H:i',
            'default_time' => 'nullable|date_format:H:i',
            'month_days_text' => 'nullable|string',
            'month_days' => 'nullable|array',
            'month_days.*' => 'integer|min:1|max:31',
            'dates' => 'nullable|array',
            'dates.*.date' => 'nullable|date_format:Y-m-d',
            'dates.*.time' => 'nullable|date_format:H:i',
            'dates.*.selected' => 'nullable|boolean',
            'days_to_complete' => 'nullable|integer|min:0|max:365',
            'user_id' => 'nullable|exists:users,id',
        ];
    }

    /**
     * Get custom validation messages
     */
    public function messages(): array
    {
        return [
            'subtasks.*.title.required' => 'Введите текст подзадачи',
            'subtasks.*.title.min' => 'Введите текст подзадачи',
        ];
    }
}
