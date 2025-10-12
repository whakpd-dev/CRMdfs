(function ($) {
    'use strict';

    const dropifyOptions = {
        messages: {
            'default': 'Перетащите файл сюда или кликните',
            'replace': 'Перетащите файл или кликните для замены',
            'remove': 'Удалить',
            'error': 'Упс, что-то пошло не так.'
        }
    };

    function createNewInput(source, fieldName) {
        const $sourceBlock = $(source).closest('.upload-input-wrapper');
        const $clone = $(source).clone();
        $clone.val(''); // clear value
        $clone.prop('disabled', false);
        if (fieldName) $clone.attr('name', fieldName);
        $clone.removeClass('dropify has-preview');

        // Wrap clone into its own block to keep spacing identical
        const $newBlock = $('<div>', { class: 'upload-input-wrapper mb-3' }).append($clone);
        $sourceBlock.after($newBlock);

        // Re-init Dropify on the clone
        $clone.dropify(dropifyOptions);
        bindChange($clone.get(0));
    }

    function buildPreview(file, $container) {
        const mimeType = file.type;
        const $wrapper = $('<div>', {
            class: 'position-relative image-container',
            css: { width: '100px' }
        });

        const $link = $('<a>', {
            href: '#',
            target: '_blank',
            class: 'text-decoration-none'
        });

        const $preview = $('<div>', {
            class: 'file-preview rounded overflow-hidden bg-white shadow-sm',
            css: {
                height: '100px',
                transition: 'all 0.2s ease',
                cursor: 'pointer'
            }
        });

        if (mimeType.startsWith('image/')) {
            const objectUrl = URL.createObjectURL(file);
            $link.attr('href', objectUrl);
            const $imgWrapper = $('<div>', {
                class: 'h-100 d-flex align-items-center justify-content-center'
            }).append(
                $('<img>', {
                    src: objectUrl,
                    alt: file.name,
                    class: 'img-fluid',
                    css: { 'max-height': '100px', 'object-fit': 'cover' }
                })
            );
            $preview.append($imgWrapper);
        } else {
            const $iconArea = $('<div>', {
                class: 'h-100 d-flex flex-column align-items-center justify-content-center p-2'
            }).append(
                $('<span>', { class: 'mb-1', css: { color: '#6c757d' } }).append(
                    $('<i>', { 'data-feather': 'file-text', css: { width: '24px', height: '24px' } })
                ),
                $('<div>', {
                    class: 'small text-center text-truncate w-100',
                    text: file.name.length > 15 ? file.name.slice(0, 12) + '...' : file.name,
                    css: { 'font-size': '0.7rem', color: '#6c757d' }
                })
            );
            $preview.append($iconArea);
        }

        $link.append($preview);
        $wrapper.append($link);
        $container.append($wrapper);
    }

    function bindChange(input) {
        $(input).on('change', function () {
            const $currentInput = $(this);
            const $container = $currentInput.closest('.upload-input-wrapper').next('.uploaded-files');
            if (!$container.length) return;

            Array.from(this.files).forEach((file) => buildPreview(file, $container));

            // Hide entire Dropify wrapper of the filled input
            $currentInput.closest('.dropify-wrapper').addClass('d-none');
            
            // Keep original input enabled so its files submit, but hide UI only

            const fieldName = $currentInput.data('orig-name') || $currentInput.attr('name');
            createNewInput(this, fieldName);

            if (typeof feather !== 'undefined') feather.replace();
        });
    }

    // Progress bar functionality
    function showUploadProgress() {
        $('.upload-progress-container').removeClass('d-none');
        updateProgress(0, 'Подготовка к загрузке...');
    }

    function hideUploadProgress() {
        $('.upload-progress-container').addClass('d-none');
    }

    function updateProgress(percent, text) {
        const $progressBar = $('.progress-bar');
        const $progressText = $('.upload-progress-text');
        
        $progressBar.css('width', percent + '%').attr('aria-valuenow', percent);
        if (text) {
            $progressText.text(text);
        }
    }

    function simulateProgress() {
        let progress = 0;
        const interval = setInterval(() => {
            progress += Math.random() * 15;
            if (progress > 90) {
                progress = 90;
                clearInterval(interval);
                updateProgress(progress, 'Завершение загрузки...');
            } else {
                updateProgress(progress, 'Загрузка файлов...');
            }
        }, 200);
        return interval;
    }

    $(document).ready(function () {
        $('.dropify').each(function () {
            $(this).dropify(dropifyOptions);
            bindChange(this);
        });

        // Handle form submission with progress bar
        $('form[enctype="multipart/form-data"]').on('submit', function(e) {
            const $form = $(this);
            const hasFiles = $form.find('input[type="file"]').get().some(input => input.files.length > 0);
            
            if (hasFiles) {
                showUploadProgress();
                const progressInterval = simulateProgress();
                
                // Store the interval so we can clear it if needed
                $form.data('progress-interval', progressInterval);
                
                // Disable submit button to prevent double submission
                $form.find('button[type="submit"]').prop('disabled', true).text('Загрузка...');
            }
        });

        // Handle form completion (success or error)
        $(window).on('beforeunload', function() {
            const $form = $('form[enctype="multipart/form-data"]');
            const progressInterval = $form.data('progress-interval');
            if (progressInterval) {
                clearInterval(progressInterval);
            }
        });
    });

    // Delete button via delegation
    document.addEventListener('click', function (e) {
        const btn = e.target.closest('.delete-media-btn');
        if (!btn) return;
        e.preventDefault();
        const action = btn.getAttribute('data-action');
        const token = btn.getAttribute('data-csrf');
        if (!confirm('Are you sure you want to delete this file?')) return;
        fetch(action, {
            method: 'DELETE',
            headers: { 'X-CSRF-TOKEN': token, Accept: 'application/json' }
        })
            .then((res) => {
                if (res.ok) {
                    btn.closest('.image-container')?.remove();
                } else {
                    return res.json().then((d) => Promise.reject(d));
                }
            })
            .catch(() => alert('Failed to delete file.'));
    });
})(jQuery);
