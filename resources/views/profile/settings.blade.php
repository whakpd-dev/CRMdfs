@extends('layouts.app')
@section('title', 'Настройки профиля')

@section('content')
    @include('modules.page-header', [
        'mainHeader' => 'Настройки профиля',
        'parentPage' => 'Главное',
        'parentPath' => route('index'),
        'currentPage' => 'Настройки',
    ])

    @include('partials.messages')

    <div class="row">
        <div class="col-md-8">
            <div class="card mb-4">
                <div class="card-body">
                    <h5 class="card-title mb-4">Личные данные</h5>
                    <form method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data">
                        @csrf

                        <div class="row mb-3">
                            <div class="col-md-4 text-center mb-3">
                                <div class="mb-2">
                                    @if($user->getFirstMediaUrl('users'))
                                        <img src="{{ $user->getFirstMediaUrl('users') }}" alt="avatar"
                                             class="rounded-circle" style="width: 120px; height: 120px; object-fit: cover;">
                                    @else
                                        <img src="{{ asset('admin/img/profile.png') }}" alt="avatar"
                                             class="rounded-circle" style="width: 120px; height: 120px; object-fit: cover;">
                                    @endif
                                </div>
                                <label for="avatar" class="btn btn-sm btn-outline-primary mt-2">
                                    <i data-feather="camera" class="icon-sm mr-1"></i> Сменить аватар
                                </label>
                                <input type="file" name="avatar" id="avatar" accept="image/jpeg,image/png" style="display:none;">
                            </div>
                            <div class="col-md-8">
                                <div class="form-group">
                                    <label for="name">Имя <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control @error('name') is-invalid @enderror"
                                           name="name" id="name" value="{{ old('name', $user->name) }}" required>
                                    @error('name')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                                <div class="form-group">
                                    <label for="surname">Фамилия</label>
                                    <input type="text" class="form-control" name="surname" id="surname"
                                           value="{{ old('surname', $user->surname) }}">
                                </div>
                                <div class="form-group">
                                    <label for="email">Email</label>
                                    <input type="email" class="form-control" name="email" id="email"
                                           value="{{ old('email', $user->email) }}">
                                </div>
                                <div class="form-group">
                                    <label for="phone">Телефон</label>
                                    <input type="text" class="form-control" name="phone" id="phone"
                                           value="{{ old('phone', $user->phone) }}">
                                </div>
                            </div>
                        </div>

                        <hr>
                        <h5 class="mb-3">Смена пароля</h5>
                        <div class="row">
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label for="current_password">Текущий пароль</label>
                                    <input type="password" class="form-control @error('current_password') is-invalid @enderror"
                                           name="current_password" id="current_password">
                                    @error('current_password')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label for="new_password">Новый пароль</label>
                                    <input type="password" class="form-control @error('new_password') is-invalid @enderror"
                                           name="new_password" id="new_password">
                                    @error('new_password')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label for="new_password_confirmation">Подтверждение пароля</label>
                                    <input type="password" class="form-control" name="new_password_confirmation"
                                           id="new_password_confirmation">
                                </div>
                            </div>
                        </div>

                        <hr>
                        <h5 class="mb-3">Telegram</h5>
                        <div class="form-group">
                            @if($user->telegram_username)
                                <p>Привязан: <strong>{{'@'}}{{ $user->telegram_username }}</strong></p>
                            @else
                                <p class="text-muted">Telegram не привязан.
                                    <a href="javascript:;" data-toggle="modal" data-target="#bindTelegramModal">Привязать</a>
                                </p>
                            @endif
                        </div>

                        @if($notificationTypes->isNotEmpty())
                            <hr>
                            <h5 class="mb-3">Настройки уведомлений</h5>
                            @php
                                $userSettings = $user->notificationSettings->keyBy('notification_type_id');
                            @endphp
                            <div class="row">
                                @foreach($notificationTypes as $type)
                                    <div class="col-md-6 mb-2">
                                        <div class="custom-control custom-switch">
                                            <input type="checkbox" class="custom-control-input notification-type-switch"
                                                   id="notif_{{ $type->id }}" name="notifications[]"
                                                   value="{{ $type->id }}"
                                                   data-type-code="{{ $type->code }}"
                                                   {{ ($userSettings[$type->id]->enabled ?? true) ? 'checked' : '' }}>
                                            <label class="custom-control-label" for="notif_{{ $type->id }}">{{ $type->name }}</label>
                                        </div>
                                    </div>
                                @endforeach
                            </div>

                            @if($canConfigureBirthdayBranches && $branchSelectionTree->isNotEmpty())
                                <div class="mt-4" id="birthday-branches-section">
                                    <h6 class="mb-2">Дни рождения: интересующие подразделения</h6>
                                    <p class="text-muted small mb-2">
                                        Отметьте подразделения, сотрудники которых указаны в учётной записи именно с этим подразделением.
                                        Дни рождения будут показаны на главной и приходить в Telegram (если уведомление включено).
                                        Если ничего не выбрано — коллеги из вашей ветки, как раньше.
                                    </p>
                                    <div class="d-flex flex-wrap gap-2 mb-3">
                                        <button type="button" class="btn btn-sm btn-outline-secondary" id="birthday-branches-select-all">Выбрать все</button>
                                        <button type="button" class="btn btn-sm btn-outline-secondary" id="birthday-branches-clear">Сбросить</button>
                                    </div>
                                    <div id="birthday-branches-list">
                                        @foreach($branchSelectionTree as $group)
                                            @php $branch = $group['subdivision']; @endphp
                                            <div class="birthday-branch-group border rounded p-3 mb-3">
                                                <div class="custom-control custom-checkbox mb-2">
                                                    <input type="checkbox" class="custom-control-input birthday-branch-checkbox"
                                                           id="birthday_branch_{{ $branch->id }}"
                                                           name="birthday_branch_ids[]"
                                                           value="{{ $branch->id }}"
                                                           {{ in_array($branch->id, old('birthday_branch_ids', $selectedBranchIds), true) ? 'checked' : '' }}>
                                                    <label class="custom-control-label font-weight-bold" for="birthday_branch_{{ $branch->id }}">{{ $branch->name }}</label>
                                                </div>
                                                @if(!empty($group['children']))
                                                    @include('profile.partials.birthday-branch-tree', [
                                                        'nodes' => $group['children'],
                                                        'depth' => 1,
                                                        'selectedBranchIds' => $selectedBranchIds,
                                                    ])
                                                @endif
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            @endif
                        @endif

                        <div class="mt-4">
                            <button type="submit" class="btn btn-primary">Сохранить настройки</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card">
                <div class="card-body">
                    <h5 class="card-title mb-3">Информация</h5>
                    <p><strong>Логин:</strong> {{ $user->username }}</p>
                    <p><strong>Роль:</strong> {{ $user->getHighestPriorityRole()?->name ?? 'Не назначена' }}</p>
                    @if($user->subdivision)
                        <p><strong>Подразделение:</strong> {{ $user->subdivision->name }}</p>
                    @endif
                    @if($user->position)
                        <p><strong>Должность:</strong> {{ $user->position }}</p>
                    @endif
                    @if($user->date_of_entry)
                        <p><strong>Дата трудоустройства:</strong> {{ $user->date_of_entry->format('d.m.Y') }}</p>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection

@push('js')
<script>
$(function(){
    feather.replace();
    $('#avatar').on('change', function() {
        if (this.files && this.files[0]) {
            var reader = new FileReader();
            reader.onload = function(e) {
                $(this).closest('.col-md-4').find('img').attr('src', e.target.result);
            }.bind(this);
            reader.readAsDataURL(this.files[0]);
        }
    });

    $('#birthday-branches-select-all').on('click', function() {
        $('.birthday-branch-checkbox').prop('checked', true);
    });

    $('#birthday-branches-clear').on('click', function() {
        $('.birthday-branch-checkbox').prop('checked', false);
    });
});
</script>
@endpush
