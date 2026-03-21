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
                    
                    // Bind collapse/expand event handler
                    bindCollapseExpandHandler();
                    
                    // Initialize Panzoom after tree is rendered
                    initializePanzoom();

                    setTimeout(function() {
                        syncCollapsedState();
                        collapseAllOnLoad();
                    }, 200);
                }, $);

                console.log('Tree object assigned:', subdivisionTree);
            } catch (error) {
                console.error('Error rendering tree:', error);
                $('#subdivision-tree').html(
                    '<div class="alert alert-danger">Ошибка при загрузке дерева подразделений</div>');
            }
        }

        function bindCollapseExpandHandler() {
            console.log('Binding collapse/expand handler');
            
            // Bind click event to all collapse switches - use mousedown to capture state before click
            $(document).off('mousedown', '.collapse-switch').on('mousedown', '.collapse-switch', function(e) {
                console.log('Collapse switch mousedown');
                
                const $collapseSwitch = $(this);
                const $node = $collapseSwitch.closest('.subdivision-node');
                const nodeId = $node.attr('id');
                
                // Check current state before the click processes
                const wasCollapsed = $node.hasClass('collapsed');
                
                console.log('Node:', nodeId, 'Was collapsed:', wasCollapsed);
                
                // Store the state for the click handler
                $collapseSwitch.data('wasCollapsed', wasCollapsed);
            });
            
            // Bind click event to handle after the state change
            $(document).off('click', '.collapse-switch').on('click', '.collapse-switch', function(e) {
                console.log('Collapse switch clicked');
                
                const $collapseSwitch = $(this);
                const $node = $collapseSwitch.closest('.subdivision-node');
                const nodeId = $node.attr('id');
                
                // Get the state we stored before the click
                const wasCollapsed = $collapseSwitch.data('wasCollapsed');
                
                // Skip if we're in the middle of collapsing grandchildren
                if (isCollapsingGrandchildren) {
                    console.log('Skipping handler - currently collapsing grandchildren');
                    return;
                }
                
                // Let the default Treant.js behavior happen first, then check if we need to collapse grandchildren
                setTimeout(function() {
                    const isNowExpanded = !$node.hasClass('collapsed');
                    console.log('After click - Is now expanded:', isNowExpanded);
                    console.log('Condition check: wasCollapsed =', wasCollapsed, '&& isNowExpanded =', isNowExpanded, '=', (wasCollapsed && isNowExpanded));
                    
                    // Handle both expand and collapse cases
                    if (wasCollapsed && isNowExpanded && !isCollapsingGrandchildren) {
                        console.log('Node was expanded, collapsing grandchildren');
                        collapseAllGrandchildren(nodeId);
                    } else if (!wasCollapsed && !isNowExpanded && !isCollapsingGrandchildren) {
                        console.log('Node was collapsed, collapsing all descendants');
                        collapseAllDescendants(nodeId);
                    } else {
                        console.log('Condition not met - no action needed');
                    }
                }, 50);
            });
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
                const $collapseSwitch = $subdivisionNode.children('.collapse-switch');
                
                console.log('Node clicked:', nodeId, 'Switch found:', $collapseSwitch.length);
                
                if ($collapseSwitch.length > 0) {
                    // Capture the state before triggering the click
                    const wasCollapsed = $subdivisionNode.hasClass('collapsed');
                    console.log('Node state before click:', nodeId, 'Was collapsed:', wasCollapsed);
                    
                    // Store the state for the click handler
                    $collapseSwitch.data('wasCollapsed', wasCollapsed);
                    
                    // Trigger the collapse switch click
                    $collapseSwitch[0].click();
                } else {
                    console.log('No collapse switch found - node might not have children');
                }
            });
        }

        let isCollapsingGrandchildren = false; // Flag to prevent recursive calls
        
        function collapseAllGrandchildren(parentNodeId) {
            console.log('collapseAllGrandchildren called for:', parentNodeId);
            
            if (isCollapsingGrandchildren) {
                console.log('Already collapsing grandchildren, skipping...');
                return;
            }
            
            isCollapsingGrandchildren = true;
            
            // Simple approach: collapse all nodes that are 2+ levels deeper than the expanded node
            const $parentNode = $('#' + parentNodeId);
            if ($parentNode.length === 0) {
                console.log('Parent node not found:', parentNodeId);
                isCollapsingGrandchildren = false;
                return;
            }
            
            const parentLevel = getNodeLevel($parentNode);
            // We want to collapse direct children that have their own children
            // So if parent is level 1, we want to collapse level 2 nodes that have children
            const directChildrenLevel = parentLevel + 1;
            
            console.log('Parent level:', parentLevel, 'Direct children level:', directChildrenLevel);
            
            let collapsedCount = 0;
            
            // Find and collapse all direct children that have children (collapse switches)
            $('.subdivision-node').each(function() {
                const $node = $(this);
                const nodeLevel = getNodeLevel($node);
                const nodeId = $node.attr('id');
                
                // If this is a direct child of the expanded parent
                if (nodeLevel === directChildrenLevel) {
                    const $collapseSwitch = $node.children('.collapse-switch');
                    const isCollapsed = $node.hasClass('collapsed');
                    
                    console.log('Checking direct child:', nodeId, 'Level:', nodeLevel, 'Has switch:', $collapseSwitch.length > 0, 'Is collapsed:', isCollapsed);
                    
                    // If this direct child has children and is not already collapsed, collapse it
                    if ($collapseSwitch.length > 0 && !isCollapsed) {
                        console.log('Collapsing direct child:', nodeId);
                        // Directly trigger Treant's collapse without our event handler
                        $collapseSwitch.data('wasCollapsed', false); // Prevent our handler from running
                        $collapseSwitch[0].click();
                        collapsedCount++;
                    }
                }
            });
            
            console.log('Total nodes collapsed:', collapsedCount);
            
            // Reset the flag after a delay
            setTimeout(function() {
                isCollapsingGrandchildren = false;
            }, 500);
        }
        
        function collapseAllDescendants(parentNodeId) {
            console.log('collapseAllDescendants called for:', parentNodeId);
            
            if (isCollapsingGrandchildren) {
                console.log('Already collapsing, skipping...');
                return;
            }
            
            isCollapsingGrandchildren = true;
            
            const $parentNode = $('#' + parentNodeId);
            if ($parentNode.length === 0) {
                console.log('Parent node not found:', parentNodeId);
                isCollapsingGrandchildren = false;
                return;
            }
            
            const parentLevel = getNodeLevel($parentNode);
            
            console.log('Parent level:', parentLevel, 'Collapsing all descendants');
            
            let collapsedCount = 0;
            
            // Collapse all nodes that are deeper than the parent level
            $('.subdivision-node').each(function() {
                const $node = $(this);
                const nodeLevel = getNodeLevel($node);
                const nodeId = $node.attr('id');
                
                // If this node is deeper than the parent level
                if (nodeLevel > parentLevel) {
                    const $collapseSwitch = $node.children('.collapse-switch');
                    const isCollapsed = $node.hasClass('collapsed');
                    
                    console.log('Checking descendant:', nodeId, 'Level:', nodeLevel, 'Has switch:', $collapseSwitch.length > 0, 'Is collapsed:', isCollapsed);
                    
                    // If this descendant has children and is not already collapsed, collapse it
                    if ($collapseSwitch.length > 0 && !isCollapsed) {
                        console.log('Collapsing descendant:', nodeId);
                        // Directly trigger Treant's collapse without our event handler
                        $collapseSwitch.data('wasCollapsed', false); // Prevent our handler from running
                        $collapseSwitch[0].click();
                        collapsedCount++;
                    }
                }
            });
            
            console.log('Total descendants collapsed:', collapsedCount);
            
            // Reset the flag after a delay
            setTimeout(function() {
                isCollapsingGrandchildren = false;
            }, 500);
        }
        
        function getNodeLevel($node) {
            const classes = $node.attr('class') || '';
            const levelMatch = classes.match(/level-(\d+)/);
            return levelMatch ? parseInt(levelMatch[1]) : 1;
        }

        function getSubdivisionIdFromNode(nodeId) {
            if (nodeId === 'root-node') {
                return null;
            }
            return nodeId.replace('subdivision-', '');
        }

        function collapseAllOnLoad() {
            isCollapsingGrandchildren = true;
            $('.subdivision-node').each(function() {
                var $node = $(this);
                var level = getNodeLevel($node);
                if (level <= 1) return;
                var $sw = $node.children('.collapse-switch');
                if ($sw.length && !$node.hasClass('collapsed')) {
                    $sw[0].click();
                }
            });
            setTimeout(function() { isCollapsingGrandchildren = false; }, 500);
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

            panzoomInstance = Panzoom(elem, {
                maxScale: 3,
                minScale: 0.05,
                step: 0.15,
                startScale: 1,
                canvas: true,
                contain: 'outside',
                cursor: 'move',
                excludeClass: 'panzoom-exclude'
            });

            console.log('Panzoom initialized:', panzoomInstance);

            // Update zoom percentage display
            updateZoomDisplay();

            // Listen to zoom changes to update display
            elem.addEventListener('panzoomchange', function(event) {
                updateZoomDisplay();
            });

            $('#zoom-in-btn').off('click').on('click', function() {
                panzoomInstance.zoomIn();
            });

            $('#zoom-out-btn').off('click').on('click', function() {
                panzoomInstance.zoomOut();
            });

            $('#zoom-reset-btn').off('click').on('click', function() {
                panzoomInstance.reset();
            });

            $('#zoom-fit-btn').off('click').on('click', function() {
                fitTreeToScreen();
            });

            var parent = elem.parentElement;
            parent.addEventListener('wheel', panzoomInstance.zoomWithWheel);

            setTimeout(function() { fitTreeToScreen(); }, 300);
        }

        function fitTreeToScreen() {
            if (!panzoomInstance) return;
            var elem = document.getElementById('subdivision-tree');
            var container = elem.parentElement;
            var cW = container.clientWidth;
            var cH = container.clientHeight || 500;
            var tW = elem.scrollWidth;
            var tH = elem.scrollHeight;
            if (tW === 0 || tH === 0) return;
            var scale = Math.min(cW / tW, cH / tH, 1);
            scale = Math.max(scale, 0.05);
            panzoomInstance.zoom(scale, { animate: true });
            panzoomInstance.pan(0, 0, { animate: true });
            updateZoomDisplay();
        }

        function updateZoomDisplay() {
            if (panzoomInstance) {
                var scale = panzoomInstance.getScale();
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
