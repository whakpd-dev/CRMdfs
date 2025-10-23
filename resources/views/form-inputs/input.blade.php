 @php
     $inputName = $inputName ?? '';
     $attrName = $attrName ?? '';
     $attrValue = $attrValue ?? '';
     $label = $label ?? '';
     $required = $required ?? false;
     $type = $type ?? 'text';
     $inputId = $inputId ?? '';
     $min = $min ?? false;
     $max = $max ?? false;
     $maxlength = $maxlength ?? false;
     $placeholder = $placeholder ?? '';
     $class = $class ?? '';
     $readonly = $readonly ?? false;
 @endphp

 <div class="mb-3">
     <label for="{{ $inputId }}" class="form-label">
         {{ $label }}
         @if ($required)
             <span class="required">*</span>
         @endif
     </label>
     <input type="{{ $type }}"
         class="form-control {{ $errors->has($inputName) ? 'is-invalid' : '' }} {{ $class }}"
         @if ($maxlength) maxlength="{{ $maxlength }}" @endif
         @if ($min !== false) min="{{ $min }}" @endif
         @if ($max !== false) max="{{ $max }}" @endif name="{{ $inputName }}"
         placeholder="{{ $placeholder }}" value="{{ old($attrName, $attrValue) }}"
         @if ($required) required @endif id="{{ $inputId }}"
         @if ($readonly) readonly @endif
         @if ($type === 'password') autocomplete="new-password" @endif
         @if ($attrName === 'username') autocomplete="username" @endif
         @if ($inputName === 'phone') data-inputmask="'mask': '+7 (999) 999-99-99'" @endif
         @if ($attrName == 'email') data-inputmask="'alias': 'email'" @endif
         @if ($type === 'text') spellcheck="true" @endif>

     @if ($errors->has($inputName))
         <div class="invalid-feedback">
             {{ $errors->first($inputName) }}
         </div>
     @endif
 </div>

 @if ($inputName === 'phone')
     @push('js')
         <script>
             $(function() {
                 $('#{{ $inputId }}').inputmask();
             });
         </script>
     @endpush
 @endif
