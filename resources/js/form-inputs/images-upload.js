import $ from 'jquery';
import Dropify from 'dropify';

/**
 * Initialises Dropify inputs with append/re-upload support.
 * Whenever a user selects files, the input is frozen and a fresh one is
 * appended so the form can send all FileList objects together.
 */
export default function initImagesUpload() {
    const dropifyOptions = {
        messages: {
            'default': 'Перетащите файл сюда или кликните',
            'replace': 'Перетащите файл или кликните для замены',
            'remove': 'Удалить',
            'error': 'Упс, что-то пошло не так.'
        }
    };

    /**
     * Creates a new file input element cloned from a template
     * @param {HTMLElement} source original input to copy attributes from
     */
    function createNewInput(source) {
        const $clone = $(source).clone();
        $clone.val(''); // clear value
        $clone.removeClass('dropify has-preview');
        $clone.closest('.dropify-wrapper').remove(); // remove cloned wrapper if any

        // Insert after the gallery container so previews stay grouped
        const $wrapper = $('<div>', { class: 'my-3' }).append($clone);
        $(source).closest('.my-3').after($wrapper);

        // enable multiple attribute safety (already present in source)
        $clone.dropify(dropifyOptions);

        // Bind change handler again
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
            const $container = $currentInput.closest('.my-3').next('.uploaded-files');
            if (!$container.length) return;

            Array.from(this.files).forEach((file) => buildPreview(file, $container));

            // Freeze current input so its FileList is preserved but user can't modify it
            $currentInput.addClass('d-none');
            $currentInput.prop('disabled', true);
            $currentInput.removeAttr('name'); // prevent duplicate name submission

            // create new input for next selection
            createNewInput(this);

            // Refresh feather icons
            if (typeof feather !== 'undefined') feather.replace();
        });
    }

    // Initialise existing inputs
    $('.dropify').each(function () {
        $(this).dropify(dropifyOptions);
        bindChange(this);
    });

    // Deletion with event delegation (handles dynamic elements)
    document.addEventListener('click', function (e) {
        const btn = e.target.closest('.delete-media-btn');
        if (!btn) return;
        e.preventDefault();
        const action = btn.getAttribute('data-action');
        const token = btn.getAttribute('data-csrf');
        if (!confirm('Are you sure you want to delete this file?')) return;
        fetch(action, {
            method: 'DELETE',
            headers: {
                'X-CSRF-TOKEN': token,
                Accept: 'application/json'
            }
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
}

// Auto-init when loaded via Vite
$(document).ready(initImagesUpload);
