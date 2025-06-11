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
    <td>{{ $task->completed_at ? $task->completed_at->format('d.m.Y') : '-' }}</td>
    <td>{{ $task->responsible ? $task->responsible->name : '-' }}</td>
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
