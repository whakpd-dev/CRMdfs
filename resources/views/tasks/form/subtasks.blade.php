@php
    $appUrl = rtrim(config('app.url'), '/');
    $normalizeStorageUrls = function ($html) use ($appUrl) {
        if (!is_string($html) || $html === '') {
            return $html;
        }
        // Convert src/href and TinyMCE data-mce-* starting with ./, ../, or / before storage to absolute using APP URL
        // Matches: storage/... | /storage/... | ./storage/... | ../storage/... | ../../storage/...
        $html = preg_replace(
            '/\b(src|href|data-mce-src|data-mce-href)\s*=\s*"(?:(?:\.{1,2}\/|\/)*?)storage\/([^"]*)"/i',
            '$1="' . $appUrl . '/storage/$2"',
            $html,
        );
        $html = preg_replace(
            "/\b(src|href|data-mce-src|data-mce-href)\s*=\s*'(?:\.{1,2}\/|\/)*?storage\/([^']*)'/i",
            '$1=\'' . $appUrl . '/storage/$2\'',
            $html,
        );
        return $html;
    };

    $copySource = $copySource ?? null;
    if (isset($task)) {
        $subtasks = old('subtasks', $task->subtasks->map(fn($s) => [
            'id' => $s->id,
            'title' => $s->title,
            'sort_order' => $s->sort_order,
            'requires_media_confirmation' => $s->requires_media_confirmation,
        ])->toArray());
    } elseif ($copySource && $copySource->subtasks->isNotEmpty()) {
        $subtasks = old('subtasks', $copySource->subtasks->map(fn($s) => [
            'title' => $s->title,
            'requires_media_confirmation' => $s->requires_media_confirmation,
        ])->toArray());
    } else {
        $subtasks = old('subtasks', []);
    }
    if (is_array($subtasks)) {
        foreach ($subtasks as $k => $s) {
            if (is_array($s) && array_key_exists('title', $s)) {
                $subtasks[$k]['title'] = $normalizeStorageUrls($s['title']);
            }
        }
    }
@endphp

<style>
    .subtask-row {
        display: flex;
        align-items: flex-start;
        flex-wrap: nowrap;
        gap: 8px;
    }

    .subtask-editor-wrap {
        flex: 1 1 0;
        min-width: 0;
    }

    .subtask-controls {
        flex: 0 0 auto;
        display: flex;
        flex-direction: column;
        align-items: center;
        padding-top: 4px;
    }

    .subtask-controls-move {
        display: flex;
        flex-direction: column;
        gap: 4px;
    }

    /* TinyMCE lives next to textarea inside the wrap — keep editor within column */
    .subtask-editor-wrap .tox.tox-tinymce {
        margin: 0;
    }

    .subtask-item {
        margin-bottom: 1rem;
    }

    .subtask-textarea {
        border: none;
        border-bottom: 1px solid #ccc;
        border-radius: 0;
        background: transparent;
        font-size: 0.95rem;
        padding: 4px 0 2px 0;
        resize: none;
        box-shadow: none;
        width: 100%;
        min-height: 28px;
        transition: border-color 0.2s;
    }

    .subtask-textarea:focus {
        outline: none;
        border-bottom: 1.5px solid #007bff;
        background: #f8f9fa;
    }

    .subtask-textarea.is-invalid {
        border-bottom: 1.5px solid #dc3545;
    }

    .remove-subtask {
        border: none;
        background: none;
        color: #c00;
        font-size: 1.25rem;
        line-height: 1;
        padding: 0 6px;
        cursor: pointer;
        opacity: 0.7;
        transition: color 0.2s, opacity 0.2s;
    }

    .remove-subtask:hover {
        color: #fff;
        background: #dc3545;
        border-radius: 50%;
        opacity: 1;
    }

    .subtask-error {
        color: #dc3545;
        font-size: 0.875rem;
        margin-top: 0.25rem;
        display: block;
    }
</style>

