<!-- Create Subdivision Modal -->
<div class="modal fade" id="createSubdivisionModal" tabindex="-1" role="dialog" aria-labelledby="createSubdivisionModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="createSubdivisionModalLabel">Добавить подразделение</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form id="createSubdivisionForm">
                <div class="modal-body">
                    <div class="form-group">
                        <label for="subdivisionName">Название <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="subdivisionName" name="name" required>
                        <div class="invalid-feedback"></div>
                    </div>
                    <input type="hidden" id="parentSubdivisionId" name="parent_id">
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Закрыть</button>
                    <button type="submit" class="btn btn-primary">
                        <span class="spinner-border spinner-border-sm mr-2" role="status" aria-hidden="true" style="display: none;"></span>
                        Добавить
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
