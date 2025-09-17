<!-- Delete Subdivision Confirmation Modal -->
<div class="modal fade" id="deleteSubdivisionModal" tabindex="-1" role="dialog" aria-labelledby="deleteSubdivisionModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="deleteSubdivisionModalLabel">Подтверждение удаления</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <div class="alert alert-warning">
                    <i data-feather="alert-triangle" class="mr-2"></i>
                    <strong>Внимание!</strong> Вы действительно хотите удалить подразделение "<span id="deleteSubdivisionName"></span>"?
                </div>
                <div id="deleteSubdivisionInfo">
                    <!-- Dynamic content about children inheritance will be shown here -->
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Отмена</button>
                <button type="button" class="btn btn-danger" id="confirmDeleteSubdivision">
                    <span class="spinner-border spinner-border-sm mr-2" role="status" aria-hidden="true" style="display: none;"></span>
                    <i data-feather="trash-2" class="mr-1"></i>
                    Удалить
                </button>
            </div>
        </div>
    </div>
</div>
