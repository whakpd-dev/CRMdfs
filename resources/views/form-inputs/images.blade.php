@php
    $inputName = $inputName ?? 'images';
    $label = $label ?? 'Файлы';
    $required = $required ?? false;
    $inputId = $inputId ?? 'dropify_' . $inputName;
    $multiple = $multiple ?? true;
    $maxFiles = $maxFiles ?? 5;
    $acceptedFiles =
        $acceptedFiles ??
        'image/*,application/pdf,video/*,application/msword,application/vnd.openxmlformats-officedocument.wordprocessingml.document,application/vnd.ms-excel,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet,text/plain,application/zip,application/x-rar-compressed,application/x-7z-compressed,application/x-tar,application/gzip,application/rtf';
    $files = $files ?? [];
@endphp

<div class="upload-input-wrapper mb-3">
    <label for="{{ $inputId }}">
        {{ $label }}
        @if ($required)
            <span class="required">*</span>
        @endif
    </label>
    <input type="file" id="{{ $inputId }}" name="{{ $inputName }}{{ $multiple ? '[]' : '' }}" class="dropify"
        data-max-file-size="500M"
        data-allowed-file-extensions="jpg jpeg png gif bmp webp tiff svg pdf doc docx xls xlsx ppt pptx txt csv mp4 mov avi wmv flv mkv zip rar 7z tar gz rtf"
        @if ($multiple) multiple @endif @if ($required) required @endif
        accept="{{ $acceptedFiles }}">
    @if ($errors->has($inputName))
        <div class="invalid-feedback d-block">
            {{ $errors->first($inputName) }}
        </div>
    @endif
    
    <!-- Upload Progress Bar -->
    <div class="upload-progress-container d-none mt-2">
        <div class="d-flex align-items-center mb-2">
            <div class="spinner-border spinner-border-sm text-primary mr-2" role="status">
                <span class="sr-only">Загрузка...</span>
            </div>
            <small class="text-muted">Загрузка файлов...</small>
        </div>
        <div class="progress" style="height: 8px;">
            <div class="progress-bar progress-bar-striped progress-bar-animated bg-primary" 
                 role="progressbar" style="width: 0%" aria-valuenow="0" aria-valuemin="0" aria-valuemax="100">
            </div>
        </div>
        <small class="text-muted mt-1 upload-progress-text">Подготовка к загрузке...</small>
    </div>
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
    <script src="{{ customAsset('admin/js/images-upload.js') }}"></script>
@endpush

@push('css')
<style>
.upload-progress-container {
    background: #f8f9fa;
    border: 1px solid #e9ecef;
    border-radius: 0.375rem;
    padding: 1rem;
    margin-top: 0.5rem;
}

.upload-progress-container .progress {
    background-color: #e9ecef;
    border-radius: 0.25rem;
    overflow: hidden;
}

.upload-progress-container .progress-bar {
    background: linear-gradient(90deg, #007bff 0%, #0056b3 100%);
    transition: width 0.3s ease;
}

.upload-progress-container .spinner-border {
    width: 1rem;
    height: 1rem;
    border-width: 0.125em;
}

.upload-progress-container small {
    font-size: 0.875rem;
    display: block;
}

.upload-progress-container .upload-progress-text {
    margin-top: 0.25rem;
}

/* Animation for progress bar */
@keyframes progress-bar-stripes {
    0% {
        background-position-x: 1rem;
    }
}

.upload-progress-container .progress-bar-animated {
    animation: progress-bar-stripes 1s linear infinite;
}
</style>
@endpush
