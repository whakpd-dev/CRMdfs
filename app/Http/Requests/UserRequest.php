<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;

class UserRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Configure the validator instance.
     */
    public function withValidator($validator)
    {
        $validator->addExtension('base64_image', function ($attribute, $value, $parameters, $validator) {
            if (empty($value)) {
                return false;
            }

            // Check if the string starts with "data:image"
            if (!str_starts_with($value, 'data:image')) {
                return false;
            }

            // Extract the base64 data
            $data = explode(',', $value);
            if (count($data) !== 2) {
                return false;
            }

            // Check if it's a valid base64 string
            if (!base64_decode($data[1], true)) {
                return false;
            }

            // Check if it's a valid image
            $imageData = base64_decode($data[1]);
            $f = finfo_open();
            $mimeType = finfo_buffer($f, $imageData, FILEINFO_MIME_TYPE);
            finfo_close($f);

            return in_array($mimeType, ['image/jpeg', 'image/png']);
        });

        $validator->addExtension('phone_mask', function ($attribute, $value, $parameters, $validator) {
            if ($value === null || $value === '') {
                return true;
            }

            return (bool) preg_match('/^\+7 \([0-9]{3}\) [0-9]{3}\-[0-9]{2}\-[0-9]{2}$/', $value);
        });
    }

    /**
     * Get custom messages for validator errors.
     */
    public function messages(): array
    {
        return [
            'base64_image' => 'Поле :attribute должно быть валидным изображением в формате JPEG или PNG.',
            'phone_mask' => 'Поле :attribute должно быть в формате: +7 (XXX) XXX-XX-XX',
            'date_of_entry.date_format' => 'Некорректная дата поступления',
            'date_of_entry.before_or_equal' => 'Некорректная дата поступления',
            'subdivision_id.required' => 'Необходимо указать подразделение',
        ];
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array|string>
     */
    public function rules(): array
    {
        // Check if current user is admin
        $currentUser = User::find(auth()->id());
        $isAdmin = $currentUser && ($currentUser->hasRole('Super-Admin') || $currentUser->hasRole('Администратор'));

        $rules = [
            'notifications' => 'nullable|array',
            'notifications.*' => 'integer|exists:notification_types,id',
        ];

        // Admin-only validation or when non-admin edits themselves
        if ($isAdmin) {
            // Admins can edit all fields
            $rules = array_merge($rules, [
                'name' => [
                    'required',
                    'string',
                    'max:150',
                ],
                'surname' => [
                    'required',
                    'string',
                    'max:150',
                ],
                'middle_name' => [
                    'nullable',
                    'string',
                    'max:150',
                ],
                'birth_date' => [
                    'nullable',
                    'date_format:d-m-Y',
                    'before:today'
                ],
                'date_of_entry' => [
                    'required',
                    'date_format:d.m.Y',
                    'before_or_equal:today'
                ],
                'subdivision_id' => 'required|integer|exists:subdivisions,id',
                'position' => 'nullable|string|max:150',
            ]);
        } else {
            // Non-admins: make most fields optional since they might be readonly
            $rules = array_merge($rules, [
                'name' => 'nullable|string|max:150',
                'surname' => 'nullable|string|max:150',
                'middle_name' => 'nullable|string|max:150',
                'birth_date' => 'nullable|date_format:d-m-Y|before:today',
                'date_of_entry' => 'nullable|date_format:d.m.Y|before_or_equal:today',
                'subdivision_id' => 'nullable|integer|exists:subdivisions,id',
                'position' => 'nullable|string|max:150',
            ]);
        }

        // Admin-only fields - only required for admins
        if ($isAdmin) {
            $rules['status'] = 'required|in:fired,active';
            $rules['departments'] = 'required|array|filled';
            $rules['departments.*'] = 'required|integer|exists:departments,id';
            $rules['roles'] = 'required|array';
            $rules['roles.*'] = 'required|integer|exists:roles,id';
        } else {
            // For non-admins, these fields are optional (they might be present as hidden inputs)
            $rules['status'] = 'nullable|in:fired,active';
            $rules['departments'] = 'nullable|array';
            $rules['departments.*'] = 'nullable|integer|exists:departments,id';
            $rules['roles'] = 'nullable|array';
            $rules['roles.*'] = 'nullable|integer|exists:roles,id';
        }

        if ($this->isMethod('post')) {
            $rules['username'] = [
                'required',
                'string',
                'max:50',
                'regex:/^[a-zA-Z0-9\s\.-]+$/',
                'unique:users,username',
            ];
            $rules['phone'] = [
                'required',
                'string',
                'phone_mask',
                'unique:users,phone',
            ];
            $rules['image'] = [
                'nullable',
                'string',
                'base64_image',
            ];

            $rules['email'] = [
                'nullable',
                'string',
                'email',
                'max:255',
                'unique:users,email',
            ];

            $rules['password'] = [
                'required',
                'string',
                'min:8',
                'max:50',
                'regex:/^[a-zA-Z0-9\!\@\#\$\%\^\&\*\(\)\_\+\-\=\{\}\:\;\"\'\<\>\,\.\?\/\|\\\\]+$/',
            ];
        } else {
            $editedUserId = $this->editedUserId();

            $rules['username'] = [
                'nullable',
                'string',
                'max:50',
                'regex:/^[a-zA-Z0-9\s\.-]+$/',
                'unique:users,username,' . $editedUserId,
            ];
            $rules['phone'] = [
                'nullable',
                'string',
                'phone_mask',
                'unique:users,phone,' . $editedUserId,
            ];
            $rules['image'] = [
                'nullable',
                'string',
                function ($attribute, $value, $fail) {
                    if (!$value) {
                        return;
                    }

                    // Skip validation for existing image URLs
                    if (!str_starts_with($value, 'data:image')) {
                        return;
                    }

                    // Validate base64 image format
                    if (!preg_match('/^data:image\/(jpeg|png);base64,/', $value)) {
                        $fail('Формат изображения должен быть JPEG или PNG.');
                    }
                },
            ];

            $rules['email'] = [
                'nullable',
                'string',
                'email',
                'max:255',
                'unique:users,email,' . $editedUserId,
            ];
        }

        return $rules;
    }

    /**
     * ID пользователя из маршрута users/{user} (редактируемая запись), не текущий авторизованный пользователь.
     */
    private function editedUserId(): int
    {
        $param = $this->route('user');

        if ($param instanceof User) {
            return (int) $param->getKey();
        }

        if ($param !== null && $param !== '') {
            return (int) $param;
        }

        return (int) auth()->id();
    }
}
