@php
    /** @var array $availableSettings */
    /** @var array $selected */
    
    $settingLabels = [
        'edit_departments' => 'Редактирование досок задач',
        'edit_tasks' => 'Редактирование задач',
        'complete_tasks' => 'Завершение задач'
    ];
@endphp
<div class="pb-3">
    <label>Настройки доступа</label>
    <div class="card">
        <div class="card-body">
            <div class="row" id="access-switches">
                @foreach ($availableSettings as $settingName)
                    @php 
                        $checked = in_array($settingName, old('access_settings', $selected ?? []));
                        $label = $settingLabels[$settingName] ?? $settingName;
                    @endphp
                    <div class="col-md-6 mb-3">
                        <div class="d-flex justify-content-between align-items-center">
                            <span>{{ $label }}</span>
                            <div class="form-check form-switch">
                                <input type="checkbox" class="form-check-input access-switch" name="access_settings[]"
                                    data-setting-name="{{ $settingName }}" value="{{ $settingName }}"
                                    {{ $checked ? 'checked' : '' }}>
                                <span class="custom-indicator ms-2"
                                    style="display: none; font-size: 0.8rem; color: #6c757d;">
                                    <i class="fas fa-user-edit" title="Индивидуальная настройка"></i>
                                </span>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
            <div class="d-flex justify-content-between align-items-center mt-2">
                <small id="access-status" class="text-muted">Если не выбрано, будут использоваться настройки
                    роли.</small>
                <button type="button" id="reset-access-to-role" class="btn btn-sm btn-outline-secondary"
                    style="display: none;">Сбросить к настройкам роли</button>
            </div>
        </div>
    </div>
</div>

