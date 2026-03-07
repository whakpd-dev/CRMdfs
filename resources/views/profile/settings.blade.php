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
                                $userSettings = $user->notificationSettings->keyBy('notification_type_slug');
                            @endphp
                            <div class="row">
                                @foreach($notificationTypes as $type)
                                    <div class="col-md-6 mb-2">
                                        <div class="custom-control custom-switch">
                                            <input type="checkbox" class="custom-control-input"
                                                   id="notif_{{ $type->slug }}" name="notifications[]"
                                                   value="{{ $type->slug }}"
                                                   {{ ($userSettings[$type->slug]->enabled ?? true) ? 'checked' : '' }}>
                                            <label class="custom-control-label" for="notif_{{ $type->slug }}">{{ $type->name }}</label>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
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
});
</script>
@endpush
