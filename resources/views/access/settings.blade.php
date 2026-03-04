{{-- Access settings page --}}
@extends('layouts.app')
@section('title', 'Настройки доступов')

@push('css')
    <style>
        .select2-selection.select2-selection--single {
            padding-right: 60px;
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
        'mainHeader' => 'Настройки доступа',
        'parentPage' => 'Настройки',
        'parentPath' => '#',
        'currentPage' => 'Доступ',
    ])

    @include('partials.messages')

    <div class="row">
        {{-- Role Settings Block --}}
        <div class="col-md-12 grid-margin">
            <div class="card">
                <div class="card-header">
                    <h4 class="card-title mb-0">Настройки доступа по ролям</h4>
                </div>
                <div class="card-body">
                    <div class="row">
                        @foreach ($roles as $role)
                            <div class="col-lg-6 col-xl-6 mb-4">
                                <div class="card h-100">
                                    <div class="card-header py-2">
                                        <h5 class="card-title mb-0 text-truncate" style="max-width: 100%;"
                                            title="{{ $role->name }}">{{ $role->name }}</h5>
                                    </div>
                                    <div class="card-body">
                                        <div class="row">
                                            @foreach ($availableSettings as $settingName)
                                                @php
                                                    $settingLabels = [
                                                        'edit_departments' => 'Редактирование досок задач',
                                                        'edit_tasks' => 'Редактирование задач',
                                                        'complete_tasks' => 'Завершение задач'
                                                    ];
                                                    $label = $settingLabels[$settingName] ?? $settingName;
                                                    $value = $settings[$role->id][$settingName] ?? false;
                                                @endphp
                                                <div class="col-md-6 mb-3">
                                                    <div class="d-flex align-items-center">
                                                        <div class="flex-grow-1 text-truncate pr-4"
                                                            title="{{ $label }}">
                                                            {{ $label }}
                                                        </div>
                                                        <div class="form-check form-switch flex-shrink-0">
                                                            <input type="checkbox" class="form-check-input role-switch"
                                                                data-role="{{ $role->id }}"
                                                                data-setting="{{ $settingName }}"
                                                                {{ $value ? 'checked' : '' }}>
                                                        </div>
                                                    </div>
                                                </div>
                                            @endforeach
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('js')
    <script>
        // Setup access toggle switches
        document.querySelectorAll('.role-switch').forEach(function(el) {
            el.addEventListener('change', function() {
                // Visual feedback
                const parentCard = this.closest('.card');
                if (parentCard) {
                    parentCard.classList.add('border-primary');
                    setTimeout(() => {
                        parentCard.classList.remove('border-primary');
                    }, 500);
                }

                // Send toggle request
                fetch('{{ route('access.role.toggle') }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify({
                        role_id: this.dataset.role,
                        setting_name: this.dataset.setting,
                        value: this.checked ? 1 : 0
                    })
                });
            });
        });
    </script>
@endpush
