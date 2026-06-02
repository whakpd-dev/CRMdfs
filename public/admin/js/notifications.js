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
                    <div class="notification-title" style="white-space: pre-line;">${titleHtml}</div>
                    <p class="sub-text text-muted">${item.ago}</p>
                </div>
            </div>`;
    }

    function updateDropdown(data) {
        notifyAboutNewItems(data.items || []);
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

    function showToast(options) {
        if (!window.Swal) return;

        Swal.fire(Object.assign({
            toast: true,
            position: 'top-end',
            showConfirmButton: false,
            timer: 4500,
            timerProgressBar: true,
            didOpen: enableSwipeToDismiss,
        }, options));
    }

    function enableSwipeToDismiss(popup) {
        if (!popup) return;

        let startX = 0;
        let startY = 0;
        const threshold = 50;

        popup.style.touchAction = 'pan-y';
        popup.style.transition = 'transform 0.15s ease, opacity 0.15s ease';

        popup.addEventListener('touchstart', function (e) {
            const touch = e.changedTouches[0];
            startX = touch.clientX;
            startY = touch.clientY;
        }, { passive: true });

        popup.addEventListener('touchmove', function (e) {
            const touch = e.changedTouches[0];
            const dx = touch.clientX - startX;
            const dy = touch.clientY - startY;

            if (Math.abs(dx) > Math.abs(dy) && dx > 0) {
                popup.style.transform = 'translateX(' + dx + 'px)';
                popup.style.opacity = String(Math.max(0.25, 1 - dx / 180));
            } else if (dy < 0 && Math.abs(dy) > Math.abs(dx)) {
                popup.style.transform = 'translateY(' + dy + 'px)';
                popup.style.opacity = String(Math.max(0.25, 1 + dy / 180));
            }
        }, { passive: true });

        popup.addEventListener('touchend', function (e) {
            const touch = e.changedTouches[0];
            const dx = touch.clientX - startX;
            const dy = touch.clientY - startY;
            const swipeRight = dx > threshold && Math.abs(dx) > Math.abs(dy);
            const swipeUp = dy < -threshold && Math.abs(dy) > Math.abs(dx);

            if (swipeRight || swipeUp) {
                Swal.close();
                return;
            }

            popup.style.transform = '';
            popup.style.opacity = '';
        }, { passive: true });
    }

    function notifyAboutNewItems(items) {
        if (!items.length) return;

        const storageKey = 'lastSeenNotificationId';
        const previousMax = parseInt(localStorage.getItem(storageKey) || '0', 10);
        const maxId = Math.max.apply(null, items.map(item => parseInt(item.id, 10) || 0));
        const newItems = previousMax > 0
            ? items.filter(item => (parseInt(item.id, 10) || 0) > previousMax && !item.read_at)
            : [];

        if (maxId > previousMax) {
            localStorage.setItem(storageKey, String(maxId));
        }

        if (!newItems.length) return;

        const latest = newItems[0];
        const titleHtml = latest?.data?.title || 'Новое уведомление';
        const plainTitle = $('<div>').html(titleHtml).text().trim();

        if (window.Swal) {
            showToast({
                icon: 'info',
                html: `<div style="white-space: pre-line; text-align: left;">${$('<div>').text(plainTitle).html()}</div>`,
                target: document.body,
            });
        }

        if ('Notification' in window && Notification.permission === 'granted') {
            new Notification('Новое действие по задаче', { body: plainTitle });
        } else if ('Notification' in window && Notification.permission === 'default') {
            Notification.requestPermission();
        }

        window.dispatchEvent(new CustomEvent('tasker:new-notifications', {
            detail: { items: newItems }
        }));
    }

    // Redirect to task URL from parsed title (fallback to task_id) + preserve return url
    $(document).on('click', '#notif-list .dropdown-item', function (e) {
        let url = $(this).data('task-url');
        const id = $(this).data('id');
        const taskId = $(this).data('task-id');
        const returnTo = `${window.location.pathname}${window.location.search}${window.location.hash}`;

        const navigate = function (targetUrl) {
            if (!targetUrl) return;

            const taskIdFromUrl = (function (url) {
                const match = String(url).match(/(?:[?&]task_id=|\/tasks\/)(\d+)/);
                return match ? match[1] : null;
            })(targetUrl);

            if (taskIdFromUrl && typeof openTaskModalFromPage === 'function' && typeof isDashboardPage === 'function' && isDashboardPage()) {
                openTaskModalFromPage(taskIdFromUrl);
                return;
            }

            const glue = targetUrl.includes('?') ? '&' : '?';
            window.location.href = `${targetUrl}${glue}return_to=${encodeURIComponent(returnTo)}`;
        };

        const markRead = function (onDone) {
            if (!id) {
                onDone();
                return;
            }
            $.ajax({
                url: `${baseURl}/notifications/${id}/read`,
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': csrfToken },
            }).always(onDone);
        };

        // Normalize bare /tasks/{id} paths to query-param form so the kanban page opens
        if (url) {
            const match = url.match(/\/tasks\/(\d+)\s*$/);
            if (match) {
                url = `${baseURl}/tasks?task_id=${match[1]}`;
            }
            e.preventDefault();
            markRead(() => navigate(url));
        } else if (taskId) {
            e.preventDefault();
            markRead(() => navigate(`${baseURl}/tasks?task_id=${taskId}`));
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
                showToast({
                    icon: 'success',
                    title: 'Все уведомления отмечены как прочитанные',
                    timer: 1500,
                });
            })
            .fail(() => {
                showToast({
                    icon: 'error',
                    title: 'Не удалось отметить уведомления',
                    timer: 2000,
                });
            })
            .always(() => {
                $btn.prop('disabled', false).removeClass('disabled');
            });
    });

    $(document).ready(function () {
        loadNotifications();
        setInterval(loadNotifications, 15000);
    });
})(jQuery);
