<!-- Move Department Modal -->
<div class="modal fade" id="move-department-modal" tabindex="-1" role="dialog" aria-labelledby="moveDepartmentModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="moveDepartmentModalLabel">Переместить доску задач</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form id="move-department-form" method="POST">
                @csrf
                <div class="modal-body">
                    <div class="form-group">
                        <label>Доска задач для перемещения:</label>
                        <p class="font-weight-bold text-primary" id="department-to-move-name"></p>
                    </div>

                    <div class="form-group">
                        <label for="new-parent-select">Выберите новый родительский отдел:</label>
                        <select id="new-parent-select" class="form-control" name="new_parent_id" style="width: 100%;">
                            <option value="">-- Выберите отдел --</option>
                        </select>
                        <small class="form-text text-muted">Выберите отдел, в который хотите переместить данную доску задач</small>
                    </div>

                    <div class="form-group">
                        @include('form-items.checkbox', [
                            'inputName' => 'set_as_root',
                            'label' => 'Сделать корневым отделом (без родителя)',
                            'attrValue' => false
                        ])
                        <small class="form-text text-muted">Отметьте, чтобы сделать отдел корневым в иерархии</small>
                    </div>

                    <div class="alert alert-warning">
                        <i data-feather="alert-triangle" class="icon-sm"></i>
                        <strong>Внимание:</strong> Вы можете выбрать только один вариант - либо новый родительский отдел, либо сделать отдел корневым.
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Отмена</button>
                    <button type="submit" class="btn btn-primary" id="move-department-submit">Переместить</button>
                </div>
            </form>
        </div>
    </div>
</div>
