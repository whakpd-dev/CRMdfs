@php
    $inputName = $inputName ?? 'images';
    $label = $label ?? 'Файлы';
    $required = $required ?? false;
    $inputId = $inputId ?? 'dropify_' . $inputName;
    $multiple = $multiple ?? true;
    $maxFiles = $maxFiles ?? 5;
    $acceptedFiles = $acceptedFiles ?? 'image/*,application/pdf,video/mp4';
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
        data-max-file-size="5M" data-allowed-file-extensions="jpg jpeg png pdf docx xlsx mp4"
        @if ($multiple) multiple @endif @if ($required) required @endif
        accept="{{ $acceptedFiles }}">
    @if ($errors->has($inputName))
        <div class="invalid-feedback d-block">
            {{ $errors->first($inputName) }}
        </div>
    @endif
</div>
<div class="uploaded-files row mb-3">
    @isset($files)
        @foreach ($files as $file)
            <div class="col-auto position-relative mb-2" style="width:110px;">
                <form method="POST" action="{{ route('media.destroy', $file->id) }}" class="delete-media-form"
                    style="position:absolute;top:0;right:0;z-index:2;">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-sm btn-danger p-0 px-2"
                        style="border-radius:50%;font-size:1.2rem;line-height:1;">&times;</button>
                </form>
                <div class="border rounded bg-light d-flex align-items-center justify-content-center"
                    style="height:90px;width:100px;overflow:hidden;">
                    @if (Str::startsWith($file->mime_type, 'image/'))
                        <img src="{{ $file->getUrl() ?? $file->url }}" alt="{{ $file->file_name }}"
                            style="max-width:100%;max-height:100%;">
                    @else
                        <span style="font-size:2rem;color:#888;">
                            <i data-feather="file-text"></i>
                        </span>
                        <div class="small mt-1 text-truncate" title="{{ $file->file_name }}">{{ $file->file_name }}</div>
                    @endif
                </div>
            </div>
        @endforeach
    @endisset
</div>

@push('js')
    <script>
        $(document).ready(function() {
            $('.dropify').dropify();
        });
    </script>
@endpush
