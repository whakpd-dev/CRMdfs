<div class="d-flex flex-row">
    <div class="dropdown">

        <button class="btn p-0" type="button" id="dropdownMenuButton3" data-toggle="dropdown" aria-haspopup="true"
            aria-expanded="false">
            <i class="icon-lg text-muted pb-3px" data-feather="more-horizontal"></i>
        </button>
        <div class="dropdown-menu" aria-labelledby="dropdownMenuButton3">
            {{-- edit section --}}
            @if (!$task->schedule()?->exists() && !$task->is_reviewed)
                <form action="{{ route('tasks.complete', $task) }}" method="POST" style="display:inline;">
                    @csrf
                    <button type="submit" class="dropdown-item d-flex align-items-center text-success"
                        style="background:none; border:none; width:100%;">
                        <i data-feather="check" class="icon-sm mr-2 text-success"></i>
                        <span class="">Завершить</span>
                    </button>
                </form>
            @endif


            <a class="dropdown-item d-flex align-items-center" href="">
                <i data-feather="eye" class="icon-sm mr-2"></i>
                Show page (:TODO)
            </a>
            {{-- @can('edit_administrators') --}}
            @if (!$task->schedule_id)
                <a href="{{ route('tasks.edit', $task) }}" class="dropdown-item d-flex align-items-center">
                    <i data-feather="edit-2" class="icon-sm mr-2"></i>
                    <span class="">Изменить</span>
                </a>
            @endif



            <a href="{{ route('tasks.create') }}?observers={{ $task->observers->pluck('id')->join(',') }}&responsible_id={{ $task->responsible_id }}&title={{ $task->title }}&departments={{ $task->departments->pluck('id')->join(',') }}"
                class="dropdown-item d-flex align-items-center">
                <i data-feather="copy" class="icon-sm mr-2"></i>
                <span class="">Копировать</span>
            </a>





            {{-- @endcan --}}
            {{-- @can('delete_administrators') --}}
            <button class="dropdown-item d-flex align-items-center" type="button" data-toggle="modal"
                data-target="#deleteModal" data-task="{{ $task->id }}" data-name="{{ $task->title }}">
                <i data-feather="trash" class="icon-sm mr-2"></i>
                <span class="">Удалить</span>
            </button>
            {{-- @endcan --}}
        </div>
    </div>
</div>
