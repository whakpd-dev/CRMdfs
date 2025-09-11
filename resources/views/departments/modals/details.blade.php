<!-- Department Details Modal -->
<div class="modal fade" id="departmentDetailsModal" tabindex="-1" role="dialog" aria-labelledby="departmentDetailsModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="departmentDetailsModalLabel">Детали доски задач</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <!-- Loading State -->
                <div id="departmentDetailsLoading" class="text-center py-4">
                    <div class="spinner-border text-primary" role="status">
                        <span class="sr-only">Загрузка...</span>
                    </div>
                    <p class="mt-2">Загрузка данных...</p>
                </div>

                <!-- Content -->
                <div id="departmentDetailsContent" style="display: none;">
                    <!-- Department Info -->
                    <div class="mb-4">
                        <h6 class="font-weight-bold">Информация о доске задач</h6>
                        <div class="row">
                            <div class="col-md-6">
                                <p><strong>Название:</strong> <span id="departmentNameDisplay"></span></p>
                            </div>
                            <div class="col-md-6">
                                <p><strong>Тип:</strong> <span id="departmentTypeDisplay"></span></p>
                            </div>
                        </div>
                    </div>

                    <!-- Head User -->
                    <div class="mb-4">
                        <h6 class="font-weight-bold">Руководитель</h6>
                        <div id="departmentHeadUserInfo">
                            <p class="text-muted">Руководитель не назначен</p>
                        </div>
                    </div>

                    <!-- Users List -->
                    <div class="mb-4">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h6 class="font-weight-bold">Сотрудники</h6>
                            <span class="badge badge-primary" id="departmentTotalUsersCount">0</span>
                        </div>
                        <div id="departmentUsersList">
                            <p class="text-muted">Нет сотрудников</p>
                        </div>
                    </div>
                </div>

                <!-- Error State -->
                <div id="departmentDetailsError" class="alert alert-danger" style="display: none;">
                    <strong>Ошибка!</strong> <span id="departmentErrorMessage"></span>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Закрыть</button>
            </div>
        </div>
    </div>
</div>
