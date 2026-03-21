<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CommentRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'content' => 'required|string',
            'commentable_id' => 'required|integer',
            'commentable_type' => 'required|string|in:task,subtask',
            'attachment' => 'nullable|file|max:512000',
            'media_ids' => 'nullable|string',
            'media_id' => 'nullable|integer',
            'client_id' => 'nullable|string|max:64',
            'parent_id' => 'nullable|integer|exists:comments,id',
        ];
    }
}
