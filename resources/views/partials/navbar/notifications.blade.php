<li class="nav-item dropdown nav-notifications">
    <a class="nav-link text-light dropdown-toggle position-relative mx-3" href="#" id="notificationDropdown"
        role="button" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
        <i data-feather="bell"></i>
        <span class="count-indicator" id="notif-count" style="display:none;"><span class="count "></span></span>
    </a>
    <div class="dropdown-menu" aria-labelledby="notificationDropdown" style="min-width: 320px;">
        <div class="dropdown-header d-flex flex-column align-items-between justify-content-center">
            <p class="mb-0 font-weight-medium" id="notif-header"></p>
            <div class="">
                <button type="button" class="btn btn-link btn-sm p-0" id="notif-mark-all">Отметить все
                    прочитанными</button>
            </div>
        </div>
        <div class="dropdown-body" style="max-height: 65vh !important; overflow: auto" id="notif-list">
            <p class="text-muted small px-3 mb-2" id="notif-empty">Нет уведомлений</p>
        </div>
        <div class="dropdown-footer d-flex align-items-center justify-content-center">
            <a href="{{ route('notifications.index') }}">Посмотреть все</a>
        </div>
    </div>
</li>
