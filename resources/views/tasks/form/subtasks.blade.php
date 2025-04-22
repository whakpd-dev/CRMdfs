@php
    $subtasks = old('subtasks', isset($task) ? $task->subtasks->map(fn($s) => ['title' => $s->title])->toArray() : []);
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
            <textarea name="subtasks[{{ $i }}][title]" class="subtask-textarea tinymce" rows="8"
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

            addBtn.addEventListener('click', function() {
                let wrapper = document.createElement('div');
                wrapper.className = 'subtask-item mb-1 d-flex';
                wrapper.innerHTML = `
                <textarea name="subtasks[${subtaskIndex}][title]" class="subtask-textarea tinymce" rows="8" placeholder="Название подзадачи"></textarea>
                <button type="button" class="remove-subtask" title="Удалить подзадачу">&times;</button>
            `;
                subtasksList.appendChild(wrapper);
                subtaskIndex++;

                if ($(".tinymce").length) {
                    tinymce.init({
                        selector: '.tinymce',
                        height: 400,
                        theme: 'silver',
                        language: 'ru',
                        plugins: [
                            'advlist autolink lists link image charmap print preview hr anchor pagebreak',
                            'searchreplace wordcount visualblocks visualchars code fullscreen',
                        ],
                        toolbar1: 'undo redo | insert | styleselect | bold italic | alignleft aligncenter alignright alignjustify | bullist numlist outdent indent | link image',
                        toolbar2: 'print preview media | forecolor backcolor emoticons | codesample help',
                        image_advtab: true,
                        templates: [{
                                title: 'Test template 1',
                                content: 'Test 1'
                            },
                            {
                                title: 'Test template 2',
                                content: 'Test 2'
                            }
                        ],
                        content_css: []
                    });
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