<div id="subtasks-list">
    @foreach ($subtasks as $i => $subtask)
        <div class="subtask-item mb-3">
            @if(isset($subtask['id']))
                <input type="hidden" name="subtasks[{{ $i }}][id]" value="{{ $subtask['id'] }}">
            @endif
            <input type="hidden" class="subtask-sort-order" name="subtasks[{{ $i }}][sort_order]" value="{{ $subtask['sort_order'] ?? ($i + 1) }}">
            <div class="subtask-row">
                <div class="subtask-editor-wrap">
                    <textarea name="subtasks[{{ $i }}][title]" class="subtask-textarea tinymce2" rows="8"
                        placeholder="Название подзадачи">{{ $subtask['title'] ?? '' }}</textarea>
                </div>
                <div class="subtask-controls">
                    <div class="subtask-controls-move">
                        <button type="button" class="btn btn-outline-secondary btn-sm move-subtask-up px-2" title="Поднять">↑</button>
                        <button type="button" class="btn btn-outline-secondary btn-sm move-subtask-down px-2" title="Опустить">↓</button>
                    </div>
                    <button type="button" class="remove-subtask mt-2" title="Удалить подзадачу">&times;</button>
                </div>
            </div>
            <div class="d-flex align-items-center mt-2">
                <label class="mb-0 mr-3">Требует медиа подтверждения</label>
                <div class="custom-control custom-switch">
                    <input type="checkbox" name="subtasks[{{ $i }}][requires_media_confirmation]" class="custom-control-input" id="subtask-toggle-{{ $i }}" value="1"
                        {{ old("subtasks.{$i}.requires_media_confirmation", $subtask['requires_media_confirmation'] ?? false) ? 'checked' : '' }}>
                    <label class="custom-control-label" for="subtask-toggle-{{ $i }}"></label>
                </div>
            </div>
            <span class="subtask-error" style="display: none;">Введите текст подзадачи</span>
        </div>
    @endforeach
</div>

<button type="button" id="add-subtask" class="btn btn-link p-0 mt-2" style="font-size:0.97rem;">+ Добавить
    подзадачу</button>

