<script>
    $(document).ready(function() {
        const baseUrl = document.querySelector('meta[name="base-url"]').content;
        let subdivisionTree = null;

        // Initialize the tree
        initializeTree();

        function initializeTree() {
            if (window.subdivisionTreeData && window.subdivisionTreeData.nodeStructure) {
                renderTree(window.subdivisionTreeData);
            } else {
                // Create default root node if no data
                const defaultData = {
                    chart: {
                        container: '#subdivision-tree',
                        rootOrientation: 'NORTH',
                        nodeAlign: 'CENTER',
                        connectors: {
                            type: 'step'
                        },
                        node: {
                            HTMLclass: 'subdivision-node'
                        }
                    },
                    nodeStructure: {
                        // text: {
                        // name: 'Leadership'
                        // },
                        HTMLclass: 'subdivision-node root-node',
                        HTMLid: 'root-node',
                        children: []
                    }
                };
                renderTree(defaultData);
            }
        }

        function renderTree(treeData) {
            try {
                subdivisionTree = new Treant(treeData, function() {
                    addInteractiveElements();
                });
            } catch (error) {
                console.error('Error rendering tree:', error);
                $('#subdivision-tree').html(
                    '<div class="alert alert-danger">Ошибка при загрузке дерева подразделений</div>');
            }
        }

        function addInteractiveElements() {
            // Add plus icons to nodes that can have children (levels 1 and 2)
            $('.subdivision-node').each(function() {
                const nodeId = $(this).attr('id');
                const isRoot = $(this).hasClass('root-node');
                const isLevel1 = $(this).hasClass('level-1');
                const isLevel2 = $(this).hasClass('level-2');

                // Add eye icon to all nodes
                if (!$(this).find('.eye-icon').length) {
                    $(this).append('<div class="eye-icon" data-node-id="' + nodeId +
                        '" title="Просмотр деталей"><i data-feather="eye" class="icon-xs"></i></div>'
                    );
                }

                // Add plus icon to root and level 1 nodes
                if ((isRoot || isLevel1 || isLevel2) && !$(this).find('.plus-icon').length) {
                    // Check if we can add more level 2 subdivisions
                    if (isLevel1 && !window.canCreateLevel2) {
                        // Don't add plus icon if we can't create more level 2 subdivisions
                        return;
                    }

                    $(this).append('<div class="plus-icon" data-node-id="' + nodeId +
                        '" data-parent-id="' + getSubdivisionIdFromNode(nodeId) +
                        '" title="Добавить подразделение"><i data-feather="plus" class="icon-sm"></i></div>'
                    );
                }
            });

            // Bind click events
            bindClickEvents();

            // Replace feather icons
            feather.replace();
        }

        function bindClickEvents() {
            // Plus icon click
            $(document).off('click', '.plus-icon').on('click', '.plus-icon', function(e) {
                e.stopPropagation();
                const parentId = $(this).data('parent-id');
                openCreateModal(parentId);
            });

            // Eye icon click
            $(document).off('click', '.eye-icon').on('click', '.eye-icon', function(e) {
                e.stopPropagation();
                const nodeId = $(this).data('node-id');
                const subdivisionId = getSubdivisionIdFromNode(nodeId);
                openDetailsModal(subdivisionId);
            });
        }

        function getSubdivisionIdFromNode(nodeId) {
            if (nodeId === 'root-node') {
                return null;
            }
            return nodeId.replace('subdivision-', '');
        }

        function openCreateModal(parentId) {
            $('#parentSubdivisionId').val(parentId || '');
            $('#subdivisionName').val('');
            $('#createSubdivisionModal').modal('show');
        }

        function openDetailsModal(subdivisionId) {
            if (!subdivisionId) {
                // Handle root node - show basic info
                showRootNodeDetails();
                return;
            }

            $('#subdivisionDetailsModal').modal('show');
            $('#detailsLoading').show();
            $('#detailsContent').hide();
            $('#detailsError').hide();

            // Fetch subdivision details
            $.ajax({
                url: `${baseUrl}/subdivisions/${subdivisionId}`,
                method: 'GET',
                success: function(response) {
                    if (response.success) {
                        displaySubdivisionDetails(response.data);
                    } else {
                        showDetailsError(response.message || 'Ошибка при загрузке данных');
                    }
                },
                error: function(xhr) {
                    const message = xhr.responseJSON?.message || 'Ошибка при загрузке данных';
                    showDetailsError(message);
                },
                complete: function() {
                    $('#detailsLoading').hide();
                }
            });
        }

        function showRootNodeDetails() {
            // $('#subdivisionDetailsModalLabel').text('Leadership - Корневой узел');
            // $('#subdivisionNameDisplay').text('Leadership');
            $('#subdivisionLevelDisplay').text('Корневой (1)');
            $('#headUserInfo').html('<p class="text-muted">Не применимо для корневого узла</p>');
            $('#usersList').html('<p class="text-muted">Пользователи назначаются дочерним подразделениям</p>');
            $('#totalUsersCount').text('0');

            $('#detailsLoading').hide();
            $('#detailsContent').show();
            $('#detailsError').hide();
            $('#subdivisionDetailsModal').modal('show');
        }

        function displaySubdivisionDetails(data) {
            const subdivision = data.subdivision;
            const headUser = data.head_user;
            const users = data.users;
            const totalCount = data.total_count;

            // Update modal title and basic info
            $('#subdivisionDetailsModalLabel').text(`${subdivision.name} - Детали`);
            $('#subdivisionNameDisplay').text(subdivision.name);
            $('#subdivisionLevelDisplay').text(`Уровень ${subdivision.level}`);

            // Update head user info
            if (headUser) {

                const headUserRole = headUser.roles && headUser.roles.length > 0 ?
                    headUser.roles.map(role => role.name).join(', ') :
                    'Руководитель отдела';
                $('#headUserInfo').html(`
                <div class="d-flex align-items-center">
                    <div class="mr-3">
                        <i data-feather="user" class=" text-primary"></i>
                    </div>
                    <div>
                        <p class="mb-1"><strong>${headUser.name}${headUser.surname ? ' ' + headUser.surname : ''}${headUser.position ? ' ' + headUser.position : ''}</strong></p>
                        <p class="mb-0 text-muted">${headUser.phone || 'Телефон не указан'}</p>
                        <small class="text-primary">${headUserRole}</small>
                    </div>
                </div>
            `);
            } else {
                $('#headUserInfo').html('<p class="text-muted">Руководитель не назначен</p>');
            }

            // Update users list
            if (users && users.length > 0) {
                let usersHtml =
                    '<div class="table-responsive"><table class="table table-sm"><thead><tr><th>Имя</th><th>Телефон</th><th>Роль</th></tr></thead><tbody>';
                users.forEach(user => {
                    console.log(user);
                    const displayName = user.name + (user.surname ? ' ' + user.surname : '') + (user.position ? ' ' + user.position : '');
                    usersHtml += `
                    <tr>
                        <td>${displayName}</td>
                        <td>${user.phone || 'Не указан'}</td>
                        <td><span class="badge bg-secondary text-white">${user.role}</span></td>
                    </tr>
                `;
                });
                usersHtml += '</tbody></table></div>';
                $('#usersList').html(usersHtml);
            } else {
                $('#usersList').html('<p class="text-muted">Нет сотрудников</p>');
            }

            // Update total count
            $('#totalUsersCount').text(totalCount);

            // Show content
            $('#detailsContent').show();
            $('#detailsError').hide();

            // Replace feather icons
            feather.replace();
        }

        function showDetailsError(message) {
            $('#errorMessage').text(message);
            $('#detailsError').show();
            $('#detailsContent').hide();
        }

        // Handle create subdivision form submission
        $('#createSubdivisionForm').on('submit', function(e) {
            e.preventDefault();

            const submitBtn = $(this).find('button[type="submit"]');
            const spinner = submitBtn.find('.spinner-border');
            const formData = new FormData(this);

            // Reset validation
            $('.form-control').removeClass('is-invalid');
            $('.invalid-feedback').text('');

            // Show loading
            submitBtn.prop('disabled', true);
            spinner.show();

            $.ajax({
                url: `${baseUrl}/subdivisions`,
                method: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                },
                success: function(response) {
                    if (response.success) {
                        $('#createSubdivisionModal').modal('hide');

                        // Show success message
                        Swal.fire({
                            icon: 'success',
                            title: 'Успех!',
                            text: response.message ||
                                'Подразделение успешно создано',
                            timer: 3000,
                            showConfirmButton: false
                        });

                        // Reload tree
                        reloadTree();
                    } else {
                        Swal.fire({
                            icon: 'error',
                            title: 'Ошибка!',
                            text: response.message ||
                                'Ошибка при создании подразделения'
                        });
                    }
                },
                error: function(xhr) {
                    if (xhr.status === 422) {
                        // Validation errors
                        const errors = xhr.responseJSON.errors;
                        Object.keys(errors).forEach(field => {
                            const input = $(`[name="${field}"]`);
                            input.addClass('is-invalid');
                            input.siblings('.invalid-feedback').text(errors[field][
                                0
                            ]);
                        });
                    } else {
                        const message = xhr.responseJSON?.message ||
                            'Ошибка при создании подразделения';
                        Swal.fire({
                            icon: 'error',
                            title: 'Ошибка!',
                            text: message
                        });
                    }
                },
                complete: function() {
                    submitBtn.prop('disabled', false);
                    spinner.hide();
                }
            });
        });

        function reloadTree() {
            $('#tree-loading').show();
            $('#subdivision-tree').empty();

            $.ajax({
                url: `${baseUrl}/subdivisions/tree/data`,
                method: 'GET',
                success: function(response) {
                    if (response.success) {
                        window.subdivisionTreeData = response.data;
                        renderTree(response.data);
                    } else {
                        $('#subdivision-tree').html(
                            '<div class="alert alert-danger">Ошибка при загрузке дерева</div>');
                    }
                },
                error: function() {
                    $('#subdivision-tree').html(
                        '<div class="alert alert-danger">Ошибка при загрузке дерева</div>');
                },
                complete: function() {
                    $('#tree-loading').hide();
                }
            });
        }

        // Reset modal when hidden
        $('#createSubdivisionModal').on('hidden.bs.modal', function() {
            $('#createSubdivisionForm')[0].reset();
            $('.form-control').removeClass('is-invalid');
            $('.invalid-feedback').text('');
        });
    });
</script>
