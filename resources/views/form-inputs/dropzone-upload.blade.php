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
        {{ $label }}
        @if ($required)
            <span class="text-danger">*</span>
        @endif
    </label>

    <div class="dropzone-upload-container">
        <div id="{{ $inputId }}" class="dropzone needsclick">
            <div class="dz-message needsclick">
                <i class="mdi mdi-cloud-upload" style="font-size: 48px; color: #007bff;"></i>
                <h4>Перетащите файлы сюда или нажмите для выбора</h4>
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
            font-size: 24px;
            display: none;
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
            display: inline-block;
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
            margin-right: 4px;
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

        document.addEventListener('DOMContentLoaded', function() {
            // Initialize Dropzone for {{ $inputId }}
            const dropzoneHandler_{{ str_replace(['-', '.'], '_', $inputId) }} = new DropzoneUploadHandler(
                '{{ $inputId }}', {
                    uploadUrl: '{{ route('files.upload') }}',
                    deleteUrl: '{{ url('files') }}',
                    maxFileSize: {{ $maxFileSize ?? 'null' }},
                    maxFiles: {{ $maxFiles ?? 'null' }},
                    acceptedFiles: {!! $acceptedFiles ? "'" . $acceptedFiles . "'" : 'null' !!},
                    existingFiles: @json($existingFilesData),
                    existingFileIds: [],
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
        });
    </script>
@endpush
