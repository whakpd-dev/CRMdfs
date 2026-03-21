@extends('layouts.app')

@section('title', 'Сопоставление сотрудников 1С')

@section('content')
    <div class="page-header mb-4">
        <div class="d-flex justify-content-between align-items-center">
            <h4 class="mb-0">Сопоставление сотрудников 1С с CRM</h4>
            <a href="{{ route('schedule.index') }}" class="btn btn-outline-primary">
                <i data-feather="calendar" class="icon-sm me-1"></i>
                Графики работы
            </a>
        </div>
    </div>

    <div class="row">
        <div class="col-md-12">
            <div class="card">
                <div class="card-body">
                    <div class="alert alert-info">
                        <h6 class="alert-heading">Как работает интеграция с 1С</h6>
                        <ol class="mb-0">
                            <li>Сотрудники из 1С имеют свои внешние ID (коды сотрудников в 1С)</li>
                            <li>Здесь вы сопоставляете внешний ID с пользователем в CRM</li>
                            <li>После сопоставления графики из 1С автоматически привязываются к пользователям CRM</li>
                        </ol>
                    </div>

                    <form action="{{ route('schedule.mappings.store') }}" method="POST" class="mb-4">
                        @csrf
                        <div class="row">
                            <div class="col-md-5">
                                <label class="form-label">Сотрудник в CRM</label>
                                <select name="user_id" class="form-select" required>
                                    <option value="">Выберите пользователя</option>
                                    @foreach($users as $user)
                                        <option value="{{ $user->id }}">{{ $user->name }} ({{ $user->email }})</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-5">
                                <label class="form-label">Внешний ID из 1С</label>
                                <input type="text" name="external_id" class="form-control" placeholder="Например: СОТР-000123" required>
                            </div>
                            <div class="col-md-2 d-flex align-items-end">
                                <button type="submit" class="btn btn-primary w-100">
                                    <i data-feather="plus" class="icon-sm me-1"></i>
                                    Добавить
                                </button>
                            </div>
                        </div>
                    </form>

                    <h5 class="mb-3">Существующие сопоставления</h5>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Пользователь CRM</th>
                                    <th>Email</th>
                                    <th>Внешний ID 1С</th>
                                    <th>Дата создания</th>
                                    <th>Действия</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($mappings as $mapping)
                                    <tr>
                                        <td>
                                            <div class="d-flex align-items-center">
                                                @if($mapping->user->image)
                                                    <img src="{{ customAsset('storage/' . $mapping->user->image) }}" class="rounded-circle me-2" width="32" height="32">
                                                @else
                                                    <div class="rounded-circle bg-secondary d-flex align-items-center justify-content-center me-2" style="width: 32px; height: 32px;">
                                                        <span class="text-white small">{{ strtoupper(substr($mapping->user->name, 0, 1)) }}</span>
                                                    </div>
                                                @endif
                                                {{ $mapping->user->name }}
                                            </div>
                                        </td>
                                        <td>{{ $mapping->user->email }}</td>
                                        <td><code>{{ $mapping->external_id }}</code></td>
                                        <td>{{ $mapping->created_at->format('d.m.Y H:i') }}</td>
                                        <td>
                                            <form action="{{ route('schedule.mappings.destroy', $mapping) }}" method="POST" class="d-inline">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-outline-danger" onclick="return confirm('Удалить сопоставление?')">
                                                    <i data-feather="trash-2" class="icon-sm"></i>
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="text-center text-muted py-4">
                                            Сопоставления еще не созданы
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <h5 class="mb-3 mt-5">Информация для интегратора 1С</h5>
                    <div class="alert alert-secondary">
                        <h6 class="alert-heading">API Endpoints</h6>
                        <div class="mb-2">
                            <strong>URL 1С:</strong> <code>http://omsk.24ff.su/UT</code>
                        </div>
                        <div class="mb-2">
                            <strong>API Token:</strong> <code>3118413f9fef1b3dbd040effe5e0d727b766a83ea079f62e3de76e6b5339fe89</code>
                        </div>
                        <div class="mb-2">
                            <strong>Синхронизация графиков:</strong><br>
                            <code>POST https://dfstask.ru/api/1c/schedule/sync</code>
                        </div>
                        <div class="mb-0">
                            <strong>Сопоставление сотрудников:</strong><br>
                            <code>POST https://dfstask.ru/api/1c/mappings/sync</code>
                        </div>
                    </div>

                    <div class="accordion" id="apiDocs">
                        <div class="accordion-item">
                            <h2 class="accordion-header">
                                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapseOne">
                                    Пример запроса: синхронизация графиков
                                </button>
                            </h2>
                            <div id="collapseOne" class="accordion-collapse collapse" data-bs-parent="#apiDocs">
                                <div class="accordion-body">
<pre class="bg-dark text-light p-3 rounded"><code>POST /api/1c/schedule/sync HTTP/1.1
Host: dfstask.ru
Content-Type: application/json
X-1C-API-Token: 3118413f9fef1b3dbd040effe5e0d727b766a83ea079f62e3de76e6b5339fe89

{
  "entries": [
    {
      "employee_id": "СОТР-000001",
      "date": "2025-03-10",
      "shift_start": "09:00",
      "shift_end": "18:00",
      "shift_type": "work"
    },
    {
      "employee_id": "СОТР-000001",
      "date": "2025-03-11",
      "shift_start": "09:00",
      "shift_end": "18:00",
      "shift_type": "work"
    }
  ]
}</code></pre>
                                </div>
                            </div>
                        </div>
                        <div class="accordion-item">
                            <h2 class="accordion-header">
                                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapseTwo">
                                    Типы смен (shift_type)
                                </button>
                            </h2>
                            <div id="collapseTwo" class="accordion-collapse collapse" data-bs-parent="#apiDocs">
                                <div class="accordion-body">
                                    <ul class="list-unstyled mb-0">
                                        <li><code>work</code> — рабочая смена</li>
                                        <li><code>day_off</code> — выходной</li>
                                        <li><code>vacation</code> — отпуск</li>
                                        <li><code>sick_leave</code> — больничный</li>
                                        <li><code>business_trip</code> — командировка</li>
                                        <li><code>training</code> — обучение</li>
                                    </ul>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
