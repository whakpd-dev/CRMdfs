{{-- Notification settings page --}}
@extends('layouts.app')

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
        'mainHeader' => 'Настройки уведомлений',
        'parentPage' => 'Настройки',
        'parentPath' => '#',
        'currentPage' => 'Уведомления',
    ])

    @include('partials.messages')

    <div class="row">
        {{-- Reminder Block --}}
        <div class="col-md-12 grid-margin stretch-card">
            <div class="card">
                <div class="card-header">
                    <h4 class="card-title mb-0">Напоминание перед дедлайном</h4>
                </div>
                <div class="card-body">
                    <form action="{{ route('notifications.reminder.save') }}" method="post" class="form-inline">
                        @csrf
                        <input type="number" name="value" value="{{ $reminderValue }}" class="form-control mr-2"
                            required>
                        <select name="unit" class="form-control s2 mr-5 pr-5">
                            <option value="days" {{ $reminderUnit === 'days' ? 'selected' : '' }}>Дней</option>
                            <option value="hours" {{ $reminderUnit === 'hours' ? 'selected' : '' }}>Часов</option>
                        </select>
                        <button class="btn btn-primary">Сохранить</button>
                    </form>
                </div>
            </div>
        </div>

        {{-- Role Settings Block --}}
        <div class="col-md-12 grid-margin">
            <div class="card">
                <div class="card-header">
                    <h4 class="card-title mb-0">Настройки по ролям</h4>
                </div>
                <div class="card-body">
                    <div class="row">
                        @foreach ($roles as $role)
                            <div class="col-lg-6 col-xl-6 mb-4">
                                <div class="card h-100">
                                    {{-- <div class="card-header bg-light">
                                      
                                    </div> --}}
                                    <div class="card-body">
                                        <div class="row">
                                            <div class="col-md-3 d-flex align-items-center">
                                                <h5 class="card-title mb-0">{{ $role->name }}</h5>
                                            </div>
                                            <div class="col-md-9">
                                                <div class="row">
                                                    @foreach ($types as $index => $type)
                                                        @php
                                                            $enabled = $settings[$role->id][$type->id] ?? true;
                                                        @endphp
                                                        <div class="col-md-6 mb-3">
                                                            <div class="d-flex justify-content-between align-items-center">
                                                                <span>{{ $type->name }}</span>
                                                                <div class="form-check form-switch">
                                                                    <input type="checkbox"
                                                                        class="form-check-input role-switch"
                                                                        data-role="{{ $role->id }}"
                                                                        data-type="{{ $type->id }}"
                                                                        {{ $enabled ? 'checked' : '' }}>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    @endforeach
                                                </div>

                                            </div>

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
        // Initialize select2
        $('.s2').select2({});

        // Setup notification toggle switches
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
                fetch('{{ route('notifications.role.toggle') }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify({
                        role_id: this.dataset.role,
                        type_id: this.dataset.type,
                        enabled: this.checked ? 1 : 0
                    })
                });
            });
        });
    </script>
@endpush
