@php
    $inputName = $inputName ?? 'files';
    $label = $label ?? 'Файлы';
    $required = $required ?? false;
    $inputId = $inputId ?? 'dropzone_' . $inputName;
    $multiple = $multiple ?? true;
    $files = $files ?? [];
    $maxFileSize = $maxFileSize ?? null; // in MB, null = no limit
    $maxFiles = $maxFiles ?? null; // null = no limit
    $acceptedFiles = $acceptedFiles ?? null; // e.g., 'image/*,.pdf,.doc,.docx'

    // Prepare existing files data
    $existingFilesData = [];
    foreach ($files as $file) {
        $isImage = strpos($file->mime_type ?? '', 'image/') === 0;
        $existingFilesData[] = [
            'id' => $file->id,
            'filename' => $file->file_name,
            'original_filename' => $file->name ?? $file->file_name,
            'size' => $file->size,
            'mime_type' => $file->mime_type ?? 'application/octet-stream',
            'url' => $file->getUrl(),
            'preview_url' => $isImage ? $file->getUrl() : null,
            'is_image' => $isImage,
        ];
    }
@endphp

<div class="form-group">
    <label for="{{ $inputId }}">
        {!! $label !!}
        @if ($required)
            <span class="text-danger">*</span>
        @endif
    </label>

    {{-- Existing Files Display (Edit Mode) --}}
    @if (count($files) > 0)
        <div class="existing-files-container mb-3">
            <h6 class="text-muted mb-2">Прикрепленные файлы:</h6>
            <div class="existing-files-grid">
                @foreach ($files as $file)
                    @php
                        $isImage = strpos($file->mime_type ?? '', 'image/') === 0;
                        $fileUrl = $file->getUrl();
                    @endphp
                    <div class="existing-file-item" data-file-id="{{ $file->id }}">
                        <a href="{{ $fileUrl }}" target="_blank" class="file-link">
                            <div class="file-preview">
                                @if ($isImage)
                                    <img src="{{ $fileUrl }}" alt="{{ $file->name ?? $file->file_name }}"
                                        class="existing-file-thumbnail">
                                @else
                                    @php
                                        $mime = $file->mime_type ?? '';
                                        $iconName = 'file';
                                        if (strpos($mime, 'pdf') !== false) {
                                            $iconName = 'file-text';
                                        } elseif (
                                            strpos($mime, 'word') !== false ||
                                            strpos($mime, 'document') !== false
                                        ) {
                                            $iconName = 'file-text';
                                        } elseif (
                                            strpos($mime, 'excel') !== false ||
                                            strpos($mime, 'spreadsheet') !== false
                                        ) {
                                            $iconName = 'file-text';
                                        } elseif (
                                            strpos($mime, 'zip') !== false ||
                                            strpos($mime, 'rar') !== false ||
                                            strpos($mime, 'compressed') !== false
                                        ) {
                                            $iconName = 'archive';
                                        } elseif (strpos($mime, 'text') !== false) {
                                            $iconName = 'file-text';
                                        } elseif (strpos($mime, 'video') !== false) {
                                            $iconName = 'video';
                                        } elseif (strpos($mime, 'audio') !== false) {
                                            $iconName = 'music';
                                        }
                                    @endphp
                                    <i data-feather="{{ $iconName }}" class="existing-file-icon"></i>
                                @endif
                            </div>
                            <div class="file-info">
                                <div class="file-name" title="{{ $file->name ?? $file->file_name }}">
                                    {{ Str::limit($file->name ?? $file->file_name, 30) }}
                                </div>
                                <div class="file-size">{{ number_format($file->size / 1024, 2) }} KB</div>
                            </div>
                        </a>
                        <button type="button" class="btn-remove-existing"
                            onclick="removeExistingFile({{ $file->id }}, this, event)">
                            <i data-feather="x"></i>
                        </button>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    {{-- Dropzone for New Files --}}
    <div class="dropzone-upload-container">
        <div id="{{ $inputId }}" class="dropzone needsclick">
            <div class="dz-message needsclick">
                <i data-feather="upload-cloud" style="width: 48px; height: 48px; color: #007bff;"></i>
                <h4>Добавить новые файлы</h4>
                <span class="text-muted">
                    @if ($maxFiles)
                        Максимум файлов: {{ $maxFiles }}.
                    @endif
                    @if ($maxFileSize)
                        Максимальный размер: {{ $maxFileSize }}MB.
                    @endif
                </span>
            </div>
        </div>

        {{-- Hidden inputs container will be added by JavaScript --}}
    </div>
