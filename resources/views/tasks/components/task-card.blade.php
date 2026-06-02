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
                <div class="text-primary small d-flex align-items-center flex-wrap">
                    <span class="font-weight-bold">{{ $task->completion_date->format('d.m.Y') }}</span>
                    <a href="{{ route('tasks.show', $task) }}" class="ml-2 task-number-link"
                        onclick="event.stopPropagation();" title="Открыть ссылку на задачу">
                        {{ $task->display_number }}
                    </a>
                </div>
            @else
                <div class="text-primary small d-flex align-items-center">
                    <a href="{{ route('tasks.show', $task) }}" class="task-number-link"
                        onclick="event.stopPropagation();" title="Открыть ссылку на задачу">
                        {{ $task->display_number }}
                    </a>
                </div>
            @endif
            <div class="d-flex justify-content-between align-items-start mb-1">
                <h6 class="mb-0 ">{{ $task->title }}</h6>
                @if (($task->unread_actions_count ?? 0) > 0)
                    <button type="button" class="task-action-indicator" onclick="event.stopPropagation();"
                        data-toggle="popover" data-html="true" data-trigger="manual" data-placement="top"
                        title="Новые действия"
                        data-content="{!! e(collect($task->recent_actions ?? [])->map(fn($action) => '<div class=\"small mb-2\">'.strip_tags($action['title']).'<br><span class=\"text-muted\">'.$action['ago'].'</span></div>')->join('')) !!}">
                        🔥 <span class="badge badge-danger">{{ $task->unread_actions_count }}</span>
                    </button>
                @endif
            </div>
            @if($task->labels && $task->labels->count())
                <div class="d-flex flex-wrap gap-1 mt-1">
                    @foreach($task->labels as $label)
                        <span class="badge py-1 px-2" style="background-color: {{ $label->color }}; color: #fff; font-size: 10px; border-radius: 4px;">{{ $label->name }}</span>
                    @endforeach
                </div>
            @endif
        </div>


    </div>
    <!-- User Avatars Footer -->
    <div class="task-users-footer mt-2 d-flex align-items-center justify-content-between">
        @php
            $displayedUsers = collect();
            $allUsers = collect();

            // Add creator (task.user)
            if ($task->user) {
                $allUsers->push(['user' => $task->user, 'role' => 'creator']);
            }

            // Add all responsibles (from pivot), fallback to single responsible
            $responsibles = $task->relationLoaded('responsibles') && $task->responsibles->isNotEmpty()
                ? $task->responsibles
                : collect($task->responsible ? [$task->responsible] : []);
            foreach ($responsibles as $resp) {
                $isAlreadyAdded = $allUsers->contains(fn($item) => $item['user']->id === $resp->id);
                if (!$isAlreadyAdded) {
                    $allUsers->push(['user' => $resp, 'role' => 'responsible']);
                }
            }

            // Add observers (excluding creator and responsible)
            if ($task->observers) {
                foreach ($task->observers as $observer) {
                    $isAlreadyAdded = $allUsers->contains(function ($item) use ($observer) {
                        return $item['user']->id === $observer->id;
                    });

                    if (!$isAlreadyAdded) {
                        $allUsers->push(['user' => $observer, 'role' => 'observer']);
                    }
                }
            }
        @endphp

        @php
            $creator = $allUsers->where('role', 'creator')->first();
            $responsible = $allUsers->where('role', 'responsible')->first();
            $observers = $allUsers->where('role', 'observer');
        @endphp

        {{-- Creator Avatar --}}
        @if ($creator)
            <div class="user-avatar-container" data-toggle="tooltip" data-placement="top"
                data-original-title="{{ $creator['user']->name }} {{ $creator['user']->surname }}{{ $creator['user']->position ? ' - ' . $creator['user']->position : '' }}">
                @php
                    $avatarUrl = $creator['user']->getFirstMediaUrl('users');
                    if (empty($avatarUrl)) {
                        $avatarUrl = customAsset('factory/profile.jpg');
                    }
                @endphp
                <img src="{{ $avatarUrl }}" alt="{{ $creator['user']->name }}" class="user-avatar creator-avatar">
            </div>
        @endif

        {{-- Chevron separator (only after creator) --}}
        @if ($creator && ($responsible || $observers->count() > 0))
            <i data-feather="chevron-right" class="user-separator mx-1"></i>
        @endif

        {{-- Grouped Responsible + Observers (Audi-style cluster) --}}
        @if ($responsible || $observers->count() > 0)
            <div class="user-group-cluster">
                {{-- Responsible Avatar --}}
                @if ($responsible)
                    <div class="user-avatar-container" data-toggle="tooltip" data-placement="top"
                        data-original-title="{{ $responsible['user']->name }} {{ $responsible['user']->surname }}{{ $responsible['user']->position ? ' - ' . $responsible['user']->position : '' }}">
                        @php
                            $avatarUrl = $responsible['user']->getFirstMediaUrl('users');
                            if (empty($avatarUrl)) {
                                $avatarUrl = customAsset('factory/profile.jpg');
                            }
                        @endphp
                        <img src="{{ $avatarUrl }}" alt="{{ $responsible['user']->name }}"
                            class="user-avatar responsible-avatar">
                    </div>
                @endif

                {{-- Observer Avatars --}}
                @foreach ($observers as $observerItem)
                    <div class="user-avatar-container" data-toggle="tooltip" data-placement="top"
                        data-original-title="{{ $observerItem['user']->name }} {{ $observerItem['user']->surname }}{{ $observerItem['user']->position ? ' - ' . $observerItem['user']->position : '' }}">
                        @php
                            $avatarUrl = $observerItem['user']->getFirstMediaUrl('users');
                            if (empty($avatarUrl)) {
                                $avatarUrl = customAsset('factory/profile.jpg');
                            }
                        @endphp
                        <img src="{{ $avatarUrl }}" alt="{{ $observerItem['user']->name }}"
                            class="user-avatar observer-avatar">
                    </div>
                @endforeach
            </div>
        @endif

        <a href="{{ route('tasks.create', ['copy_from' => $task->id]) }}" class="copy-task-btn" title="Копировать задачу" onclick="event.stopPropagation();">
            <i data-feather="copy" class="icon-sm"></i>
        </a>
    </div>
</div>
