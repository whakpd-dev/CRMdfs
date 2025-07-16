(function ($) {
    const NOTIF_LIMIT = 6;
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;

    const baseURl = document.querySelector('meta[name="base-url"]')?.content;

    function buildItem(item) {
        const readClass = item.read_at ? '' : 'font-weight-bold';
        console.log(item);
        return `
            <div  class="dropdown-item  ${readClass}" data-id="${item.id}" data-task-id="${item.data.task_id ?? ''}">
                <div class="icon"><i data-feather="alert-circle"></i></div>
                <div class="content">
                    <div>${item.data.title || '...'}</div>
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

    $(document).ready(function () {
        loadNotifications();
        setInterval(loadNotifications, 60000); // 60s
    });
})(jQuery);
