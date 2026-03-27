(function ($) {
    const NOTIF_LIMIT = 6;
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;

    const baseURl = document.querySelector('meta[name="base-url"]')?.content;

    function buildItem(item) {
        const readClass = item.read_at ? '' : 'font-weight-bold';
        // Extract task URL from title anchor, if present
        const titleHtml = item?.data?.title || '...';
        let taskUrl = '';
        try {
            const $tmp = $('<div>').html(titleHtml);
            const $a = $tmp.find('a').first();
            if ($a.length) {
                taskUrl = $a.attr('href') || '';
            }
        } catch (e) {
            // no-op
        }
        return `
            <div style="cursor: pointer;" class="dropdown-item  ${readClass}" data-id="${item.id}" data-task-id="${item.data.task_id ?? ''}" data-task-url="${taskUrl}">
                <div class="icon"><i data-feather="alert-circle"></i></div>
                <div class="content">
                    <div>${titleHtml}</div>
                    <p class="sub-text text-muted">${item.ago}</p>
                </div>
            </div>`;
    }

    function updateDropdown(data) {
        const count = data.unread_count;
        const $countIndicator = $('#notif-count');
        if (count > 0) {
            $countIndicator.show().find('.count').text(count);
        } else {
            $countIndicator.hide();
        }
        $('#notif-header').text(count > 0 ? `${count} новых уведомлений` : '');

        // Enable/disable "mark all" button based on unread count
        const $markAllBtn = $('#notif-mark-all');
        if (count > 0) {
            $markAllBtn.prop('disabled', false).removeClass('disabled');
        } else {
            $markAllBtn.prop('disabled', true).addClass('disabled');
        }

        const $list = $('#notif-list');
        const $empty = $('#notif-empty');
        $list.empty();
        if (data.items.length === 0) {
            $empty.show();
        } else {
            $empty.hide();
            data.items.forEach(i => $list.append(buildItem(i)));
            feather.replace();
        }
    }

    function loadNotifications() {
        $.getJSON(baseURl + '/notifications/dropdown')
            .done(updateDropdown)
            .fail(() => console.error('Failed to load notifications'));
    }

    $(document).on('click', '.notif-item', function (e) {
        e.preventDefault();
        const id = $(this).data('id');
        const taskId = $(this).data('task-id');
        if (!id) return;
        $.ajax({
            url: `${baseURl}/notifications/${id}/read`,
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': csrfToken },
        }).always(() => {
            window.location.href = `${baseURl}/tasks?task_id=${taskId}`;
        });
    });

    // Redirect to task URL from parsed title (fallback to task_id)
    $(document).on('click', '#notif-list .dropdown-item', function (e) {
        let url = $(this).data('task-url');
        const taskId = $(this).data('task-id');
        // Normalize bare /tasks/{id} paths to query-param form so the kanban page opens
        if (url) {
            const match = url.match(/\/tasks\/(\d+)\s*$/);
            if (match) {
                url = `${baseURl}/tasks?task_id=${match[1]}`;
            }
            e.preventDefault();
            window.location.href = url;
        } else if (taskId) {
            e.preventDefault();
            window.location.href = `${baseURl}/tasks?task_id=${taskId}`;
        }
    });

    // Mark all as read
    $(document).on('click', '#notif-mark-all', function (e) {
        e.preventDefault();
        e.stopPropagation();
        const $btn = $(this);
        if ($btn.prop('disabled')) return;

        $btn.prop('disabled', true).addClass('disabled');

        $.ajax({
            url: `${baseURl}/notifications/read-all`,
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': csrfToken },
        })
            .done(() => {
                loadNotifications();
                if (window.Swal) {
                    Swal.fire({
                        toast: true,
                        position: 'top-end',
                        icon: 'success',
                        title: 'Все уведомления отмечены как прочитанные',
                        showConfirmButton: false,
                        timer: 1500,
                        timerProgressBar: true,
                    });
                }
            })
            .fail(() => {
                if (window.Swal) {
                    Swal.fire({
                        toast: true,
                        position: 'top-end',
                        icon: 'error',
                        title: 'Не удалось отметить уведомления',
                        showConfirmButton: false,
                        timer: 2000,
                        timerProgressBar: true,
                    });
                } else {
                    console.error('Failed to mark all as read');
                }
            })
            .always(() => {
                $btn.prop('disabled', false).removeClass('disabled');
            });
    });

    $(document).ready(function () {
        loadNotifications();
        setInterval(loadNotifications, 60000); // 60s
    });
})(jQuery);