@push('js')
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            let subtasksList = document.getElementById('subtasks-list');
            let addBtn = document.getElementById('add-subtask');
            let subtaskIndex = {{ count($subtasks) }};

            // Initialize TinyMCE for existing subtasks on page load
            if (typeof tinymce !== 'undefined') {
                if (document.querySelectorAll('#subtasks-list textarea.tinymce2').length) {
                    tinymce.init({
                        selector: '#subtasks-list textarea.tinymce2',
                        height: 400,
                        theme: 'silver',
                        language: 'ru',
                        browser_spellcheck: true,
                        contextmenu: false,
                        plugins: [
                            'lists advlist image paste link',
                        ],
                        menubar: false,
                        statusbar: false,
                        branding: false,
                        block_formats: 'Paragraph=p; Heading 1=h1; Heading 2=h2; Heading 3=h3',
                        forced_root_block: 'p',
                        toolbar: 'undo redo | formatselect | bold italic forecolor backcolor | alignleft aligncenter alignright alignjustify | bullist numlist outdent indent',
                        paste_data_images: true,
                        automatic_uploads: true,
                        images_upload_handler: function(blobInfo, success, failure, progress) {
                            var xhr = new XMLHttpRequest();
                            xhr.open('POST', '{{ route('editor.images.upload') }}');
                            xhr.setRequestHeader('X-CSRF-TOKEN', '{{ csrf_token() }}');
                            xhr.upload.onprogress = function(e) {
                                if (e.lengthComputable && progress) {
                                    progress(e.loaded / e.total * 100);
                                }
                            };
                            xhr.onload = function() {
                                if (xhr.status < 200 || xhr.status >= 300) {
                                    failure('HTTP Error: ' + xhr.status);
                                    return;
                                }
                                try {
                                    var json = JSON.parse(xhr.responseText);
                                    if (!json || typeof json.location !== 'string') {
                                        failure('Invalid JSON: ' + xhr.responseText);
                                        return;
                                    }
                                    success(json.location);
                                    setTimeout(function() {
                                        if (window.__wrapEditorImages) {
                                            window.__wrapEditorImages(tinymce.activeEditor);
                                        }
                                    }, 0);
                                } catch (err) {
                                    failure('Parse Error: ' + err.message);
                                }
                            };
                            xhr.onerror = function() {
                                failure('Image upload failed due to a XHR Transport error.');
                            };
                            var formData = new FormData();
                            formData.append('file', blobInfo.blob(), blobInfo.filename());
                            xhr.send(formData);
                        },
                        content_style: 'img{max-width:100%;max-height:200px;width:auto;height:auto;cursor:zoom-in;} a{word-break:break-word;}',
                        setup: function(editor) {
                            function wrapImagesInLinks(ed) {
                                try {
                                    var body = ed.getBody();
                                    if (!body) return;
                                    var imgs = body.querySelectorAll('img');
                                    imgs.forEach(function(img) {
                                        // Add inline styling to persist in saved content
                                        img.style.maxWidth = '100%';
                                        img.style.maxHeight = '200px';
                                        img.style.width = 'auto';
                                        img.style.height = 'auto';
                                        img.style.cursor = 'zoom-in';

                                        if (!img.closest('a') && img.src && !img.src.startsWith(
                                                'blob:')) {
                                            var a = ed.getDoc().createElement('a');
                                            a.href = img.src;
                                            a.target = '_blank';
                                            a.rel = 'noopener';
                                            img.parentNode.insertBefore(a, img);
                                            a.appendChild(img);
                                        }
                                    });
                                } catch (e) {
                                    /* noop */
                                }
                            }

                            window.__wrapEditorImages = wrapImagesInLinks;

                            editor.on('keydown', function(e) {
                                if (e.key === 'Tab' || e.keyCode === 9) {
                                    if (e.shiftKey) {
                                        editor.execCommand('Outdent');
                                    } else {
                                        editor.execCommand('Indent');
                                    }
                                    e.preventDefault();
                                }
                            });

                            editor.on('PastePostProcess', function() {
                                wrapImagesInLinks(editor);
                            });
                            editor.on('SetContent', function() {
                                wrapImagesInLinks(editor);
                            });
                            editor.on('init', function() {
                                wrapImagesInLinks(editor);
                            });
                        },
                        content_css: []
                    });
                }
            }

            addBtn.addEventListener('click', function() {
                let wrapper = document.createElement('div');
                wrapper.className = 'subtask-item mb-3';
                wrapper.innerHTML = `
                <input type="hidden" class="subtask-sort-order" name="subtasks[${subtaskIndex}][sort_order]" value="${subtaskIndex + 1}">
                <div class="subtask-row">
                    <div class="subtask-editor-wrap">
                        <textarea name="subtasks[${subtaskIndex}][title]" class="subtask-textarea tinymce2" rows="8" placeholder="Название подзадачи"></textarea>
                    </div>
                    <div class="subtask-controls">
                        <div class="subtask-controls-move">
                            <button type="button" class="btn btn-outline-secondary btn-sm move-subtask-up px-2" title="Поднять">↑</button>
                            <button type="button" class="btn btn-outline-secondary btn-sm move-subtask-down px-2" title="Опустить">↓</button>
                        </div>
                        <button type="button" class="remove-subtask mt-2" title="Удалить подзадачу">&times;</button>
                    </div>
                </div>
                <div class="d-flex align-items-center mt-2">
                    <label class="mb-0 mr-3">Требует медиа подтверждения</label>
                    <div class="custom-control custom-switch">
                        <input type="checkbox" name="subtasks[${subtaskIndex}][requires_media_confirmation]" class="custom-control-input" id="subtask-toggle-${subtaskIndex}" value="1">
                        <label class="custom-control-label" for="subtask-toggle-${subtaskIndex}"></label>
                    </div>
                </div>
                <span class="subtask-error" style="display: none;">Введите текст подзадачи</span>
            `;
                subtasksList.appendChild(wrapper);
                subtaskIndex++;
                refreshSubtaskOrder();

                // Initialize TinyMCE only for the newly added textarea to avoid re-initializing existing ones
                if (typeof tinymce !== 'undefined') {
                    const el = wrapper.querySelector('textarea.tinymce2');
                    if (el && !tinymce.get(el.id)) {
                        tinymce.init({
                            target: el,
                            height: 400,
                            theme: 'silver',
                            language: 'ru',
                            browser_spellcheck: true,
                            contextmenu: false,
                            plugins: [
                                'lists advlist image paste link',
                            ],
                            menubar: false,
                            statusbar: false,
                            branding: false,
                            block_formats: 'Paragraph=p; Heading 1=h1; Heading 2=h2; Heading 3=h3',
                            forced_root_block: 'p',
                            toolbar: 'undo redo | formatselect | bold italic forecolor backcolor | alignleft aligncenter alignright alignjustify | bullist numlist outdent indent',
                            paste_data_images: true,
                            automatic_uploads: true,
                            images_upload_handler: function(blobInfo, success, failure, progress) {
                                var xhr = new XMLHttpRequest();
                                xhr.open('POST', '{{ route('editor.images.upload') }}');
                                xhr.setRequestHeader('X-CSRF-TOKEN', '{{ csrf_token() }}');
                                xhr.upload.onprogress = function(e) {
                                    if (e.lengthComputable && progress) {
                                        progress(e.loaded / e.total * 100);
                                    }
                                };
                                xhr.onload = function() {
                                    if (xhr.status < 200 || xhr.status >= 300) {
                                        failure('HTTP Error: ' + xhr.status);
                                        return;
                                    }
                                    try {
                                        var json = JSON.parse(xhr.responseText);
                                        if (!json || typeof json.location !== 'string') {
                                            failure('Invalid JSON: ' + xhr.responseText);
                                            return;
                                        }
                                        success(json.location);
                                        // Wrap inserted images shortly after insertion
                                        setTimeout(function() {
                                            if (window.__wrapEditorImages) {
                                                window.__wrapEditorImages(tinymce
                                                    .activeEditor);
                                            }
                                        }, 100);
                                    } catch (err) {
                                        failure('Parse Error: ' + err.message);
                                    }
                                };
                                xhr.onerror = function() {
                                    failure(
                                        'Image upload failed due to a XHR Transport error.'
                                        );
                                };
                                var formData = new FormData();
                                formData.append('file', blobInfo.blob(), blobInfo.filename());
                                xhr.send(formData);
                            },
                            content_style: 'img{max-width:100%;max-height:200px;width:auto;height:auto;cursor:zoom-in;} a{word-break:break-word;}',
                            setup: function(editor) {
                                function wrapImagesInLinks(ed) {
                                    try {
                                        var body = ed.getBody();
                                        if (!body) return;
                                        var imgs = body.querySelectorAll('img');
                                        imgs.forEach(function(img) {
                                            // Add inline styling to persist in saved content
                                            img.style.maxWidth = '100%';
                                            img.style.maxHeight = '200px';
                                            img.style.width = 'auto';
                                            img.style.height = 'auto';
                                            img.style.cursor = 'zoom-in';

                                            if (!img.closest('a') && img.src && !img.src
                                                .startsWith(
                                                    'blob:')) {
                                                var a = ed.getDoc().createElement('a');
                                                a.href = img.src;
                                                a.target = '_blank';
                                                a.rel = 'noopener';
                                                img.parentNode.insertBefore(a, img);
                                                a.appendChild(img);
                                            }
                                        });
                                    } catch (e) {
                                        /* noop */
                                    }
                                }

                                // Expose a helper for upload handler
                                window.__wrapEditorImages = wrapImagesInLinks;

                                editor.on('keydown', function(e) {
                                    if (e.key === 'Tab' || e.keyCode === 9) {
                                        if (e.shiftKey) {
                                            editor.execCommand('Outdent');
                                        } else {
                                            editor.execCommand('Indent');
                                        }
                                        e.preventDefault();
                                    }
                                });

                                editor.on('PastePostProcess', function() {
                                    wrapImagesInLinks(editor);
                                });
                                editor.on('SetContent', function() {
                                    wrapImagesInLinks(editor);
                                });
                                editor.on('init', function() {
                                    wrapImagesInLinks(editor);
                                });
                            },
                            content_css: []
                        });
                    }
                }

            });

            subtasksList.addEventListener('click', function(e) {
                if (e.target.classList.contains('remove-subtask')) {
                    e.target.closest('.subtask-item').remove();
                    refreshSubtaskOrder();
                    return;
                }

                if (e.target.classList.contains('move-subtask-up')) {
                    const item = e.target.closest('.subtask-item');
                    const prev = item ? item.previousElementSibling : null;
                    if (item && prev) {
                        syncTinyMce();
                        destroyTinyMceInItem(item);
                        subtasksList.insertBefore(item, prev);
                        initTinyMceInItem(item);
                        refreshSubtaskOrder();
                    }
                    return;
                }

                if (e.target.classList.contains('move-subtask-down')) {
                    const item = e.target.closest('.subtask-item');
                    const next = item ? item.nextElementSibling : null;
                    if (item && next) {
                        syncTinyMce();
                        destroyTinyMceInItem(item);
                        subtasksList.insertBefore(next, item);
                        initTinyMceInItem(item);
                        refreshSubtaskOrder();
                    }
                }
            });

            function syncTinyMce() {
                if (typeof tinymce !== 'undefined') {
                    tinymce.triggerSave();
                }
            }

            function destroyTinyMceInItem(item) {
                if (typeof tinymce === 'undefined') return;
                item.querySelectorAll('textarea.tinymce2').forEach(function(textarea) {
                    const editor = textarea.id ? tinymce.get(textarea.id) : null;
                    if (editor) {
                        editor.save();
                        editor.remove();
                    }
                });
            }

            function initTinyMceInItem(item) {
                if (typeof tinymce === 'undefined') return;
                item.querySelectorAll('textarea.tinymce2').forEach(function(textarea) {
                    if (!textarea.id) {
                        textarea.id = 'subtask-editor-' + Date.now() + '-' + Math.random().toString(16).slice(2);
                    }
                    tinymce.init({
                        target: textarea,
                        height: 400,
                        theme: 'silver',
                        language: 'ru',
                        browser_spellcheck: true,
                        contextmenu: false,
                        plugins: ['lists advlist image paste link'],
                        menubar: false,
                        statusbar: false,
                        branding: false,
                        block_formats: 'Paragraph=p; Heading 1=h1; Heading 2=h2; Heading 3=h3',
                        forced_root_block: 'p',
                        toolbar: 'undo redo | formatselect | bold italic forecolor backcolor | alignleft aligncenter alignright alignjustify | bullist numlist outdent indent',
                        content_style: 'img{max-width:100%;max-height:200px;width:auto;height:auto;cursor:zoom-in;} a{word-break:break-word;}',
                        content_css: []
                    });
                });
            }

            function refreshSubtaskOrder() {
                subtasksList.querySelectorAll('.subtask-item').forEach(function(item, index) {
                    const input = item.querySelector('.subtask-sort-order');
                    if (input) {
                        input.value = index + 1;
                    }
                });
            }

            // Form validation for subtasks
            const form = document.querySelector('form');
            if (form) {
                form.addEventListener('submit', function(e) {
                    let hasEmptySubtask = false;

                    // Get all subtask items
                    const subtaskItems = document.querySelectorAll('#subtasks-list .subtask-item');

                    subtaskItems.forEach(function(item) {
                        const textarea = item.querySelector('textarea.subtask-textarea');
                        const errorSpan = item.querySelector('.subtask-error');

                        if (!textarea) return;

                        let content = '';

                        // Check if TinyMCE is initialized for this textarea
                        const editorId = textarea.id;
                        const editor = editorId ? tinymce.get(editorId) : null;

                        if (editor) {
                            // Get content from TinyMCE editor
                            content = editor.getContent({
                                format: 'text'
                            }).trim();
                        } else {
                            // Fallback to textarea value
                            content = textarea.value.trim();
                        }

                        // Check if content is empty
                        if (content === '' || content === '<p></p>' || content === '<p><br></p>') {
                            hasEmptySubtask = true;
                            textarea.classList.add('is-invalid');
                            if (errorSpan) {
                                errorSpan.style.display = 'block';
                            }

                            // Scroll to first error
                            if (!document.querySelector('.subtask-textarea.is-invalid:first-of-type')) {
                                textarea.scrollIntoView({
                                    behavior: 'smooth',
                                    block: 'center'
                                });
                            }
                        } else {
                            // Clear error state
                            textarea.classList.remove('is-invalid');
                            if (errorSpan) {
                                errorSpan.style.display = 'none';
                            }
                        }
                    });

                    if (hasEmptySubtask) {
                        e.preventDefault();
                        return false;
                    }
                });

                // Clear error on input
                subtasksList.addEventListener('input', function(e) {
                    if (e.target.classList.contains('subtask-textarea')) {
                        const item = e.target.closest('.subtask-item');
                        const errorSpan = item ? item.querySelector('.subtask-error') : null;

                        e.target.classList.remove('is-invalid');
                        if (errorSpan) {
                            errorSpan.style.display = 'none';
                        }
                    }
                });

                // Clear error on TinyMCE change
                if (typeof tinymce !== 'undefined') {
                    document.addEventListener('tinymce-change', function(e) {
                        const editor = e.detail ? e.detail.editor : null;
                        if (editor) {
                            const textarea = document.getElementById(editor.id);
                            if (textarea && textarea.classList.contains('subtask-textarea')) {
                                const item = textarea.closest('.subtask-item');
                                const errorSpan = item ? item.querySelector('.subtask-error') : null;

                                textarea.classList.remove('is-invalid');
                                if (errorSpan) {
                                    errorSpan.style.display = 'none';
                                }
                            }
                        }
                    });
                }
            }
        });
    </script>
@endpush
