@php
    // Calculate Analytics Status based on AnalyticsService logic with completion_status priority
    $analyticsStatus = 'N/A';
    $analyticsClass = 'text-secondary';

    if ($task->status === 'rejected' || ($task->status === 'completed' && $task->rejected_at)) {
        $analyticsStatus = 'Отклонено';
        $analyticsClass = 'text-danger';
    } elseif ($task->status === 'completed') {
        // Priority 1: Use completion_status if available (user-selected)
        if ($task->completion_status) {
            $analyticsStatus = $task->completion_status;
            // Set appropriate class based on completion_status
            switch ($task->completion_status) {
                case 'В срок':
                    $analyticsClass = 'text-success';
                    break;
                case 'Просроч. до 1 дня':
                    $analyticsClass = 'text-warning';
                    break;
                case 'Просроч. > 1 дня':
                    $analyticsClass = 'text-danger';
                    break;
                default:
                    $analyticsClass = 'text-secondary';
            }
        } elseif ($task->completion_date && $task->completed_at) {
            // Priority 2: Fallback to computed status
            $diffSeconds = $task->completed_at->diffInSeconds($task->completion_date, false);
            if ($diffSeconds >= 0) {
                $analyticsStatus = 'В срок';
                $analyticsClass = 'text-success';
            } elseif ($diffSeconds > -86400) {
                // less than 1 day overdue
                $analyticsStatus = 'Просроч. до 1 дня';
                $analyticsClass = 'text-warning';
            } else {
                $analyticsStatus = 'Просроч. > 1 дня';
                $analyticsClass = 'text-danger';
            }
        }
    }

    // Format dates in Omsk timezone (Asia/Omsk is UTC+6)
    $omskTimezone = 'Asia/Omsk';
@endphp

<tr class="completed-task-row" data-id="{{ $task->id }}" data-status="{{ $task->status }}">
    <td>
        <div class="d-flex align-items-center">
            <div class="task-status-circle mr-3">
                <div class="circle bg-success d-flex align-items-center justify-content-center">
                    <i data-feather="check" class="icon icon-sm text-white"></i>
                </div>
            </div>
            <div>
                <a href="{{ route('tasks.show', $task) }}" class="font-weight-bold">
                    {{ $task->display_number }}
                </a>
                <span>{{ $task->title }}</span>
                @if (($task->unread_actions_count ?? 0) > 0)
                    <button type="button" class="task-action-indicator ml-2" onclick="event.stopPropagation();"
                        data-toggle="popover" data-html="true" data-trigger="manual" data-placement="top"
                        title="Новые действия"
                        data-content="{!! e(collect($task->recent_actions ?? [])->map(fn($action) => '<div class=\"small mb-2\">'.strip_tags($action['title']).'<br><span class=\"text-muted\">'.$action['ago'].'</span></div>')->join('')) !!}">
                        🔥 <span class="badge badge-danger">{{ $task->unread_actions_count }}</span>
                    </button>
                @endif
            </div>
        </div>
    </td>
    <td>
        {{ $task->completion_date ? $task->completion_date->setTimezone($omskTimezone)->format('d.m.Y H:i') : 'N/A' }}
    </td>
    <td>
        {{ $task->completed_at ? $task->completed_at->setTimezone($omskTimezone)->format('d.m.Y H:i') : 'N/A' }}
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
    <td>
        <span class="{{ $analyticsClass }}">{{ $analyticsStatus }}</span>
    </td>
    <td>{{ $task->completed_at ? $task->completed_at->setTimezone($omskTimezone)->format('d.m.Y') : '-' }}</td>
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
