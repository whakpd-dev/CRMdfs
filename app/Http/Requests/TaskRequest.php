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
                $dt = \Carbon\Carbon::createFromFormat('d-m-Y H:i', $this->input('completion_date'), 'Asia/Omsk');
                $this->merge(['completion_date' => $dt->format('d-m-Y H:i')]);
            } catch (\Exception $e) {
                // Leave as-is; validation will catch incorrect format
            }
        }

        if (!$this->exists('needs_review')) {
            $this->merge(['needs_review' => false]);
        }

        if (!$this->isMethod('PUT') && !$this->isMethod('PATCH')) {
            $this->merge(['user_id' => auth()->id()]);
            $this->merge(['status' => 'created']);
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
            'executor_id' => 'nullable|exists:users,id',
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
            'subtasks' => 'nullable|array',
            'subtasks.*.title' => 'nullable|string',
            'cycle' => 'nullable|integer',
            'user_id' => 'nullable|exists:users,id',
        ];
    }
}
