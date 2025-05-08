<div class="filter-controls mb-4">
    <div class="card">
        <div class="card-body">
            <form id="filter-form" class="row">
                <div class="col-md-3 mb-3 mb-md-0">
                    <div class="form-group mb-0">
                        <label for="search">Поиск</label>
                        <input type="text" class="form-control" id="search" name="search" placeholder="Поиск задач...">
                    </div>
                </div>
                
                <div class="col-md-3 mb-3 mb-md-0">
                    <div class="form-group mb-0">
                        <label for="priority">Приоритет</label>
                        <select class="form-control" id="priority" name="priority">
                            <option value="">Все приоритеты</option>
                            <option value="low">Низкий</option>
                            <option value="medium">Средний</option>
                            <option value="high">Высокий</option>
                        </select>
                    </div>
                </div>
                
                <div class="col-md-3 mb-3 mb-md-0">
                    <div class="form-group mb-0">
                        <label>Тип задачи</label>
                        <div class="custom-control custom-switch mt-2">
                            <input type="checkbox" class="custom-control-input" id="cycling" name="cycling" value="1" {{ request()->get('cycling') ? 'checked' : '' }}>
                            <label class="custom-control-label" for="cycling">Циклические задачи</label>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-3 mb-3 mb-md-0">
                    <div class="form-group mb-0">
                        <label>Действия</label>
                        <div class="d-flex mt-2">
                            <button type="submit" class="btn btn-primary mr-2">
                                <i data-feather="filter" class="icon-sm mr-1"></i> Фильтр
                            </button>
                            <button type="button" id="refresh-tasks" class="btn btn-outline-secondary">
                                <i data-feather="refresh-cw" class="icon-sm"></i>
                            </button>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

<div id="notifications"></div>
