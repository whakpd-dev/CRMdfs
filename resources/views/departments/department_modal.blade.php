<div class="modal fade" id="departments-modal" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel"
    style="background: rgba(0, 0, 0, 0.3);  padding-right: 15px;" aria-modal="true">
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
