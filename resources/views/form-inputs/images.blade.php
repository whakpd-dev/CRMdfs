@php
    $inputName = $inputName ?? 'images';
    $label = $label ?? 'Файлы';
    $required = $required ?? false;
    $inputId = $inputId ?? 'dropify_' . $inputName;
    $multiple = $multiple ?? true;
    $maxFiles = $maxFiles ?? 5;
    $acceptedFiles =
        $acceptedFiles ??
        'image/*,application/pdf,video/*,application/msword,application/vnd.openxmlformats-officedocument.wordprocessingml.document,application/vnd.ms-excel,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet,text/plain';
    $files = $files ?? [];
@endphp

<div class="my-3">
    <label for="{{ $inputId }}">
        {{ $label }}
        @if ($required)
            <span class="required">*</span>
        @endif
    </label>
    <input type="file" id="{{ $inputId }}" name="{{ $inputName }}{{ $multiple ? '[]' : '' }}" class="dropify"
        data-max-file-size="500M"
        data-allowed-file-extensions="jpg jpeg png gif bmp webp tiff svg pdf doc docx xls xlsx ppt pptx txt csv mp4 mov avi wmv flv mkv"
        @if ($multiple) multiple @endif @if ($required) required @endif
        accept="{{ $acceptedFiles }}">
    @if ($errors->has($inputName))
        <div class="invalid-feedback d-block">
            {{ $errors->first($inputName) }}
        </div>
    @endif
</div>
<div class="uploaded-files d-flex flex-wrap gap-3 my-3">
    @isset($files)
        @foreach ($files as $file)
            <div class="position-relative image-container" style="width: 100px;">
                <a href="{{ $file->getUrl() ?? $file->url }}" target="_blank" title="Открыть файл в новой вкладке"
                    class="text-decoration-none">
                    <div class="file-preview rounded overflow-hidden bg-white shadow-sm"
                        style="height: 100px; transition: all 0.2s ease; cursor: pointer;">
                        @if (Str::startsWith($file->mime_type, 'image/'))
                            <div class="h-100 d-flex align-items-center justify-content-center">
                                <img src="{{ $file->getUrl() ?? $file->url }}" alt="{{ $file->file_name }}"
                                    class="img-fluid" style="max-height: 100px; object-fit: cover;">
                            </div>
                        @else
                            <div class="h-100 d-flex flex-column align-items-center justify-content-center p-2">
                                <span class="mb-1" style="color: #6c757d;">
                                    <i data-feather="file-text" style="width: 24px; height: 24px;"></i>
                                </span>
                                <div class="small text-center text-truncate w-100"
                                    style="font-size: 0.7rem; color: #6c757d;">
                                    {{ Str::limit($file->file_name, 15) }}
                                </div>
                            </div>
                        @endif
                    </div>
                </a>
                <div class="position-absolute m-1" style="top:0;right:0;">
                    <button type="button" class="btn-close bg-danger delete-media-btn" data-file-id="{{ $file->id }}"
                        data-action="{{ route('media.destroy', $file->id) }}" data-csrf="{{ csrf_token() }}"
                        style="width: 18px; height: 18px; opacity: 0.8; border-radius: 50%;" aria-label="Delete"
                        title="Удалить файл"></button>
                </div>
            </div>
        @endforeach
    @endisset
</div>

@push('js')
    <script>
        $(document).ready(function() {
            const $inputs = $('.dropify').dropify({
                messages: {
                    'default': 'Перетащите файл сюда или кликните',
                    'replace': 'Перетащите файл или кликните для замены',
                    'remove': 'Удалить',
                    'error': 'Упс, что-то пошло не так.'
                }
            });

            // Custom multi-file preview for every dropify input
            $inputs.on('change', function() {
                const input = this;

                // Hide built-in Dropify single preview
                $(input).closest('.dropify-wrapper').find('.dropify-preview').hide();

                // Locate the corresponding gallery container
                const $container = $(input).closest('.my-3').next('.uploaded-files');
                if (!$container.length) return;

                // Remove previously generated previews for this input
                $container.find('[data-new="true"]').remove();

                Array.from(input.files).forEach(function(file) {
                    const mimeType = file.type;

                    // Wrapper
                    const $wrapper = $('<div>', {
                        class: 'position-relative image-container',
                        css: { width: '100px' },
                        'data-new': true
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
                });

                // Re-init feather icons if the library is present
                if (typeof feather !== 'undefined') {
                    feather.replace();
                }
            });
        });
    </script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            document.querySelectorAll('.delete-media-btn').forEach(function(btn) {
                btn.addEventListener('click', function(e) {
                    e.preventDefault();
                    const fileId = btn.getAttribute('data-file-id');
                    const action = btn.getAttribute('data-action');
                    const token = btn.getAttribute('data-csrf');
                    if (confirm('Are you sure you want to delete this file?')) {
                        fetch(action, {
                                method: 'DELETE',
                                headers: {
                                    'X-CSRF-TOKEN': token,
                                    'Accept': 'application/json',
                                },
                            })
                            .then(response => {
                                if (response.ok) {
                                    // Remove the image container from the DOM
                                    const container = btn.closest('.image-container');
                                    if (container) container.remove();
                                } else {
                                    return response.json().then(data => {
                                        throw data;
                                    });
                                }
                            })
                            .catch(error => {
                                alert('Failed to delete file.');
                            });
                    }
                });
            });
        });
    </script>
@endpush
