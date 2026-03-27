<!-- Subdivision Details Modal -->
<div class="modal fade" id="subdivisionDetailsModal" tabindex="-1" role="dialog"
    aria-labelledby="subdivisionDetailsModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="subdivisionDetailsModalLabel">Детали подразделения</h5>
                <div class="d-flex align-items-center">
                    <button type="button" class="btn btn-xs btn-outline-primary mr-2" id="editSubdivisionBtn"
                        title="Редактировать">
                        <i data-feather="edit-2" class="icon-xs"></i>
                    </button>
                    <button type="button" class="btn btn-xs btn-outline-danger mr-2" id="deleteSubdivisionBtn"
                        title="Удалить">
                        <i data-feather="trash-2" class="icon-xs"></i>
                    </button>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
            </div>
            <div class="modal-body">
                <!-- Loading State -->
                <div id="detailsLoading" class="text-center py-4">
                    <div class="spinner-border text-primary" role="status">
                        <span class="sr-only">Загрузка...</span>
                    </div>
                    <p class="mt-2">Загрузка данных...</p>
                </div>

                <!-- Content -->
                <div id="detailsContent" style="display: none;">
                    <!-- Subdivision Info -->
                    <div class="mb-4">
                        <h6 class="font-weight-bold">Информация о подразделении</h6>
                        <div class="row">
                            <div class="col-md-6">
                                <p><strong>Название:</strong> <span id="subdivisionNameDisplay"></span></p>
                            </div>
                            <div class="col-md-6">
                                <p><strong>Уровень:</strong> <span id="subdivisionLevelDisplay"></span></p>
                            </div>
                        </div>
                    </div>

                    <!-- Head User -->
                    <div class="mb-4">
                        <h6 class="fw-bold">Руководитель</h6>
                        <div id="headUserInfo">
                            <p class="text-muted">Руководитель не назначен</p>
                        </div>
                        @if(auth()->user()->hasAnyRole(['Super-Admin', 'Администратор']))
                        <div class="mt-2" id="assignHeadBlock" style="display:none;">
                            <div class="input-group input-group-sm" style="max-width:400px;">
                                <select id="assignHeadSelect" class="form-control form-control-sm">
                                    <option value="">-- выбрать руководителя --</option>
                                </select>
                                <div class="input-group-append">
                                    <button class="btn btn-sm btn-outline-primary" id="assignHeadBtn" type="button">Назначить</button>
                                </div>
                            </div>
                        </div>
                        @endif
                    </div>

                    <!-- Users List -->
                    <div class="mb-4">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h6 class="fw-bold mb-0">Сотрудники</h6>
                            <span class="badge bg-primary text-white" id="totalUsersCount">0</span>
                        </div>
                        <div id="usersList">
                            <p class="text-muted">Нет сотрудников</p>
                        </div>
                    </div>
                </div>

                <!-- Error State -->
                <div id="detailsError" class="alert alert-danger" style="display: none;">
                    <strong>Ошибка!</strong> <span id="errorMessage"></span>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Закрыть</button>
            </div>
        </div>
    </div>
</div>
