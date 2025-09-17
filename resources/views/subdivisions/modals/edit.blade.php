<!-- Edit Subdivision Modal -->
<div class="modal fade" id="editSubdivisionModal" tabindex="-1" role="dialog" aria-labelledby="editSubdivisionModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="editSubdivisionModalLabel">Редактировать подразделение</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form id="editSubdivisionForm">
                <div class="modal-body">
                    <div class="form-group">
                        <label for="editSubdivisionName">Название <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="editSubdivisionName" name="name" required>
                        <div class="invalid-feedback"></div>
                    </div>
                    <input type="hidden" id="editSubdivisionId" name="id">
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Закрыть</button>
                    <button type="submit" class="btn btn-primary">
                        <span class="spinner-border spinner-border-sm mr-2" role="status" aria-hidden="true" style="display: none;"></span>
                        Сохранить
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
