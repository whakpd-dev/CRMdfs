<!-- Task Show Modal -->
<div class="modal fade" id="taskShowModal" tabindex="-1" role="dialog" aria-labelledby="taskShowModalLabel"
    aria-hidden="true">
    <div class="modal-dialog modal-xl" role="document">
        <div class="modal-content" style="border-radius: 20px">
            <div class="modal-header border-bottom-0 pb-0">
                <h5 class="modal-title cursor-pointer d-flex align-items-center" id="taskShowModalLabel">
                    <svg width="30" height="30" viewBox="0 0 30 30" fill="none" id="task-edit-icon"
                        xmlns="http://www.w3.org/2000/svg" class="cursor-pointer d-none">
                        <path
                            d="M8.75 8.75H7.5C6.83696 8.75 6.20107 9.01339 5.73223 9.48223C5.26339 9.95107 5 10.587 5 11.25V22.5C5 23.163 5.26339 23.7989 5.73223 24.2678C6.20107 24.7366 6.83696 25 7.5 25H18.75C19.413 25 20.0489 24.7366 20.5178 24.2678C20.9866 23.7989 21.25 23.163 21.25 22.5V21.25"
                            stroke="#00AAFF" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
                        <path
                            d="M20 6.25L23.75 10M25.4813 8.23125C25.9736 7.73894 26.2501 7.07123 26.2501 6.375C26.2501 5.67877 25.9736 5.01105 25.4813 4.51875C24.9889 4.02644 24.3212 3.74986 23.625 3.74986C22.9288 3.74986 22.2611 4.02644 21.7688 4.51875L11.25 15V18.75H15L25.4813 8.23125Z"
                            stroke="#00AAFF" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
                    </svg>
                    <a href="#" id="task-copy-btn" class="d-none ml-2" title="Копировать задачу" style="color: #00AAFF;">
                        <i data-feather="copy" style="width: 22px; height: 22px;"></i>
                    </a>
                </h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true"><svg width="40" height="40" viewBox="0 0 40 40" fill="none"
                            xmlns="http://www.w3.org/2000/svg">
                            <path d="M28.125 11.875L11.875 28.125M11.875 11.875L28.125 28.125" stroke="black"
                                stroke-width="3" stroke-linecap="round" stroke-linejoin="round" />
                        </svg>
                    </span>
                </button>
            </div>
            <div class="modal-body">
                <div class="task-loading text-center py-5">
                    <div class="spinner-border text-primary" role="status">
                        <span class="sr-only">Загрузка...</span>
                    </div>
                    <p class="mt-2">Загрузка деталей задачи...</p>
                </div>

                <div class="task-modal-content d-none">
                    <div id="task-modal-error" class="alert alert-danger d-none mb-3" role="alert"></div>
                    <!-- Task Status Checkbox -->
                    <div class="d-flex align-items-center justify-content-between mb-3">
                        <div class="d-flex align-items-center">
                            <div class="task-status-circle mr-3">
                                <div class="circle bg-white status-circle-clickable d-flex align-items-center justify-content-center position-relative"
                                    style="cursor: pointer;" id="modal-status-circle">
                                    <i data-feather="check" class="icon icon-sm absolute-center hover-icon"></i>
                                </div>
                            </div>
                            <h4 id="task-title" class="mb-0" data-needs-review="" data-user-id=""></h4>
                        </div>

                        <div class="d-flex align-items-center">
                            <!-- Labels -->
                            <div id="task-labels-badges" class="d-flex flex-wrap mr-2"></div>
                            <!-- Priority Badge -->
                            <div id="task-priority-badge" class="d-flex align-items-center"></div>
                        </div>
                    </div>

                    <hr style="background-color: #00AAFF80; height: 2px;">

                    <div class="row">
                        <div class="col-md-8">
                            <!-- Description Section -->
                            <div class="mb-4">
                                <h6 class="text-muted font-weight-bold mb-3">Описание</h6>
                                <div id="task-description" class="mb-4  task-description"></div>
                            </div>

                            <!-- Files Section -->
                            <div class="mb-4">
                                <h6 class="text-muted font-weight-bold mb-3">Файлы</h6>
                                <div id="task-files" class="d-flex flex-wrap gap-3 my-3">
                                    <!-- Files will be loaded here dynamically -->
                                </div>
                            </div>

                            <!-- Custom Department Files Section -->
                            <div class="mb-4" id="custom-department-files-section" style="display: none;">
                                <h6 class="text-muted font-weight-bold mb-3" id="custom-department-files-label">Дополнительные файлы</h6>
                                <div id="custom-department-files" class="d-flex flex-wrap gap-3 my-3">
                                    <!-- Custom department files will be loaded here dynamically -->
                                </div>
                            </div>

                            <!-- Subtasks Section -->
                            <div class="mb-4">
                                <h6 class="text-muted mb-3">Подзадачи</h6>
                                <div id="task-subtasks" class="mb-4">
                                    <!-- Subtasks will be dynamically added here -->
                                </div>
                            </div>

                            <!-- Comments Section -->

                        </div>

                        <div class="col-md-4">
                            <!-- Task Metadata -->
                            <div class="">
                                <div class="mb-3 task-modal-list-item">
                                    <p class="text-muted mb-0">Ссылка на задачу:</p>
                                    <div class="input-group input-group-sm">
                                        <input type="text" class="form-control" id="task-share-link" readonly>
                                        <div class="input-group-append">
                                            <button type="button" class="btn btn-outline-primary" id="task-share-copy-btn">
                                                Копировать
                                            </button>
                                        </div>
                                    </div>
                                </div>

                                <div class="mb-3 task-modal-list-item">
                                    <p class="text-muted mb-0">Доски задач:</p>
                                    <p id="task-departments" class="mb-0"></p>
                                </div>

                                <div class="mb-3 task-modal-list-item">
                                    <p class="text-muted mb-0">Дата постановки:</p>
                                    <p id="task-created-at" class="mb-0"></p>
                                </div>

                                <div class="mb-3 task-modal-list-item">
                                    <p class="text-muted mb-0">Плановая дата завершения:</p>
                                    <p id="task-completion-date" class="mb-0"></p>
                                </div>

                                <div class="mb-3 task-modal-list-item">
                                    <div class="d-flex justify-content-between align-items-center flex-grow-1">
                                        <div>
                                            <p class="text-muted mb-0">Ответственные:</p>
                                            <p id="task-responsible" class="mb-0"></p>
                                        </div>
                                        <button type="button" class="btn btn-sm btn-outline-primary d-none"
                                            id="change-responsible-btn">
                                            Изменить
                                        </button>
                                    </div>
                                </div>

                                <div class="mb-3 task-modal-list-item">
                                    <p class="text-muted mb-0">Наблюдатели:</p>
                                    <p id="task-observers" class="mb-0"></p>
                                </div>

                                <div class="mb-3 task-modal-list-item">
                                    <p class="text-muted mb-0">Постановщик:</p>
                                    <p id="task-creator" class="mb-0"></p>
                                </div>

                                <div class="mb-3 task-modal-list-item">
                                    <p class="text-muted mb-0">Дата завершения:</p>
                                    <p id="task-finished-at" class="mb-0"></p>
                                </div>

                                <div class="mb-3 task-modal-list-item">
                                    <p class="text-muted mb-0">Дата приема:</p>
                                    <p id="task-completed-at" class="mb-0"></p>
                                </div>

                                <div class="mb-3 task-modal-list-item d-none"
                                    id="task-waiting-after-resolution-at-wrapper">
                                    <p class="text-muted mb-0">Отправлено в ожидание:</p>
                                    <p id="task-waiting-after-resolution-at" class="mb-0"></p>
                                </div>

                                <div class="mb-3 task-modal-list-item d-none" id="task-rejected-at-wrapper">
                                    <p class="text-muted mb-0">Дата отклонения:</p>
                                    <p id="task-rejected-at" class="mb-0"></p>
                                </div>

                                <div class="mb-3 ">
                                    <p id="task-needs-review" class="mb-0 text-danger"></p>
                                </div>
                            </div>
                        </div>

                        <div class="col-md-12">
                            <div class="mb-4 task-comment-compose">
                                <h6 class="text-muted mb-3">Комментарии к задаче</h6>
                                <div id="task-comments-container" class="mb-3">
                                    <!-- Task comments will be loaded here -->
                                    <div class="task-comments-loading text-center py-3">
                                        <div class="spinner-border spinner-border-sm text-primary" role="status">
                                            <span class="sr-only">Загрузка...</span>
                                        </div>
                                        <p class="text-muted mt-2 mb-0">Загрузка комментариев...</p>
                                    </div>
                                </div>
                                <div id="task-comment-reply-preview" class="mb-2 d-none p-2 rounded" style="background-color: #e9ecef; border-left: 4px solid #007bff;">
                                    <div class="d-flex justify-content-between align-items-start">
                                        <small class="text-muted"><strong>Ответ для:</strong> <span id="task-reply-to-name"></span></small>
                                        <button type="button" class="btn btn-sm btn-link p-0 text-muted cancel-reply-btn" title="Отмена ответа">&times;</button>
                                    </div>
                                    <div id="task-reply-to-text" class="small text-secondary mt-1" style="max-height: 40px; overflow: hidden; text-overflow: ellipsis;"></div>
                                </div>
                                <input type="hidden" id="task-comment-parent-id" value="">
                                <div class="form-group mb-2">
                                    <textarea class="form-control tinymce2" id="task-comment-input" rows="3"
                                        placeholder="Введите ваш комментарий"></textarea>
                                    <div class="d-flex justify-content-end mt-2">
                                        <button type="button" class="btn btn-link btn-sm px-2 comment-attach-btn"
                                            id="task-comment-attachment-btn">
                                            <i data-feather="paperclip" class="icon-sm text-muted"></i>
                                            <span class="ml-1">Прикрепить</span>
                                        </button>
                                    </div>
                                    <input type="file" id="task-comment-attachment" class="d-none" multiple accept="image/*,.pdf,.doc,.docx,.xls,.xlsx,.zip,.rar">
                                    <input type="hidden" id="task-comment-media-ids" value="">
                                    <div id="task-attachment-preview" class="mt-2 d-none"></div>
                                </div>
                                <button type="button" class="btn btn-primary btn-block" id="task-comment-submit">Отправить
                                    комментарий</button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Task Delegation Modal -->
<div class="modal fade" id="taskDelegationModal" tabindex="-1" role="dialog"
    aria-labelledby="taskDelegationModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content" style="border-radius: 20px">
            <div class="modal-header">
                <h5 class="modal-title" id="taskDelegationModalLabel">Делегировать задачу</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <label for="new-responsible-select">Выберите нового ответственного:</label>
                    <select class="form-control select2" id="new-responsible-select" style="width: 100%;">
                        <option value="">Загрузка...</option>
                    </select>
                </div>
                <div id="delegation-empty-hint" class="alert alert-warning d-none" role="alert">
                    <small>Нет доступных сотрудников: делегирование возможно коллеге из <strong>отдела задачи</strong> или из <strong>вашего подразделения (филиала)</strong>. При необходимости добавьте отделы к задаче в редактировании.</small>
                </div>
                <div class="alert alert-info">
                    <small>Текущий ответственный будет автоматически добавлен в наблюдатели.</small>
                </div>
                <div id="delegation-error" class="alert alert-danger d-none"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Отмена</button>
                <button type="button" class="btn btn-primary" id="confirm-delegation-btn">Делегировать</button>
            </div>
        </div>
    </div>
</div>
