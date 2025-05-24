@php /** @var \Illuminate\Support\Collection $types */ @endphp
<div class="pb-3">
    <label>Уведомления пользователя</label>
    <div class="card">
        <div class="card-body">
            <div class="row">
                @foreach($types as $type)
                    @php $checked = in_array($type->id, old('notifications', $selected ?? [])); @endphp
                    <div class="col-md-6 mb-3">
                        <div class="d-flex justify-content-between align-items-center">
                            <span>{{ $type->name }}</span>
                            <div class="form-check form-switch">
                                <input type="checkbox" 
                                       class="form-check-input" 
                                       name="notifications[]" 
                                       value="{{ $type->id }}" 
                                       {{ $checked ? 'checked' : '' }}>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
            <small class="text-muted">Если не выбрано, будут использоваться настройки роли.</small>
        </div>
    </div>
</div>
