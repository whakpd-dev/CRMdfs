<div class="modal fade" id="departments-modal" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="exampleModalLabel">Добавить доску задач</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">×</span>
                </button>
            </div>

            <div class="modal-body" style="padding: 16px;">
                <form action="#" method="POST" id="department_edit_form" autocomplete="off"
                    enctype="multipart/form-data">
                    @csrf
                    @method('PUT')
                </form>

                <form action="{{ route('departments.store') }}" method="POST" id="department_create_form"
                    autocomplete="off" enctype="multipart/form-data">
                    @csrf
                    <div class="row">
                        <div class="col-md-12 mb-2">
                            <label for="name">Название <span class="required">*</span></label>
                            <input type="text" name="name" id="name"
                                class="department-form-input form-control" value="{{ old('name') }}"
                                form="department_create_form">
                        </div>

                        <div class="col-md-12 mb-3">
                            <div class="form-check row ml-2">
                                <label class="form-check-label d-inline-block">
                                    <input type="checkbox" name="custom_uploader_enabled" id="custom_uploader_enabled" 
                                        class="form-check-input department-form-input" value="1"
                                        form="department_create_form">
                                    Включить дополнительный загрузчик файлов
                                </label>
                            </div>
                        </div>

                        <div class="col-md-12 mb-2" id="custom_uploader_label_section" style="display: none;">
                            <label for="custom_uploader_label">Текст для загрузчика файлов</label>
                            <textarea name="custom_uploader_label" id="custom_uploader_label" rows="2"
                                class="department-form-input form-control" 
                                placeholder="Например: Загрузите фото дефектов"
                                form="department_create_form">{{ old('custom_uploader_label') }}</textarea>
                            <small class="form-text text-muted">Этот текст будет отображаться над загрузчиком файлов при создании/редактировании задач</small>
                        </div>
                    </div>

                    <input type="hidden" name="parent_id" id="parent_id" class="department-form-input"
                        form="department_create_form">
                </form>
            </div>

            <div class="modal-footer">
                <button type="button" id="close" class="btn btn-secondary" data-dismiss="modal">Закрыть</button>
                <button type="submit" class="department-submit-btn btn btn-primary department-form-input"
                    id="submit" form="department_create_form">Добавить</button>
            </div>
        </div>
    </div>
</div>
