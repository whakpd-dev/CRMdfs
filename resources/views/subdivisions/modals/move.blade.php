<!-- Move Subdivision Modal -->
<div class="modal fade" id="move-subdivision-modal" tabindex="-1" role="dialog" aria-labelledby="moveSubdivisionModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="moveSubdivisionModalLabel">Переместить подразделение</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form id="move-subdivision-form" method="POST">
                @csrf
                <div class="modal-body">
                    <div class="form-group">
                        <label>Подразделение для перемещения:</label>
                        <p class="font-weight-bold text-primary" id="subdivision-to-move-name"></p>
                    </div>

                    <div class="form-group">
                        <label for="new-parent-subdivision-select">Выберите новое родительское подразделение:</label>
                        <select id="new-parent-subdivision-select" class="form-control" name="new_parent_id" style="width: 100%;">
                            <option value="">-- Выберите подразделение --</option>
                        </select>
                        <small class="form-text text-muted">Выберите подразделение, в которое хотите переместить данное подразделение</small>
                    </div>

                    <div class="alert alert-info">
                        <i data-feather="info" class="icon-sm"></i>
                        <strong>Примечание:</strong> При перемещении подразделения его цвет будет автоматически обновлен в соответствии с новой позицией в иерархии.
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Отмена</button>
                    <button type="submit" class="btn btn-primary" id="move-subdivision-submit">Переместить</button>
                </div>
            </form>
        </div>
    </div>
</div>
