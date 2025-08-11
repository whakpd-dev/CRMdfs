<div class="task-card kanban-card-{{ $task->priority }} mb-4 {{ isset($can_change_status) && !$can_change_status ? 'task-status-locked' : '' }}"
    data-id="{{ $task->id }}" data-status="{{ $task->status }}"
    data-can-change-status="{{ isset($can_change_status) ? ($can_change_status ? 'true' : 'false') : 'true' }}"
    data-needs-review="{{ $task->needs_review }}" data-user-id="{{ $task->user_id }}"
    data-is-admin="{{ $is_admin ? 'true' : 'false' }}">
    <div class="d-flex align-items-center ">
        <div class="task-status-circle mr-3">
            @if ($can_complete)
                <div class="circle bg-white status-circle-clickable d-flex align-items-center justify-content-center position-relative"
                    style="cursor: pointer;">
                    <i data-feather="check" class="icon icon-sm absolute-center hover-icon"></i>
                </div>
            @endif
        </div>
        <div class="task-content flex-grow-1">
            @if ($task->completion_date)
                <div class="text-primary small d-flex align-items-center">
                    <span class=" font-weight-bold">{{ $task->completion_date->format('d.m.Y') }}</span>
                </div>
            @endif
            <div class="d-flex justify-content-between align-items-start mb-1">
                <h6 class="mb-0 ">{{ $task->title }}</h6>
            </div>

        </div>
    </div>
</div>
