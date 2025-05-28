@php
    /** @var \Illuminate\Support\Collection $types */
@endphp
<div class="pb-3">
    <label>Уведомления пользователя</label>
    <div class="card">
        <div class="card-body">
            <div class="row" id="notification-switches">
                @foreach ($types as $type)
                    @php $checked = in_array($type->id, old('notifications', $selected ?? [])); @endphp
                    <div class="col-md-6 mb-3">
                        <div class="d-flex justify-content-between align-items-center">
                            <span>{{ $type->name }}</span>
                            <div class="form-check form-switch">
                                <input type="checkbox" class="form-check-input notification-switch" name="notifications[]"
                                    data-type-id="{{ $type->id }}" value="{{ $type->id }}"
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
                <small id="notification-status" class="text-muted">Если не выбрано, будут использоваться настройки
                    роли.</small>
                <button type="button" id="reset-to-role" class="btn btn-sm btn-outline-secondary"
                    style="display: none;">Сбросить к настройкам роли</button>
            </div>
        </div>
    </div>
</div>

@push('js')
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const roleSelect = document.getElementById('roles');
            const notificationSwitches = document.querySelectorAll('.notification-switch');
            const notificationStatus = document.getElementById('notification-status');
            const resetButton = document.getElementById('reset-to-role');
            let currentRoleId = null;
            let hasCustomSettings = false;

            // Track original state to detect changes
            const originalStates = {};
            notificationSwitches.forEach(switchEl => {
                const typeId = switchEl.dataset.typeId;
                originalStates[typeId] = switchEl.checked;
            });

            // Store role settings for comparison
            let currentRoleSettings = {};

            // Function to check if current settings match role settings
            function checkIfMatchesRoleSettings() {
                if (!currentRoleId) return Promise.resolve(false);

                // If we don't have role settings yet, fetch them
                if (Object.keys(currentRoleSettings).length === 0) {
                    return fetch(`{{ route('notifications.role.settings', ['roleId' => ':id']) }}`.replace(':id', currentRoleId))
                        .then(response => response.json())
                        .then(data => {
                            // Store role settings for future comparisons
                            data.settings.forEach(setting => {
                                currentRoleSettings[setting.id] = setting.enabled;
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
                for (const switchEl of notificationSwitches) {
                    const typeId = parseInt(switchEl.dataset.typeId);
                    if (currentRoleSettings[typeId] !== undefined &&
                        switchEl.checked !== currentRoleSettings[typeId]) {
                        console.log(
                            `Mismatch: Switch ${typeId} is ${switchEl.checked} but role setting is ${currentRoleSettings[typeId]}`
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
                notificationSwitches.forEach(switchEl => {
                    const typeId = switchEl.dataset.typeId;
                    const indicator = switchEl.parentElement.querySelector('.custom-indicator');

                    if (originalStates[typeId] !== undefined && switchEl.checked !== originalStates[
                            typeId]) {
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
                            notificationStatus.textContent = 'Настройки совпадают с настройками роли';
                            notificationStatus.classList.remove('text-primary');
                            notificationStatus.classList.add('text-success');
                            resetButton.style.display = 'none';
                        } else {
                            notificationStatus.textContent = 'Используются индивидуальные настройки';
                            notificationStatus.classList.remove('text-muted', 'text-success');
                            notificationStatus.classList.add('text-primary');
                            resetButton.style.display = 'block';
                        }
                    });
                } else if (currentRoleId) {
                    notificationStatus.textContent = 'Используются настройки роли';
                    notificationStatus.classList.remove('text-primary', 'text-success');
                    notificationStatus.classList.add('text-muted');
                    resetButton.style.display = 'none';
                } else {
                    notificationStatus.textContent = 'Если не выбрано, будут использоваться настройки роли.';
                    notificationStatus.classList.remove('text-primary', 'text-success');
                    notificationStatus.classList.add('text-muted');
                    resetButton.style.display = 'none';
                }
            }

            // Function to load role settings
            function loadRoleSettings(roleId) {
                if (!roleId) return;

                fetch(`{{ route('notifications.role.settings', ['roleId' => ':id']) }}`.replace(':id', roleId))
                    .then(response => response.json())
                    .then(data => {
                        // Clear existing role settings cache
                        currentRoleSettings = {};

                        // Update switches based on role settings and cache role settings
                        data.settings.forEach(setting => {
                            currentRoleSettings[setting.id] = setting.enabled;
                        });

                        notificationSwitches.forEach(switchEl => {
                            const typeId = parseInt(switchEl.dataset.typeId);
                            const setting = data.settings.find(s => s.id === typeId);
                            if (setting) {
                                switchEl.checked = setting.enabled;
                                originalStates[typeId] = setting.enabled;
                            }
                        });

                        currentRoleId = roleId;
                        notificationStatus.textContent = `Используются настройки роли: ${data.role}`;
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
                return fetch("{{ route('notifications.roles.list') }}")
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
                                        'Загрузить настройки уведомлений для выбранной роли? Это перезапишет ваши индивидуальные настройки.'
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
            notificationSwitches.forEach(switchEl => {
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
                // If we're in edit mode and there are notification settings already selected,
                // consider these as individual settings
                return notificationSwitches.length > 0 && Array.from(notificationSwitches).some(sw => sw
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
                                fetch(`{{ route('notifications.role.settings', ['roleId' => ':id']) }}`.replace(':id', highestPriorityRoleId))
                                    .then(response => response.json())
                                    .then(data => {
                                        // Cache role settings
                                        currentRoleSettings = {};
                                        data.settings.forEach(setting => {
                                            currentRoleSettings[setting.id] = setting.enabled;
                                        });
                                        currentRoleId = highestPriorityRoleId;

                                        // Now check if individual settings match role settings
                                        const matchesRoleSettings = compareWithRoleSettings();

                                        if (matchesRoleSettings) {
                                            // If they match, show that they match role settings
                                            notificationStatus.textContent =
                                                'Настройки совпадают с настройками роли';
                                            notificationStatus.classList.remove('text-muted');
                                            notificationStatus.classList.add('text-success');
                                            resetButton.style.display = 'none';

                                            // Set original states to current states to not mark as custom
                                            notificationSwitches.forEach(switchEl => {
                                                const typeId = switchEl.dataset.typeId;
                                                originalStates[typeId] = switchEl.checked;
                                            });
                                            hasCustomSettings = false;
                                        } else {
                                            // If they don't match, mark as custom
                                            notificationSwitches.forEach(switchEl => {
                                                const typeId = switchEl.dataset.typeId;
                                                originalStates[typeId] =
                                                    false; // Set different from current to mark as custom
                                            });
                                            hasCustomSettings = true;
                                            notificationStatus.textContent =
                                                'Используются индивидуальные настройки';
                                            notificationStatus.classList.remove('text-muted');
                                            notificationStatus.classList.add('text-primary');
                                            resetButton.style.display = 'block';
                                        }

                                        updateIndicators();
                                    });
                            }
                        });
                } else {
                    // No role selected, just mark as individual settings
                    notificationSwitches.forEach(switchEl => {
                        const typeId = switchEl.dataset.typeId;
                        originalStates[typeId] = false; // Set different from current to mark as custom
                    });
                    hasCustomSettings = true;
                    notificationStatus.textContent = 'Используются индивидуальные настройки';
                    notificationStatus.classList.remove('text-muted');
                    notificationStatus.classList.add('text-primary');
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
