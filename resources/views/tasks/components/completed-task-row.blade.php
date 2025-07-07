<tr class="completed-task-row" data-id="{{ $task->id }}" data-status="{{ $task->status }}">
    <td>
        <div class="d-flex align-items-center">
            <div class="task-status-circle mr-3">
                <div class="circle bg-success d-flex align-items-center justify-content-center">
                    <i data-feather="check" class="icon icon-sm text-white"></i>
                </div>
            </div>
            <div>{{ $task->title }}</div>
        </div>
    </td>
    <td>
        @if ($task->departments->count() > 0)
            @foreach ($task->departments as $department)
                <span class="badge badge-light mr-1">{{ $department->name }}</span>
            @endforeach
        @else
            -
        @endif
    </td>
    <td>{{ $task->completed_at ? $task->completed_at->format('d.m.Y') : '-' }}</td>
    <td>{{ $task->responsible ? $task->responsible->name . ' ' . $task->responsible->surname . ' ' . $task->responsible->position : '-' }}
    </td>
    <td>{{ $task->user ? $task->user->name . ' ' . $task->user->surname . ' ' . $task->user->position : '-' }}</td>
    <td>
        @php
            $priorityClasses = [
                'low' => 'text-success',
                'medium' => 'text-warning',
                'high' => 'text-danger',
            ];
            $priorityLabels = [
                'low' => 'Низкий',
                'medium' => 'Средний',
                'high' => 'Высокий',
            ];
            $priorityClass = $priorityClasses[$task->priority] ?? 'text-secondary';
            $priorityLabel = $priorityLabels[$task->priority] ?? 'Не указан';
        @endphp
        <span class="{{ $priorityClass }}">{{ $priorityLabel }}</span>
    </td>
</tr>
