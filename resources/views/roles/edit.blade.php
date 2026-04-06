@extends('layouts.app')
@section('title', 'Редактирование роли')

@push('css')
    <style>
        .permission-group { margin-bottom: 20px; }
        .permission-group h6 { font-weight: 600; margin-bottom: 10px; color: #4f84c4; }
        .permission-group .custom-control { margin-bottom: 4px; }
    </style>
@endpush

@section('content')
    @include('modules.page-header', [
        'mainHeader' => 'Роли',
        'parentPage' => 'Роли',
        'parentPath' => route('roles.index'),
        'currentPage' => 'Редактировать роль',
    ])

    @include('partials.messages')

    <div class="row">
        <div class="col-md-12 grid-margin stretch-card">
            <div class="card">
                <div class="card-body">
                    <form method="post" action="{{ route('roles.update', $role) }}" autocomplete="off">
                        @csrf
                        @method('PUT')
                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <div class="form-group">
                                    <label for="name">Название роли <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control @error('name') is-invalid @enderror"
                                           name="name" id="name" value="{{ old('name', $role->name) }}" required>
                                    @error('name')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>

                            <div class="col-md-8">
                                <label>Права доступа</label>
                                <div class="mb-2">
                                    <button type="button" class="btn btn-sm btn-outline-primary" id="select-all-perms">Выбрать все</button>
                                    <button type="button" class="btn btn-sm btn-outline-secondary" id="deselect-all-perms">Снять все</button>
                                </div>
                                @php
                                    $rolePermIds = $role->permissions->pluck('id')->toArray();
                                    $permLabels = [
                                        'view_tasks'            => 'Просмотр задач',
                                        'create_tasks'          => 'Создание задач',
                                        'edit_tasks'            => 'Редактирование задач',
                                        'delete_tasks'          => 'Удаление задач',
                                        'view_cycling'          => 'Просмотр циклических задач',
                                        'create_cycling'        => 'Создание циклических задач',
                                        'edit_cycling'          => 'Редактирование циклических задач',
                                        'delete_cycling'        => 'Удаление циклических задач',
                                        'view_analytics'        => 'Просмотр аналитики',
                                        'view_schedule'         => 'Просмотр графика работы',
                                        'manage_users'          => 'Управление пользователями',
                                        'manage_subdivisions'   => 'Управление подразделениями',
                                        'manage_roles'          => 'Управление ролями',
                                        'manage_notifications'  => 'Управление уведомлениями',
                                        'manage_access'         => 'Управление доступами',
                                    ];
                                    $permissionGroups = $permissions->groupBy(function($p) {
                                        $parts = explode('_', $p->name, 2);
                                        $groupMap = [
                                            'view' => 'Просмотр', 'create' => 'Создание',
                                            'edit' => 'Редактирование', 'delete' => 'Удаление',
                                            'manage' => 'Управление',
                                        ];
                                        return $groupMap[$parts[0]] ?? ucfirst($parts[0]);
                                    });
                                @endphp
                                <div class="row">
                                    @foreach($permissionGroups as $groupName => $groupPerms)
                                        <div class="col-md-4 permission-group">
                                            <h6>{{ $groupName }}</h6>
                                            @foreach($groupPerms as $permission)
                                                <div class="custom-control custom-checkbox">
                                                    <input type="checkbox" class="custom-control-input perm-checkbox"
                                                           id="perm_{{ $permission->id }}" name="permissions[]"
                                                           value="{{ $permission->id }}"
                                                           {{ in_array($permission->id, old('permissions', $rolePermIds)) ? 'checked' : '' }}>
                                                    <label class="custom-control-label" for="perm_{{ $permission->id }}">{{ $permLabels[$permission->name] ?? $permission->name }}</label>
                                                </div>
                                            @endforeach
                                        </div>
                                    @endforeach
                                </div>
                            </div>

                            <div class="col-md-12 mt-4">
                                <button type="submit" class="btn btn-primary">Сохранить</button>
                                <a href="{{ route('roles.index') }}" class="btn btn-secondary ml-2">Отмена</a>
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
$(function(){
    $('#select-all-perms').on('click', function(){ $('.perm-checkbox').prop('checked', true); });
    $('#deselect-all-perms').on('click', function(){ $('.perm-checkbox').prop('checked', false); });
});
</script>
@endpush
