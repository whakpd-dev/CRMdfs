<script>
    $(document).ready(function() {
        const baseUrl = document.querySelector('meta[name="base-url"]').content;
        let subdivisionTree = null;
        let panzoomInstance = null;

        // Initialize the tree
        initializeTree();

        // Initialize Panzoom after tree is loaded
        // (will be called in renderTree callback)


        function initializeTree() {
            if (window.subdivisionTreeData && window.subdivisionTreeData.nodeStructure) {
                // console.log('Tree Data:', window.subdivisionTreeData);

                // // Small delay to ensure DOM is fully ready
                setTimeout(function() {
                    renderTree(window.subdivisionTreeData);
                }, 100);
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
                // Ensure container is visible and has dimensions
                // $('#subdivision-tree').show().css({
                //     'min-height': '400px',
                //     'width': '100%'
                // });

                // Pass jQuery as third parameter to enable collapse functionality
                subdivisionTree = new Treant(treeData, function() {
                    console.log('Tree initialized successfully');
                    addInteractiveElements();
                    
                    // Initialize Panzoom after tree is rendered
                    initializePanzoom();

                    // Collapse parent nodes of the deepest level after a delay
                    setTimeout(function() {
                        // Find the maximum level in the tree
                        let maxLevel = 0;
                        $('.subdivision-node').each(function() {
                            const classes = $(this).attr('class') || '';
                            const levelMatch = classes.match(/level-(\d+)/);
                            if (levelMatch) {
                                const level = parseInt(levelMatch[1]);
                                if (level > maxLevel) {
                                    maxLevel = level;
                                }
                            }
                        });
                        
                        console.log('Maximum level found:', maxLevel);
                        
                        // Find the deepest level that has nodes with children
                        // (parent nodes of the absolute deepest level)
                        let deepestParentLevel = 0;
                        $('.subdivision-node').each(function() {
                            const $node = $(this);
                            const classes = $node.attr('class') || '';
                            const levelMatch = classes.match(/level-(\d+)/);
                            const $collapseSwitch = $node.find('.collapse-switch');
                            
                            if (levelMatch && $collapseSwitch.length > 0) {
                                const level = parseInt(levelMatch[1]);
                                if (level > deepestParentLevel) {
                                    deepestParentLevel = level;
                                }
                            }
                        });
                        
                        console.log('Deepest parent level (nodes with children):', deepestParentLevel);
                        
                        // Don't manually collapse - Treant already handles it from backend
                        // Just sync the visual state
                        // (The backend already sets collapsed: true for deepest parent level)
                        
                        // Sync collapsed state after collapsing
                        setTimeout(function() {
                            syncCollapsedState();
                        }, 100);
                    }, 200);
                }, $);

                console.log('Tree object assigned:', subdivisionTree);
            } catch (error) {
                console.error('Error rendering tree:', error);
                $('#subdivision-tree').html(
                    '<div class="alert alert-danger">Ошибка при загрузке дерева подразделений</div>');
            }
        }

        function addInteractiveElements() {
            // Add interactive elements to all nodes
            $('.subdivision-node').each(function() {
                const nodeId = $(this).attr('id');
                const $node = $(this);
                const subdivisionId = getSubdivisionIdFromNode(nodeId);
                const isRootNode = $node.hasClass('level-1');

                // Add eye icon to all nodes (with panzoom-exclude to prevent pan interference)
                if (!$node.find('.eye-icon').length) {
                    $node.append('<div class="eye-icon panzoom-exclude" data-node-id="' + nodeId +
                        '" title="Просмотр деталей"><i data-feather="eye" class="icon-xs"></i></div>'
                    );
                }

                // Add plus icon to ALL nodes (unlimited levels, with panzoom-exclude)
                if (!$node.find('.plus-icon').length) {
                    $node.append('<div class="plus-icon panzoom-exclude" data-node-id="' + nodeId +
                        '" data-parent-id="' + subdivisionId +
                        '" title="Добавить подразделение"><i data-feather="plus" class="icon-sm"></i></div>'
                    );
                }

                // Add move icon to all nodes EXCEPT root (level 1)
                if (!isRootNode && !$node.find('.move-icon').length) {
                    const subdivisionName = $node.find('.node-name').text() || $node.text().trim();
                    $node.append('<div class="move-icon panzoom-exclude" data-subdivision-id="' + subdivisionId +
                        '" data-subdivision-name="' + subdivisionName +
                        '" title="Переместить подразделение"><i data-feather="move" class="icon-xs"></i></div>'
                    );
                }
            });

            // Bind click events
            bindClickEvents();

            // Replace feather icons
            feather.replace();
        }

        function bindClickEvents() {
            // Plus icon click - use event delegation
            $(document).off('click', '.plus-icon').on('click', '.plus-icon', function(e) {
                e.preventDefault();
                e.stopPropagation();
                e.stopImmediatePropagation();
                const parentId = $(this).data('parent-id');
                openCreateModal(parentId);
                return false;
            });

            // Eye icon click - use event delegation
            $(document).off('click', '.eye-icon').on('click', '.eye-icon', function(e) {
                e.preventDefault();
                e.stopPropagation();
                e.stopImmediatePropagation();
                const nodeId = $(this).data('node-id');
                const subdivisionId = getSubdivisionIdFromNode(nodeId);
                openDetailsModal(subdivisionId);
                return false;
            });

            // Move icon click - use event delegation
            $(document).off('click', '.move-icon').on('click', '.move-icon', function(e) {
                e.preventDefault();
                e.stopPropagation();
                e.stopImmediatePropagation();
                const subdivisionId = $(this).data('subdivision-id');
                const subdivisionName = $(this).data('subdivision-name');
                openMoveModal(subdivisionId, subdivisionName);
                return false;
            });

            // Node click to toggle collapse/expand
            $(document).off('click', '.subdivision-node').on('click', '.subdivision-node', function(e) {
                // Don't toggle if clicking on icons or the collapse switch itself
                if ($(e.target).closest('.plus-icon, .eye-icon, .move-icon, .collapse-switch').length > 0) {
                    return;
                }

                e.preventDefault();
                e.stopPropagation();

                const $subdivisionNode = $(this);
                const nodeId = $subdivisionNode.attr('id');
                
                // Based on the HTML structure, the collapse-switch is a CHILD of subdivision-node
                // <div class="node subdivision-node ...">
                //   <p class="node-name">...</p>
                //   <a class="collapse-switch"></a>  <-- This is what we need
                //   <div class="eye-icon">...</div>
                //   <div class="plus-icon">...</div>
                // </div>
                
                const $collapseSwitch = $subdivisionNode.children('.collapse-switch');
                
                console.log('Node:', nodeId, 'Switch found:', $collapseSwitch.length);
                
                if ($collapseSwitch.length > 0) {
                    // Trigger the collapse switch click
                    $collapseSwitch[0].click();
                } else {
                    console.log('No collapse switch found - node might not have children');
                }
            });
        }

        function getSubdivisionIdFromNode(nodeId) {
            if (nodeId === 'root-node') {
                return null;
            }
            return nodeId.replace('subdivision-', '');
        }

        function syncCollapsedState() {
            // Simply add has-children class to nodes with children
            $('.subdivision-node').each(function() {
                const $subdivisionNode = $(this);
                
                // Check if this node has children by looking for collapse-switch
                const $collapseSwitch = $subdivisionNode.find('.collapse-switch');
                const hasChildren = $collapseSwitch.length > 0;
                
                // Add 'has-children' class to subdivision-node if it has children
                if (hasChildren) {
                    $subdivisionNode.addClass('has-children');
                } else {
                    $subdivisionNode.removeClass('has-children');
                }
            });
        }

        function initializePanzoom() {
            const elem = document.getElementById('subdivision-tree');
            
            if (!elem) {
                console.error('Tree container not found');
                return;
            }

            // Initialize Panzoom
            panzoomInstance = Panzoom(elem, {
                maxScale: 3,
                minScale: 0.3,
                step: 0.2,
                startScale: 1,
                canvas: true, // Better performance for large trees
                contain: 'outside', // Allow panning outside container
                cursor: 'move',
                excludeClass: 'panzoom-exclude' // Exclude our icons from pan
            });

            console.log('Panzoom initialized:', panzoomInstance);

            // Update zoom percentage display
            updateZoomDisplay();

            // Listen to zoom changes to update display
            elem.addEventListener('panzoomchange', function(event) {
                updateZoomDisplay();
            });

            // Connect zoom buttons
            $('#zoom-in-btn').off('click').on('click', function() {
                panzoomInstance.zoomIn();
            });

            $('#zoom-out-btn').off('click').on('click', function() {
                panzoomInstance.zoomOut();
            });

            $('#zoom-reset-btn').off('click').on('click', function() {
                panzoomInstance.reset();
            });

            // Enable mouse wheel zoom
            const parent = elem.parentElement;
            parent.addEventListener('wheel', panzoomInstance.zoomWithWheel);

            console.log('Zoom controls connected');
        }

        function updateZoomDisplay() {
            if (panzoomInstance) {
                const scale = panzoomInstance.getScale();
                $('#current-zoom').text(Math.round(scale * 100) + '%');
            }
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
                    const displayName = user.name + (user.surname ? ' ' + user.surname : '') + (user
                        .position ? ' ' + user.position : '');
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

            // Store subdivision data in edit and delete buttons
            $('#editSubdivisionBtn').data('subdivision', subdivision);
            $('#deleteSubdivisionBtn').data('subdivision', subdivision);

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

        function openMoveModal(subdivisionId, subdivisionName) {
            $('#subdivision-to-move-name').text(subdivisionName);
            $('#move-subdivision-form').attr('action', `${baseUrl}/subdivisions/${subdivisionId}/move`);

            // Reset form
            $('#new-parent-subdivision-select').val('').trigger('change');

            // Load subdivisions for dropdown (excluding the one being moved)
            loadSubdivisionsForDropdown(subdivisionId);

            $('#move-subdivision-modal').modal('show');
        }

        function loadSubdivisionsForDropdown(excludeSubdivisionId) {
            $.ajax({
                url: `${baseUrl}/subdivisions/dropdown/data`,
                type: 'GET',
                success: function(response) {
                    if (response.success) {
                        let select = $('#new-parent-subdivision-select');
                        select.empty();
                        select.append('<option value="">-- Выберите подразделение --</option>');

                        // Filter out the subdivision being moved
                        let filteredData = response.data.filter(function(item) {
                            return item.id != excludeSubdivisionId;
                        });

                        filteredData.forEach(function(item) {
                            select.append('<option value="' + item.id + '">' + item.name + '</option>');
                        });

                        select.trigger('change');
                    }
                },
                error: function() {
                    Swal.fire({
                        icon: 'error',
                        title: 'Ошибка!',
                        text: 'Ошибка при загрузке списка подразделений'
                    });
                }
            });
        }

        // Initialize Select2 for subdivision dropdown
        function initializeSubdivisionSelect2() {
            $('#new-parent-subdivision-select').select2({
                placeholder: '-- Выберите подразделение --',
                allowClear: true,
                dropdownParent: $('#move-subdivision-modal')
            });
        }

        // Handle move form submission
        $('#move-subdivision-form').on('submit', function(e) {
            e.preventDefault();

            let formData = $(this).serialize();
            let actionUrl = $(this).attr('action');

            $.ajax({
                url: actionUrl,
                type: 'POST',
                data: formData,
                success: function(response) {
                    if (response.success) {
                        $('#move-subdivision-modal').modal('hide');
                        
                        Swal.fire({
                            icon: 'success',
                            title: 'Успех!',
                            text: response.message || 'Подразделение успешно перемещено',
                            timer: 3000,
                            showConfirmButton: false
                        });

                        // Reload tree to show updated structure
                        reloadTree();
                    } else {
                        Swal.fire({
                            icon: 'error',
                            title: 'Ошибка!',
                            text: response.message || 'Произошла ошибка при перемещении подразделения'
                        });
                    }
                },
                error: function(xhr) {
                    let errorMessage = 'Произошла ошибка при перемещении подразделения';
                    if (xhr.responseJSON && xhr.responseJSON.error) {
                        errorMessage = xhr.responseJSON.error;
                    } else if (xhr.responseJSON && xhr.responseJSON.message) {
                        errorMessage = xhr.responseJSON.message;
                    }
                    Swal.fire({
                        icon: 'error',
                        title: 'Ошибка!',
                        text: errorMessage
                    });
                }
            });
        });

        // Initialize Select2 when document is ready
        $(document).ready(function() {
            initializeSubdivisionSelect2();
        });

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

        // Edit subdivision button handler
        $(document).on('click', '#editSubdivisionBtn', function() {
            const subdivisionData = $(this).data('subdivision');
            if (subdivisionData) {
                // Close details modal
                $('#subdivisionDetailsModal').modal('hide');

                // Populate edit form
                $('#editSubdivisionId').val(subdivisionData.id);
                $('#editSubdivisionName').val(subdivisionData.name);

                // Show edit modal
                $('#editSubdivisionModal').modal('show');
            }
        });

        // Delete subdivision button handler
        $(document).on('click', '#deleteSubdivisionBtn', function() {
            const subdivisionData = $(this).data('subdivision');
            if (subdivisionData) {
                // Close details modal
                $('#subdivisionDetailsModal').modal('hide');

                // Populate delete confirmation
                $('#deleteSubdivisionName').text(subdivisionData.name);

                // Show inheritance info if has children
                let infoHtml = '';
                if (subdivisionData.children && subdivisionData.children.length > 0) {
                    if (subdivisionData.parent_id) {
                        infoHtml =
                            `<p class="text-info"><i data-feather="info" class="mr-1"></i>Дочерние подразделения (${subdivisionData.children.length}) будут перемещены к родительскому подразделению.</p>`;
                    } else {
                        infoHtml =
                            `<p class="text-info"><i data-feather="info" class="mr-1"></i>Дочерние подразделения (${subdivisionData.children.length}) станут корневыми подразделениями.</p>`;
                    }
                }
                $('#deleteSubdivisionInfo').html(infoHtml);

                // Store subdivision data for deletion
                $('#confirmDeleteSubdivision').data('subdivision', subdivisionData);

                // Show delete modal
                $('#deleteSubdivisionModal').modal('show');

                // Replace feather icons
                feather.replace();
            }
        });

        // Handle edit form submission
        $('#editSubdivisionForm').on('submit', function(e) {
            e.preventDefault();

            const form = $(this);
            const submitBtn = form.find('button[type="submit"]');
            const spinner = submitBtn.find('.spinner-border');
            const subdivisionId = $('#editSubdivisionId').val();

            // Show loading state
            submitBtn.prop('disabled', true);
            spinner.show();

            // Clear previous errors
            $('.form-control').removeClass('is-invalid');
            $('.invalid-feedback').text('');

            $.ajax({
                url: `${baseUrl}/subdivisions/${subdivisionId}`,
                method: 'PUT',
                data: form.serialize(),
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                },
                success: function(response) {
                    $('#editSubdivisionModal').modal('hide');

                    // Show success message
                    Swal.fire({
                        icon: 'success',
                        title: 'Успешно!',
                        text: 'Подразделение успешно обновлено',
                        timer: 3000,
                        showConfirmButton: false
                    });

                    // Reload page
                    location.reload();
                },
                error: function(xhr) {
                    if (xhr.status === 422) {
                        // Validation errors
                        const errors = xhr.responseJSON.errors;
                        Object.keys(errors).forEach(field => {
                            const input = form.find(`[name="${field}"]`);
                            input.addClass('is-invalid');
                            input.siblings('.invalid-feedback').text(errors[field][
                                0
                            ]);
                        });
                    } else {
                        Swal.fire({
                            icon: 'error',
                            title: 'Ошибка!',
                            text: 'Произошла ошибка при обновлении подразделения'
                        });
                    }
                },
                complete: function() {
                    submitBtn.prop('disabled', false);
                    spinner.hide();
                }
            });
        });

        // Handle delete confirmation
        $('#confirmDeleteSubdivision').on('click', function() {
            const subdivisionData = $(this).data('subdivision');
            const btn = $(this);
            const spinner = btn.find('.spinner-border');

            if (!subdivisionData) return;

            // Show loading state
            btn.prop('disabled', true);
            spinner.show();

            $.ajax({
                url: `${baseUrl}/subdivisions/${subdivisionData.id}`,
                method: 'DELETE',
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                },
                success: function(response) {
                    $('#deleteSubdivisionModal').modal('hide');

                    // Show success message
                    Swal.fire({
                        icon: 'success',
                        title: 'Успешно!',
                        text: 'Подразделение успешно удалено',
                        timer: 3000,
                        showConfirmButton: false
                    });

                    // Reload page
                    location.reload();
                },
                error: function(xhr) {
                    let errorMessage = 'Произошла ошибка при удалении подразделения';
                    if (xhr.responseJSON && xhr.responseJSON.message) {
                        errorMessage = xhr.responseJSON.message;
                    }
                    Swal.fire({
                        icon: 'error',
                        title: 'Ошибка!',
                        text: errorMessage
                    });
                },
                complete: function() {
                    btn.prop('disabled', false);
                    spinner.hide();
                }
            });
        });

        // Reset edit modal when hidden
        $('#editSubdivisionModal').on('hidden.bs.modal', function() {
            $('#editSubdivisionForm')[0].reset();
            $('.form-control').removeClass('is-invalid');
            $('.invalid-feedback').text('');
        });

        // Reset delete modal when hidden
        $('#deleteSubdivisionModal').on('hidden.bs.modal', function() {
            $('#deleteSubdivisionInfo').html('');
            $('#confirmDeleteSubdivision').removeData('subdivision');
        });
    });
</script>
