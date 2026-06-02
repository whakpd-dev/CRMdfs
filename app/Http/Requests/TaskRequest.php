<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Log;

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

        if (! $this->exists('needs_review')) {
            $this->merge(['needs_review' => false]);
        }

        // Handle subtask requires_media_confirmation checkboxes
        if ($this->has('subtasks')) {
            $subtasks = $this->input('subtasks', []);
            foreach ($subtasks as $index => $subtask) {
                if (! isset($subtask['requires_media_confirmation'])) {
                    $subtasks[$index]['requires_media_confirmation'] = false;
                }
            }
            $this->merge(['subtasks' => $subtasks]);
        }

        if (! $this->isMethod('PUT') && ! $this->isMethod('PATCH')) {
            $this->merge(['user_id' => auth()->id()]);
            $this->merge(['status' => 'created']);
        }

        // Normalize responsible(s): keep backward compatibility with old responsible_id
        $responsibleIds = $this->input('responsible_ids', []);
        if (! is_array($responsibleIds)) {
            $responsibleIds = array_filter(explode(',', (string) $responsibleIds));
        }
        $responsibleIds = array_values(array_filter($responsibleIds, fn ($id) => ! empty($id)));

        if (empty($responsibleIds) && $this->filled('responsible_id')) {
            $responsibleIds = [(int) $this->input('responsible_id')];
        }

        if (! empty($responsibleIds)) {
            $this->merge([
                'responsible_ids' => $responsibleIds,
                // Keep single field for legacy code paths and UI that still read responsible_id
                'responsible_id' => (int) $responsibleIds[0],
            ]);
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
        $mode = $this->input('mode');
        $hasPosition = $this->filled('responsible_position');
        $responsibleIdsRule = (in_array($mode, ['from_1c_schedule', 'on_month_days']) && $hasPosition)
            ? 'nullable|array'
            : 'required|array|min:1';

        return [
            'title' => 'required|string',
            'responsible_id' => 'nullable|exists:users,id',
            'responsible_ids' => $responsibleIdsRule,
            'responsible_ids.*' => 'nullable|exists:users,id',
            'responsible_position' => 'nullable|string',
            'responsible_subdivision_id' => 'nullable|exists:subdivisions,id',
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
            'task_files_ids' => 'nullable|array',
            'task_files_ids.*' => 'nullable|integer|exists:pending_file_uploads,id',
            'custom_department_files_ids' => 'nullable|array',
            'custom_department_files_ids.*' => 'nullable|integer|exists:pending_file_uploads,id',
            'subtasks' => 'nullable|array',
            'subtasks.*.id' => 'nullable|integer|exists:subtasks,id',
            'subtasks.*.title' => 'required|string|min:1',
            'subtasks.*.sort_order' => 'nullable|integer|min:0',
            'subtasks.*.requires_media_confirmation' => 'nullable|boolean',
            // Scheduling fields
            'task_mode' => 'nullable|in:single,multiple',
            'mode' => 'nullable|in:every_n_days,on_specific_dates,on_month_days,from_1c_schedule',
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
            'week_days' => 'nullable|array',
            'week_days.*' => 'integer|min:0|max:6',
            'single_per_branch' => 'nullable|boolean',
            'user_id' => 'nullable|exists:users,id',
            'task_labels' => 'nullable|array',
            'task_labels.*' => 'nullable|integer|exists:task_labels,id',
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
            'custom_department_files_required' => 'Загрузите необходимые файлы',
        ];
    }

    /**
     * Configure the validator instance.
     */
    public function withValidator($validator)
    {
        $validator->after(function ($validator) {
            // Validate subtask IDs belong to the task being edited
            if (($this->isMethod('PUT') || $this->isMethod('PATCH')) && $this->has('subtasks')) {
                $task = $this->route('task');
                if ($task) {
                    $taskSubtaskIds = $task->subtasks()->pluck('id')->toArray();
                    $subtasks = $this->input('subtasks', []);

                    foreach ($subtasks as $index => $subtask) {
                        if (isset($subtask['id']) && ! in_array($subtask['id'], $taskSubtaskIds)) {
                            $validator->errors()->add(
                                "subtasks.{$index}.id",
                                'Подзадача не принадлежит этой задаче'
                            );
                        }
                    }
                }
            }

            // Check if custom department files are required
            $departmentIds = $this->input('departments', []);

            // Debug logging
            Log::info('TaskRequest validation', [
                'departments' => $departmentIds,
                'custom_department_files_ids' => $this->input('custom_department_files_ids', []),
                'all_input' => $this->all(),
            ]);

            if (! empty($departmentIds)) {
                // Check if any selected department has custom uploader enabled
                $department = \App\Models\Department::whereIn('id', $departmentIds)
                    ->where('custom_uploader_enabled', true)
                    ->first();

                if ($department) {
                    // Custom uploader is required, check if files are provided
                    // Field name is based on inputName: custom_department_files_ids[]
                    $customFiles = $this->input('custom_department_files_ids', []);

                    Log::info('Custom uploader validation', [
                        'department' => $department->id,
                        'custom_files' => $customFiles,
                        'is_edit' => $this->isMethod('PUT') || $this->isMethod('PATCH'),
                    ]);

                    // For edit mode, also check if task already has custom files
                    $hasExistingFiles = false;
                    if ($this->isMethod('PUT') || $this->isMethod('PATCH')) {
                        $task = $this->route('task');
                        if ($task) {
                            $hasExistingFiles = $task->getMedia('custom_department_files')->count() > 0;
                        }
                    }

                    if (empty($customFiles) && ! $hasExistingFiles) {
                        $validator->errors()->add('custom_department_files', 'Загрузите необходимые файлы');
                    }
                }
            }

            // Ответственные должны быть участниками хотя бы одной из выбранных досок
            $departmentIds = array_values(array_filter(array_map(
                'intval',
                (array) $this->input('departments', [])
            )));
            $responsibleIds = array_values(array_filter(array_map(
                'intval',
                (array) $this->input('responsible_ids', [])
            )));
            $mode = $this->input('mode');
            $skipResponsibleBoardCheck = in_array($mode, ['from_1c_schedule', 'on_month_days']) && $this->filled('responsible_position');

            if (! $skipResponsibleBoardCheck && $departmentIds !== [] && $responsibleIds !== []) {
                foreach ($responsibleIds as $rid) {
                    $belongs = User::query()
                        ->where('users.id', $rid)
                        ->whereHas('departments', function ($q) use ($departmentIds) {
                            $q->whereIn('departments.id', $departmentIds);
                        })
                        ->exists();
                    if (! $belongs) {
                        $validator->errors()->add(
                            'responsible_ids',
                            'Каждый ответственный должен быть добавлен хотя бы на одну из выбранных досок.'
                        );
                        break;
                    }
                }
            }
        });
    }
}