</div>

@push('css')
    <style>
        /* Existing Files Display */
        .existing-files-container {
            padding: 15px;
            background: #f8f9fa;
            border-radius: 8px;
            border: 1px solid #dee2e6;
        }

        .existing-files-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(150px, 1fr));
            gap: 15px;
        }

        .existing-file-item {
            position: relative;
            background: white;
            border: 1px solid #ddd;
            border-radius: 8px;
            padding: 10px;
            transition: all 0.3s ease;
        }

        .existing-file-item:hover {
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.15);
            transform: translateY(-2px);
        }

        .existing-file-item .file-link {
            display: flex;
            flex-direction: column;
            align-items: center;
            text-decoration: none;
            color: inherit;
            cursor: pointer;
        }

        .existing-file-item .file-link:hover {
            text-decoration: none;
        }

        .existing-file-item .file-preview {
            width: 100%;
            height: 100px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #f8f9fa;
            border-radius: 4px;
            margin-bottom: 8px;
            overflow: hidden;
        }

        .existing-file-thumbnail {
            max-width: 100%;
            max-height: 100%;
            object-fit: contain;
        }

        .existing-file-icon {
            width: 48px;
            height: 48px;
            color: #6c757d;
        }

        .existing-file-item .file-info {
            width: 100%;
            text-align: center;
        }

        .existing-file-item .file-name {
            font-size: 12px;
            font-weight: 600;
            word-break: break-word;
            margin-bottom: 4px;
            color: #495057;
        }

        .existing-file-item .file-size {
            font-size: 10px;
            color: #6c757d;
        }

        .existing-file-item .btn-remove-existing {
            position: absolute;
            top: 5px;
            right: 5px;
            width: 24px;
            height: 24px;
            border-radius: 50%;
            border: none;
            background: #dc3545;
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            opacity: 0;
            transition: all 0.3s ease;
            padding: 0;
        }

        .existing-file-item:hover .btn-remove-existing {
            opacity: 1;
        }

        .existing-file-item .btn-remove-existing:hover {
            background: #c82333;
            transform: scale(1.1);
        }

        .existing-file-item .btn-remove-existing i {
            width: 14px;
            height: 14px;
        }

        .dropzone-upload-container {
            margin-bottom: 1rem;
        }

        .dropzone {
            border: 2px dashed #007bff;
            border-radius: 8px;
            background: #f8f9fa;
            padding: 20px;
            min-height: 200px;
            transition: all 0.3s ease;
        }

        .dropzone:hover {
            border-color: #0056b3;
            background: #e9ecef;
        }

        .dropzone.dz-drag-hover {
            border-color: #28a745;
            background: #d4edda;
        }

        .dropzone .dz-message {
            text-align: center;
            margin: 2em 0;
        }

        .dropzone .dz-preview {
            position: relative;
            display: inline-block;
            width: 150px;
            margin: 10px;
            border: 1px solid #ddd;
            border-radius: 8px;
            padding: 10px;
            background: white;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
            transition: all 0.3s ease;
        }

        .dropzone .dz-preview:hover {
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.2);
            transform: translateY(-2px);
        }

        .dropzone .dz-preview .dz-image {
            width: 100%;
            height: 100px;
            overflow: hidden;
            border-radius: 4px;
            background: #f8f9fa;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 8px;
        }

        .dropzone .dz-preview .dz-image img {
            max-width: 100%;
            max-height: 100%;
            object-fit: contain;
        }

        .dropzone .dz-preview .dz-details {
            text-align: center;
            margin-bottom: 8px;
        }

        .dropzone .dz-preview .dz-filename {
            font-size: 12px;
            font-weight: 600;
            word-break: break-word;
            margin-bottom: 4px;
        }

        .dropzone .dz-preview .dz-size {
            font-size: 10px;
            color: #6c757d;
        }

        .dropzone .dz-preview .dz-progress-container {
            height: 20px;
            margin: 8px 0;
        }

        .dropzone .dz-preview .dz-progress {
            height: 8px;
            background: #e9ecef;
            border-radius: 4px;
            overflow: hidden;
            position: relative;
        }

        .dropzone .dz-preview .dz-upload-progress {
            display: block;
            height: 100%;
            background: linear-gradient(90deg, #007bff 0%, #0056b3 100%);
            border-radius: 4px;
            transition: width 0.3s ease;
            position: absolute;
            top: 0;
            left: 0;
        }

        .dropzone .dz-preview.dz-success .dz-upload-progress {
            background: linear-gradient(90deg, #28a745 0%, #1e7e34 100%);
        }

        .dropzone .dz-preview.dz-error .dz-upload-progress {
            background: linear-gradient(90deg, #dc3545 0%, #bd2130 100%);
        }

        .dropzone .dz-preview .dz-error-message {
            display: none;
            color: #dc3545;
            font-size: 11px;
            margin-top: 4px;
        }

        .dropzone .dz-preview.dz-error .dz-error-message {
            display: block;
        }

        .dropzone .dz-preview .dz-success-mark,
        .dropzone .dz-preview .dz-error-mark {
            position: absolute;
            top: 10px;
            right: 10px;
            display: none;
        }

        .dropzone .dz-preview .dz-success-mark i,
        .dropzone .dz-preview .dz-error-mark i {
            width: 24px;
            height: 24px;
        }

        .dropzone .dz-preview.dz-success .dz-success-mark {
            display: block;
            color: #28a745;
        }

        .dropzone .dz-preview.dz-error .dz-error-mark {
            display: block;
            color: #dc3545;
        }

        .dropzone .dz-preview .dz-remove {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            margin-top: 8px;
            padding: 4px 8px;
            font-size: 11px;
            color: #dc3545;
            text-decoration: none;
            border: 1px solid #dc3545;
            border-radius: 4px;
            transition: all 0.3s ease;
        }

        .dropzone .dz-preview .dz-remove:hover {
            background: #dc3545;
            color: white;
        }

        .dropzone .dz-preview .dz-remove i {
            width: 14px;
            height: 14px;
        }

        /* Hide progress for completed files */
        .dropzone .dz-preview.dz-success .dz-progress-container,
        .dropzone .dz-preview.dz-complete .dz-progress-container {
            display: none;
        }
    </style>
@endpush

@push('js')
    <script src="{{ customAsset('admin/assets/vendors/dropzone/dropzone.min.js') }}"></script>
    <script src="{{ customAsset('js/dropzone-upload.js') }}"></script>
    <script>
        // Disable Dropzone auto-discovery to prevent "No URL provided" error
        Dropzone.autoDiscover = false;

        // Global function to remove existing files
        window.removeExistingFile = function(fileId, buttonElement, event) {
            // Prevent the link from opening
            if (event) {
                event.preventDefault();
                event.stopPropagation();
            }

            if (confirm('Вы уверены, что хотите удалить этот файл?')) {
                const fileItem = buttonElement.closest('.existing-file-item');

                // Call delete API (use media.destroy route for existing files)
                fetch(`{{ url('media') }}/${fileId}`, {
                        method: 'DELETE',
                        headers: {
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute(
                                'content'),
                            'Accept': 'application/json',
                        }
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            // Remove from DOM with animation
                            fileItem.style.opacity = '0';
                            fileItem.style.transform = 'scale(0.8)';
                            setTimeout(() => {
                                fileItem.remove();

                                // Check if container is empty
                                const container = document.querySelector('.existing-files-grid');
                                if (container && container.children.length === 0) {
                                    document.querySelector('.existing-files-container').remove();
                                }
                            }, 300);
                        } else {
                            alert('Ошибка удаления файла: ' + (data.error || 'Неизвестная ошибка'));
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        alert('Ошибка при удалении файла');
                    });
            }
        };

        document.addEventListener('DOMContentLoaded', function() {
            // Initialize Dropzone for {{ $inputId }} (only for new uploads)
            const dropzoneHandler_{{ str_replace(['-', '.'], '_', $inputId) }} = new DropzoneUploadHandler(
                '{{ $inputId }}', {
                    uploadUrl: '{{ route('files.upload') }}',
                    deleteUrl: '{{ url('files') }}',
                    maxFileSize: {{ $maxFileSize ?? 'null' }},
                    maxFiles: {{ $maxFiles ?? 'null' }},
                    acceptedFiles: {!! $acceptedFiles ? "'" . $acceptedFiles . "'" : 'null' !!},
                    fieldName: '{{ $inputName }}_ids',
                    onSuccess: function(file, response) {
                        console.log('File uploaded successfully:', response);
                    },
                    onError: function(file, error) {
                        console.error('File upload failed:', error);
                    }
                });

            // Store reference globally if needed
            window['dropzoneHandler_{{ str_replace(['-', '.'], '_', $inputId) }}'] =
                dropzoneHandler_{{ str_replace(['-', '.'], '_', $inputId) }};

            // Initialize Feather icons
            if (typeof feather !== 'undefined') {
                feather.replace();
            }
        });
    </script>
@endpush
