<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class LoginRequest extends FormRequest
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
        $merge = [];

        if (!$this->exists('phone')) {
            $merge['phone'] = $this->username;
        }


        $this->merge($merge);
    }
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'phone' => 'required|integer|exists:customers,phone|min:6000000|max:75999999',
            'password' => 'required|string|min:4',
        ];
    }
}
