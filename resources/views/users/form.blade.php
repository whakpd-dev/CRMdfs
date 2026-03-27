@extends('layouts.app')
@section('title', isset($user) ? 'Редактирование пользователя' : 'Новый пользователь')

@push('css')
    <style>
        .col-md-6 .card {
            margin-bottom: 12px;
            border: #0c14274f 2px solid !important;
        }

        /* Custom switch styling for Noble UI */
        .form-check.form-switch {
            padding-left: 0;
        }

        .form-check-input {
            height: 1.25rem;
            width: 2.5rem;
            cursor: pointer;
            background-color: #e9ecef;
            background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='-4 -4 8 8'%3e%3ccircle r='3' fill='%23fff'/%3e%3c/svg%3e");
            background-position: left center;
            background-repeat: no-repeat;
            background-size: contain;
            border: 1px solid #ced4da;
            appearance: none;
            border-radius: 2rem;
            transition: background-position .15s ease-in-out, background-color .15s ease-in-out;
            position: relative;
        }

        .form-check-input:checked {
            background-color: #727cf5;
            background-position: right center;
            border-color: #727cf5;
        }
    </style>
@endpush

@section('content')
    @include('modules.page-header', [
        'mainHeader' => isset($user) ? 'Редактировать пользователя' : 'Добавить пользователя',
        'parentPage' => 'Пользователи',
        'parentPath' => route('users.index'),
        'currentPage' => isset($user) ? 'Редактировать пользователя' : 'Новый пользователь',
    ])

    @include('partials.messages')

    {{-- Validation Errors Alert --}}
    @if ($errors->any())
        <div class="row">
            <div class="col-md-12">
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i data-feather="alert-circle" class="icon-sm mr-2"></i>
                    <strong>Ошибки валидации:</strong>
                    <ul class="mb-0 mt-2">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                    <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
            </div>
        </div>
    @endif

    <div class="row">
        <div class="col-md-12 grid-margin stretch-card">
            <div class="card">
                <div class="card-header">
                    <div class="card-title mb-0">
                        Персональная информация
                    </div>
                </div>
                <div class="card-body">
                    <form method="post"
                        action="{{ isset($user) ? route('users.update', $user->id) : route('users.store') }}"
                        enctype="multipart/form-data" autocomplete="off">
                        @csrf
                        @if (isset($user))
                            @method('PUT')
                        @endif
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                @include('form-inputs.input', [
                                    'inputName' => 'surname',
                                    'attrName' => 'surname',
                                    'attrValue' => $user->surname ?? null,
                                    'label' => 'Фамилия',
                                    'required' => true,
                                    'type' => 'text',
                                    'inputId' => 'surname',
                                    'min' => false,
                                    'max' => false,
                                    'maxlength' => 120,
                                    'readonly' => isset($canEditAll) && !$canEditAll,
                                ])
                                @include('form-inputs.input', [
                                    'inputName' => 'name',
                                    'attrName' => 'name',
                                    'attrValue' => $user->name ?? null,
                                    'label' => 'Имя',
                                    'required' => true,
                                    'type' => 'text',
                                    'inputId' => 'name',
                                    'min' => false,
                                    'max' => false,
                                    'maxlength' => 120,
                                    'readonly' => isset($canEditAll) && !$canEditAll,
                                ])
                                @include('form-inputs.input', [
                                    'inputName' => 'middle_name',
                                    'attrName' => 'middle_name',
                                    'attrValue' => $user->middle_name ?? null,
                                    'label' => 'Отчество',
                                    'required' => false,
                                    'type' => 'text',
                                    'inputId' => 'middle_name',
                                    'min' => false,
                                    'max' => false,
                                    'maxlength' => 120,
                                    'readonly' => isset($canEditAll) && !$canEditAll,
                                ])

                                @if(!isset($user) && isset($allUsers))
                                <div class="pb-2">
                                    <label for="copy-departments-from">Скопировать доски от сотрудника</label>
                                    <select id="copy-departments-from" class="form-control">
                                        <option value="">— Не копировать —</option>
                                        @foreach($allUsers as $u)
                                            <option value="{{ $u->id }}">{{ $u->name }} {{ $u->surname }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                @endif

                                @include('form-inputs.department-select', [
                                    'attrValue' => isset($user) ? $user->departments->pluck('id')->toArray() : [],
                                    'departments' => $departments,
                                    'readonly' => isset($canEditAll) && !$canEditAll,
                                ])

                                @include('form-inputs.subdivision-select', [
                                    'attrValue' => isset($user) ? $user->subdivision_id : null,
                                    'subdivisions' => $subdivisions,
                                    'readonly' => isset($canEditAll) && !$canEditAll,
                                ])


                                @include('form-inputs.date-select', [
                                    'inputName' => 'birth_date',
                                    'attrName' => 'birth_date',
                                    'attrValue' => isset($user) ? $user->birth_date?->format('d-m-Y') : null,
                                    'label' => 'Дата рождения',
                                    'required' => true,
                                    'inputId' => 'datePickerExample',
                                    'readonly' => isset($canEditAll) && !$canEditAll,
                                ])


                                @include('form-inputs.input', [
                                    'inputName' => 'phone',
                                    'attrName' => 'phone',
                                    'attrValue' => $user->phone ?? null,
                                    'label' => 'Номер телефона',
                                    'required' => true,
                                    'type' => 'text',
                                    'inputId' => 'phone',
                                    'min' => false,
                                    'max' => false,
                                    'readonly' => isset($canEditAll) && !$canEditAll,
                                ])

                                @include('form-inputs.input', [
                                    'inputName' => 'email',
                                    'attrName' => 'email',
                                    'attrValue' => $user->email ?? null,
                                    'label' => 'Email',
                                    'required' => false,
                                    'type' => 'text',
                                    'inputId' => 'email',
                                    'min' => false,
                                    'max' => false,
                                    'readonly' => isset($canEditAll) && !$canEditAll,
                                ])

                                <div class="form-group">
                                    <label for="position">Должность</label>
                                    <select name="position" id="position"
                                        class="form-control select2-tags-position"
                                        {{ (isset($canEditAll) && !$canEditAll) ? 'disabled' : '' }}>
                                        <option value="">— Выберите —</option>
                                        @php
                                            $existingPositions = \App\Models\Position::orderBy('name')->pluck('name');
                                        @endphp
                                        @foreach($existingPositions as $pos)
                                            <option value="{{ $pos }}" {{ ($user->position ?? null) === $pos ? 'selected' : '' }}>{{ $pos }}</option>
                                        @endforeach
                                        @if(($user->position ?? null) && !$existingPositions->contains($user->position))
                                            <option value="{{ $user->position }}" selected>{{ $user->position }}</option>
                                        @endif
                                    </select>
                                </div>

                                @include('form-inputs.input', [
                                    'inputName' => 'username',
                                    'attrName' => 'username',
                                    'attrValue' => $user->username ?? null,
                                    'label' => 'Имя пользователя',
                                    'required' => true,
                                    'type' => 'text',
                                    'inputId' => 'username',
                                    'min' => false,
                                    'max' => false,
                                    'maxlength' => 50,
                                    'readonly' => isset($canEditAll) && !$canEditAll,
                                ])
                                @include('form-inputs.input', [
                                    'inputName' => 'password',
                                    'attrName' => 'password',
                                    'attrValue' => null,
                                    'label' => 'Пароль',
                                    'required' => !isset($user),
                                    'type' => 'password',
                                    'inputId' => 'password',
                                    'min' => false,
                                    'max' => false,
                                    'maxlength' => 50,
                                ])

                                @include('form-inputs.date-entry-select', [
                                    'inputName' => 'date_of_entry',
                                    'attrName' => 'date_of_entry',
                                    'attrValue' => isset($user) ? $user->date_of_entry?->format('d.m.Y') : null,
                                    'label' => 'Дата прихода в компанию',
                                    'required' => true,
                                    'inputId' => 'dateOfEntryPicker',
                                    'readonly' => isset($canEditAll) && !$canEditAll,
                                ])

                                {{-- @dd($errors) --}}

                            </div>

                            <div class="col-md-6">
                                @if (isset($canEditAll) && $canEditAll)
                                    @include('form-inputs.role-select', [
                                        'attrValue' => isset($user) ? $user->roles->pluck('id')->toArray() : ($defaultRoleId ?? []),
                                        'readonly' => false,
                                    ])

                                    @include('form-inputs.status-select', [
                                        'is_fired' => isset($user) ? $user->trashed() : false,
                                        'readonly' => false,
                                    ])
                                @endif

                                @include('form-inputs.image', [
                                    'name' => 'image',
                                    'label' => 'Изображение',
                                    'image' => isset($user) ? $user->getFirstMediaUrl('users') : null,
                                    'resolution' => 'x',
                                    'required' => false,
                                ])

                                {{-- todo: temporary removal --}}
                                {{-- Notification switches --}}
                                @php
                                    $types = \App\Models\NotificationType::all();
                                    $selected = isset($user)
                                        ? $user->notificationSettings
                                            ->where('enabled', true)
                                            ->pluck('notification_type_id')
                                            ->toArray()
                                        : [];
                                @endphp
                                @include(
                                    'form-inputs.notification-switches',
                                    compact('types', 'selected'))

                                {{-- Access settings switches - only for admins --}}
                                @if (isset($canEditAll) && $canEditAll)
                                    @php
                                        $availableSettings = ['edit_departments', 'edit_tasks', 'complete_tasks'];
                                        $selected = isset($user)
                                            ? $user->accessSettings
                                                ->where('value', true)
                                                ->pluck('setting_name')
                                                ->toArray()
                                            : [];
                                    @endphp
                                    @include(
                                        'form-inputs.access-switches',
                                        compact('availableSettings', 'selected'))
                                @endif
                            </div>



                            <div class="col-md-12 mt-4">
                                <div class="d-flex justify-content-between">
                                    @include('form-items.submit', [
                                        'text' => isset($user) ? 'Сохранить' : 'Создать',
                                    ])
                                    <a href="{{ route('users.index') }}" class="btn btn-secondary">Отмена</a>
                                </div>
                            </div>


                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('js')
    <script>
        $('#roles, #departments, #status, #subdivision_id').select2();
        $('.select2-tags-position').select2({
            allowClear: true,
            placeholder: '— Выберите —'
        });
        $('#copy-departments-from').select2({
            allowClear: true,
            placeholder: '— Не копировать —'
        });

        $('#copy-departments-from').on('change', function() {
            var userId = $(this).val();
            if (!userId) return;
            $.ajax({
                url: '/users/' + userId + '/departments',
                method: 'GET',
                headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                success: function(response) {
                    if (response.department_ids && response.department_ids.length) {
                        var current = $('#departments').val() || [];
                        var merged = current.concat(response.department_ids.map(String));
                        var unique = [...new Set(merged)];
                        $('#departments').val(unique).trigger('change');
                    }
                },
                error: function() {
                    alert('Ошибка при загрузке досок сотрудника');
                }
            });
        });
    </script>
@endpush
