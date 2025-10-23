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

    $subtasks = old('subtasks', isset($task) ? $task->subtasks->map(fn($s) => ['title' => $s->title])->toArray() : []);
    if (is_array($subtasks)) {
        foreach ($subtasks as $k => $s) {
            if (is_array($s) && array_key_exists('title', $s)) {
                $subtasks[$k]['title'] = $normalizeStorageUrls($s['title']);
            }
        }
    }
@endphp

<style>
    .subtask-item {
        align-items: center;
        gap: 6px;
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
</style>

<div id="subtasks-list">
    @foreach ($subtasks as $i => $subtask)
        <div class="subtask-item mb-1 d-flex">
            <textarea name="subtasks[{{ $i }}][title]" class="subtask-textarea tinymce2" rows="8"
                placeholder="Название подзадачи">{{ $subtask['title'] ?? '' }}</textarea>
            <button type="button" class="remove-subtask" title="Удалить подзадачу">&times;</button>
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
                wrapper.className = 'subtask-item mb-1 d-flex';
                wrapper.innerHTML = `
                <textarea name="subtasks[${subtaskIndex}][title]" class="subtask-textarea tinymce2" rows="8" placeholder="Название подзадачи"></textarea>
                <button type="button" class="remove-subtask" title="Удалить подзадачу">&times;</button>
            `;
                subtasksList.appendChild(wrapper);
                subtaskIndex++;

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
                    e.target.parentElement.remove();
                }
            });
        });
    </script>
@endpush