@push('js')
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const roleSelect = document.getElementById('roles');
            const accessSwitches = document.querySelectorAll('.access-switch');
            const accessStatus = document.getElementById('access-status');
            const resetButton = document.getElementById('reset-access-to-role');
            let currentRoleId = null;
            let hasCustomSettings = false;

            // Track original state to detect changes
            const originalStates = {};
            accessSwitches.forEach(switchEl => {
                const settingName = switchEl.dataset.settingName;
                originalStates[settingName] = switchEl.checked;
            });

            // Store role settings for comparison
            let currentRoleSettings = {};

            // Function to check if current settings match role settings
            function checkIfMatchesRoleSettings() {
                if (!currentRoleId) return Promise.resolve(false);

                // If we don't have role settings yet, fetch them
                if (Object.keys(currentRoleSettings).length === 0) {
                    return fetch(`{{ route('access.role.settings', ['roleId' => ':id']) }}`.replace(':id', currentRoleId))
                        .then(response => response.json())
                        .then(data => {
                            // Store role settings for future comparisons
                            currentRoleSettings = {};
                            data.settings.forEach(setting => {
                                currentRoleSettings[setting.name] = setting.value;
                            });

                            // Now compare current switch states with role settings
                            return compareWithRoleSettings();
                        })
                        .catch(error => {
                            console.error('Error fetching role settings for comparison:', error);
                            return false;
                        });
                } else {
                    // We already have role settings, just compare
                    return Promise.resolve(compareWithRoleSettings());
                }
            }

            // Compare current switch states with stored role settings
            function compareWithRoleSettings() {
                if (Object.keys(currentRoleSettings).length === 0) return false;

                // Check if all switches match their role settings
                for (const switchEl of accessSwitches) {
                    const settingName = switchEl.dataset.settingName;
                    if (currentRoleSettings[settingName] !== undefined &&
                        switchEl.checked !== currentRoleSettings[settingName]) {
                        console.log(
                            `Mismatch: Switch ${settingName} is ${switchEl.checked} but role setting is ${currentRoleSettings[settingName]}`
                        );
                        return false; // Found a mismatch
                    }
                }

                console.log('All settings match role settings');
                return true; // All settings match role settings
            }

            // Function to update visual indicators
            function updateIndicators() {
                let customCount = 0;
                accessSwitches.forEach(switchEl => {
                    const settingName = switchEl.dataset.settingName;
                    const indicator = switchEl.parentElement.querySelector('.custom-indicator');

                    if (originalStates[settingName] !== undefined && switchEl.checked !== originalStates[
                            settingName]) {
                        indicator.style.display = 'inline';
                        customCount++;
                    } else {
                        indicator.style.display = 'none';
                    }
                });

                hasCustomSettings = customCount > 0;

                if (hasCustomSettings) {
                    // Check if settings match role settings despite being changed from original
                    checkIfMatchesRoleSettings().then(matches => {
                        if (matches) {
                            accessStatus.textContent = 'Настройки совпадают с настройками роли';
                            accessStatus.classList.remove('text-primary');
                            accessStatus.classList.add('text-success');
                            resetButton.style.display = 'none';
                        } else {
                            accessStatus.textContent = 'Используются индивидуальные настройки';
                            accessStatus.classList.remove('text-muted', 'text-success');
                            accessStatus.classList.add('text-primary');
                            resetButton.style.display = 'block';
                        }
                    });
                } else if (currentRoleId) {
                    accessStatus.textContent = 'Используются настройки роли';
                    accessStatus.classList.remove('text-primary', 'text-success');
                    accessStatus.classList.add('text-muted');
                    resetButton.style.display = 'none';
                } else {
                    accessStatus.textContent = 'Если не выбрано, будут использоваться настройки роли.';
                    accessStatus.classList.remove('text-primary', 'text-success');
                    accessStatus.classList.add('text-muted');
                    resetButton.style.display = 'none';
                }
            }

            // Function to load role settings
            function loadRoleSettings(roleId) {
                if (!roleId) return;

                fetch(`{{ route('access.role.settings', ['roleId' => ':id']) }}`.replace(':id', roleId))
                    .then(response => response.json())
                    .then(data => {
                        // Clear existing role settings cache
                        currentRoleSettings = {};

                        // Update switches based on role settings and cache role settings
                        data.settings.forEach(setting => {
                            currentRoleSettings[setting.name] = setting.value;
                        });

                        accessSwitches.forEach(switchEl => {
                            const settingName = switchEl.dataset.settingName;
                            const setting = data.settings.find(s => s.name === settingName);
                            if (setting) {
                                switchEl.checked = setting.value;
                                originalStates[settingName] = setting.value;
                            }
                        });

                        currentRoleId = roleId;
                        accessStatus.textContent = `Используются настройки роли: ${data.role}`;
                        updateIndicators();
                    })
                    .catch(error => {
                        console.error('Error loading role settings:', error);
                    });
            }

            // Define role priority (same as in NotificationService)
            const rolePriority = [
                'Руководитель компании',
                'Руководитель отдела',
                'Администратор',
                'Сотрудник',
                'Super-Admin'
            ];

            // Function to get highest priority role ID
            function getHighestPriorityRoleId(selectedRoleIds) {
                if (!selectedRoleIds || selectedRoleIds.length === 0) return null;

                // First, get all roles data to match IDs with names
                return fetch("{{ route('access.roles.list') }}")
                    .then(response => response.json())
                    .then(roles => {
                        // Filter to only selected roles
                        const selectedRoles = roles.filter(role => selectedRoleIds.includes(role.id
                            .toString()));

                        // Sort by priority
                        selectedRoles.sort((a, b) => {
                            const priorityA = rolePriority.indexOf(a.name);
                            const priorityB = rolePriority.indexOf(b.name);

                            // If role not in priority list, put it at the end
                            if (priorityA === -1) return 1;
                            if (priorityB === -1) return -1;

                            // Otherwise sort by priority index (lower index = higher priority)
                            return priorityA - priorityB;
                        });

                        // Return the highest priority role ID
                        return selectedRoles.length > 0 ? selectedRoles[0].id : null;
                    });
            }

            // Handle role selection change - using jQuery for Select2 compatibility
            $(roleSelect).on('change', function() {
                const selectedValues = $(this).val() || [];
                if (selectedValues.length > 0) {
                    getHighestPriorityRoleId(selectedValues)
                        .then(highestPriorityRoleId => {
                            if (!highestPriorityRoleId) return;

                            if (hasCustomSettings) {
                                if (confirm(
                                        'Загрузить настройки доступа для выбранной роли? Это перезапишет ваши индивидуальные настройки.'
                                    )) {
                                    loadRoleSettings(highestPriorityRoleId);
                                }
                            } else {
                                loadRoleSettings(highestPriorityRoleId);
                            }
                        });
                }
            });

            // Handle switch changes
            accessSwitches.forEach(switchEl => {
                switchEl.addEventListener('change', function() {
                    // Force a fresh comparison with role settings when switches change
                    if (currentRoleId) {
                        checkIfMatchesRoleSettings().then(matches => {
                            console.log('Switch changed, matches role settings:',
                                matches);
                            updateIndicators();
                        });
                    } else {
                        updateIndicators();
                    }
                });
            });

            // Handle reset button
            resetButton.addEventListener('click', function() {
                const selectedValues = $(roleSelect).val() || [];
                if (selectedValues.length > 0) {
                    getHighestPriorityRoleId(selectedValues)
                        .then(highestPriorityRoleId => {
                            if (highestPriorityRoleId) {
                                loadRoleSettings(highestPriorityRoleId);
                            }
                        });
                }
            });

            // Check if user already has individual settings
            function hasIndividualSettings() {
                // If we're in edit mode and there are access settings already selected,
                // consider these as individual settings
                return accessSwitches.length > 0 && Array.from(accessSwitches).some(sw => sw
                    .checked);
            }

            // Initial load - respect individual settings if they exist, but check if they match role settings
            const userHasIndividualSettings = hasIndividualSettings();
            if (userHasIndividualSettings) {
                // Get the highest priority role to compare settings
                const initialSelectedValues = $(roleSelect).val() || [];
                if (initialSelectedValues.length > 0) {
                    getHighestPriorityRoleId(initialSelectedValues)
                        .then(highestPriorityRoleId => {
                            if (highestPriorityRoleId) {
                                // First load role settings to populate currentRoleSettings
                                fetch(`{{ route('access.role.settings', ['roleId' => ':id']) }}`.replace(':id', highestPriorityRoleId))
                                    .then(response => response.json())
                                    .then(data => {
                                        // Cache role settings
                                        currentRoleSettings = {};
                                        data.settings.forEach(setting => {
                                            currentRoleSettings[setting.name] = setting.value;
                                        });
                                        currentRoleId = highestPriorityRoleId;

                                        // Now check if individual settings match role settings
                                        const matchesRoleSettings = compareWithRoleSettings();

                                        if (matchesRoleSettings) {
                                            // If they match, show that they match role settings
                                            accessStatus.textContent =
                                                'Настройки совпадают с настройками роли';
                                            accessStatus.classList.remove('text-muted');
                                            accessStatus.classList.add('text-success');
                                            resetButton.style.display = 'none';

                                            // Set original states to current states to not mark as custom
                                            accessSwitches.forEach(switchEl => {
                                                const settingName = switchEl.dataset.settingName;
                                                originalStates[settingName] = switchEl.checked;
                                            });
                                            hasCustomSettings = false;
                                        } else {
                                            // If they don't match, mark as custom
                                            accessSwitches.forEach(switchEl => {
                                                const settingName = switchEl.dataset.settingName;
                                                originalStates[settingName] =
                                                    false; // Set different from current to mark as custom
                                            });
                                            hasCustomSettings = true;
                                            accessStatus.textContent =
                                                'Используются индивидуальные настройки';
                                            accessStatus.classList.remove('text-muted');
                                            accessStatus.classList.add('text-primary');
                                            resetButton.style.display = 'block';
                                        }

                                        updateIndicators();
                                    });
                            }
                        });
                } else {
                    // No role selected, just mark as individual settings
                    accessSwitches.forEach(switchEl => {
                        const settingName = switchEl.dataset.settingName;
                        originalStates[settingName] = false; // Set different from current to mark as custom
                    });
                    hasCustomSettings = true;
                    accessStatus.textContent = 'Используются индивидуальные настройки';
                    accessStatus.classList.remove('text-muted');
                    accessStatus.classList.add('text-primary');
                    resetButton.style.display = 'block';
                    updateIndicators();
                }
            } else {
                // No individual settings, load role settings
                const initialSelectedValues = $(roleSelect).val() || [];
                if (initialSelectedValues.length > 0) {
                    getHighestPriorityRoleId(initialSelectedValues)
                        .then(highestPriorityRoleId => {
                            if (highestPriorityRoleId) {
                                loadRoleSettings(highestPriorityRoleId);
                            }
                        });
                }
            }
        });
    </script>
@endpush
