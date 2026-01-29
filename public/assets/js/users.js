/**
 * User Management JavaScript
 * Handles all user CRUD operations, filtering, pagination
 */

// Extend initPageScripts for users page
if (typeof window.initPageScripts === 'function') {
    const originalInitPageScripts = window.initPageScripts;
    
    window.initPageScripts = function() {
        // Check if we're on the users page FIRST - if so, don't call other page scripts
        if ($('#usersTable').length > 0) {
            console.log('Users page initialized');
        
        // Get base URL from global config
        const baseUrl = window.APP_BASE_URL || window.BASE_URL || '';
        
        // Global variables
        let currentPage = 1;
        let perPage = 25;
        let currentFilters = {};
        let userTypes = [];
        
        // Initialize shared filters
        if (typeof window.initSharedFilters === 'function') {
            window.initSharedFilters('users');
        } else {
            // Initialize filters manually if function doesn't exist
            initFilters();
        }
        
        // Initialize
        loadUserTypes();
        
        // Load users with a small delay to ensure DOM is ready
        setTimeout(function() {
            loadUsers();
        }, 100);
        
        // ====================================
        // INITIALIZE FILTERS
        // ====================================
        function initFilters() {
            const filterCard = $('#sharedFiltersCard');
            if (!filterCard.length) {
                return;
            }
            
            // Hide all filter fields first
            $('.filter-field').hide();
            
            // Show only relevant filters for users
            $('.filter-search').show();
            $('.filter-user-type').show();
            $('.filter-status').show();
            $('.filter-online-status').show();
            
            // Show export button for users
            $('#sharedExportBtn').css('display', 'block');
            
            // Set search placeholder
            $('#sharedSearchInput').attr('placeholder', 'Search by ID, name, email...');
        }
        
        // ====================================
        // LOAD USER TYPES (for dropdown)
        // ====================================
        function loadUserTypes() {
            $.ajax({
                url: `${baseUrl}users/getUserTypes`,
                method: 'GET',
                success: function(response) {
                    if (response.success) {
                        userTypes = response.data;
                        populateUserTypeDropdowns();
                    }
                }
            });
        }
        
        // Populate user type dropdowns
        function populateUserTypeDropdowns() {
            let options = '<option value="">Select Type</option>';
            let filterOptions = '<option value="">All Types</option>';
            
            userTypes.forEach(type => {
                options += `<option value="${type.user_type_id}">${type.user_type_name}</option>`;
                filterOptions += `<option value="${type.user_type_id}">${type.user_type_name}</option>`;
            });
            
            // Update modal dropdown
            $('#userTypeId').html(options);
            
            // Update shared filter dropdown
            $('#sharedFilterUserType').html(filterOptions);
        }
        
        // ====================================
        // FILTER VISIBILITY MANAGEMENT
        // ====================================
        
        function updateFilterVisibility() {
            const hasActiveFilters = checkActiveFilters();
            const filterActionsContainer = $('#filterActionsContainer');
            
            if (hasActiveFilters) {
                filterActionsContainer.removeClass('filter-actions-hidden').addClass('filter-actions-visible');
            } else {
                filterActionsContainer.removeClass('filter-actions-visible').addClass('filter-actions-hidden');
            }
        }
        
        function checkActiveFilters() {
            const search = $('#sharedSearchInput').val().trim();
            const userType = $('#sharedFilterUserType').val();
            const status = $('#sharedFilterStatus').val();
            const online = $('#sharedFilterOnline').val();
            
            // Return true if ANY filter has a value (active filters)
            return !!(search || userType || status || online);
        }
        
        // Update filter visibility on any filter change
        $('#sharedSearchInput, #sharedFilterUserType, #sharedFilterStatus, #sharedFilterOnline').off('input.filter-visibility').on('input.filter-visibility', function() {
            updateFilterVisibility();
        });
        
        // Update filter visibility on document ready
        $(document).ready(function() {
            setTimeout(updateFilterVisibility, 200);
        });
        
        // Export to CSV
        $('#exportUsersBtn').off('click').on('click', function() {
            const params = buildExportParams();
            const exportUrl = baseUrl + 'users/export' + (params ? '?' + params : '');
            window.location.href = exportUrl;
        });
        
        // Build export parameters from current filters
        function buildExportParams() {
            const params = [];
            const search = $('#sharedSearchInput').val().trim();
            const userType = $('#sharedFilterUserType').val();
            const status = $('#sharedFilterStatus').val();
            const online = $('#sharedFilterOnline').val();
            
            if (search) params.push('search=' + encodeURIComponent(search));
            if (userType) params.push('user_type_id=' + encodeURIComponent(userType));
            if (status) params.push('status=' + encodeURIComponent(status));
            if (online) params.push('is_online=' + encodeURIComponent(online));
            
            return params.join('&');
        }
        
        // ====================================
        // LOAD USERS TABLE
        // ====================================
        function loadUsers() {
            const params = new URLSearchParams({
                page: currentPage,
                per_page: perPage,
                ...currentFilters
            });
            
            $.ajax({
                url: `${baseUrl}users/list?${params}`,
                method: 'GET',
                beforeSend: function() {
                    $('#userTableBody').html(`
                        <tr>
                            <td colspan="8" class="text-center py-5">
                                <div class="spinner-border text-primary" role="status"></div>
                                <p class="mt-2 text-muted">Loading users...</p>
                            </td>
                        </tr>
                    `);
                },
                success: function(response) {
                    if (response.success) {
                        // Store all data for dynamic filtering
                        allUsersData = response.data;
                        renderUsersTable(response.data);
                        renderPagination(response.pagination);
                        if (response.stats) {
                            updateStats(response.stats);
                        }
                    }
                },
                error: function() {
                    $('#userTableBody').html(`
                        <tr>
                            <td colspan="8" class="text-center py-5 text-danger">
                                <i class="fas fa-exclamation-triangle fa-3x mb-3"></i>
                                <p>Error loading users. Please try again.</p>
                            </td>
                        </tr>
                    `);
                }
            });
        }
        
        // Make loadUsers available globally for refresh
        window.refreshCurrentPage = loadUsers;
        
        // ====================================
        // RENDER USERS TABLE
        // ====================================
        function renderUsersTable(users) {
            let html = '';
            
            if (!users || users.length === 0) {
                html = `
                    <tr>
                        <td colspan="8" class="text-center py-5">
                            <i class="fas fa-users fa-3x text-muted mb-3"></i>
                            <p class="text-muted">No users found</p>
                        </td>
                    </tr>
                `;
            } else {
                users.forEach(user => {
                    const statusBadge = getStatusBadge(user.status);
                    const onlineBadge = (user.is_online == 1 || user.is_online === true) ? 
                        '<span class="badge bg-success"><i class="fas fa-circle"></i> Online</span>' : 
                        '<span class="badge bg-secondary"><i class="fas fa-circle"></i> Offline</span>';
                    
                    // Store user data as JSON for easy access
                    const userData = JSON.stringify(user).replace(/"/g, '&quot;');
                    
                    html += `
                        <tr data-user-id="${user.user_id}">
                            <td>${user.user_id}</td>
                            <td>
                                <strong>${escapeHtml(user.first_name)} ${escapeHtml(user.last_name)}</strong>
                                ${user.external_user_id ? `<br><small class="text-muted">${escapeHtml(user.external_user_id)}</small>` : ''}
                            </td>
                            <td>${escapeHtml(user.email)}</td>
                            <td>${escapeHtml(user.user_type_name || 'N/A')}</td>
                            <td><span class="badge bg-info">${user.hour_balance || 0} hrs</span></td>
                            <td>${statusBadge}</td>
                            <td>${onlineBadge}</td>
                            <td>
                                <button class="btn btn-sm btn-outline-primary view-user-btn" 
                                        data-id="${user.user_id}" 
                                        title="View"
                                        style="border-color: #800000; color: #800000;">
                                    <i class="fas fa-eye"></i>
                                </button>
                                <button class="btn btn-sm btn-outline-secondary edit-user-btn" 
                                        data-id="${user.user_id}"
                                        data-user='${userData}'
                                        title="Edit"
                                        style="border-color: #6c757d; color: #6c757d;">
                                    <i class="fas fa-pen"></i>
                                </button>
                                <button class="btn btn-sm btn-outline-danger delete-user-btn" 
                                        data-id="${user.user_id}" 
                                        data-name="${escapeHtml(user.first_name + ' ' + user.last_name)}" 
                                        title="Delete"
                                        style="border-color: #dc3545; color: #dc3545;">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </td>
                        </tr>
                    `;
                });
            }
            
            $('#userTableBody').html(html);
        }
        
        // Get status badge
        function getStatusBadge(status) {
            const badges = {
                'active': '<span class="badge bg-success">Active</span>',
                'inactive': '<span class="badge bg-secondary">Inactive</span>',
                'suspended': '<span class="badge bg-danger">Suspended</span>'
            };
            return badges[status] || '<span class="badge bg-secondary">Unknown</span>';
        }
        
        // Escape HTML
        function escapeHtml(text) {
            if (!text) return '';
            const map = {
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&#039;'
            };
            return String(text).replace(/[&<>"']/g, m => map[m]);
        }
        
        // ====================================
        // RENDER PAGINATION
        // ====================================
        function renderPagination(pagination) {
            const { current_page, per_page, total, total_pages, showing_from, showing_to } = pagination;
            
            currentPage = parseInt(current_page, 10);
            perPage = parseInt(per_page, 10);
            $('#perPageSelect').val(perPage);
            
            $('#paginationInfo').html(`Showing ${showing_from || 0} to ${showing_to || 0} of ${total} users`);
            $('#tableInfo').html(`${total} total users`);
            
            let paginationHtml = '';
            
            // Previous button
            paginationHtml += current_page === 1 
                ? '<li class="page-item disabled"><span class="page-link">Previous</span></li>'
                : `<li class="page-item"><a class="page-link" href="#" data-page="${current_page - 1}">Previous</a></li>`;
            
            // Page numbers
            for (let i = 1; i <= total_pages; i++) {
                if (i === 1 || i === total_pages || (i >= current_page - 2 && i <= current_page + 2)) {
                    paginationHtml += `
                        <li class="page-item ${i === current_page ? 'active' : ''}">
                            <a class="page-link" href="#" data-page="${i}">${i}</a>
                        </li>
                    `;
                } else if (i === current_page - 3 || i === current_page + 3) {
                    paginationHtml += '<li class="page-item disabled"><span class="page-link">...</span></li>';
                }
            }
            
            // Next button
            paginationHtml += (current_page === total_pages || total_pages === 0)
                ? '<li class="page-item disabled"><span class="page-link">Next</span></li>'
                : `<li class="page-item"><a class="page-link" href="#" data-page="${current_page + 1}">Next</a></li>`;
            
            $('#paginationControls').html(paginationHtml);
        }
        
        // Update stats
        function updateStats(stats) {
            // Ensure stats object exists
            if (!stats) {
                stats = { total: 0, active: 0, online: 0, inactive: 0 };
            }
            
            // Update each stat, ensuring we have a valid number
            const total = parseInt(stats.total) || 0;
            const active = parseInt(stats.active) || 0;
            const online = parseInt(stats.online) || 0;
            const inactive = parseInt(stats.inactive) || 0;
            
            // Update using both jQuery and vanilla JS to ensure it works
            const totalEl = document.getElementById('statTotalUsers');
            const activeEl = document.getElementById('statActiveUsers');
            const onlineEl = document.getElementById('statOnlineUsers');
            const inactiveEl = document.getElementById('statInactiveUsers');
            
            // Update using vanilla JavaScript - preserve classes
            if (totalEl) {
                totalEl.textContent = total;
                totalEl.innerHTML = total;
                if (!totalEl.classList.contains('text-white')) {
                    totalEl.classList.add('text-white');
                }
            }
            
            if (activeEl) {
                activeEl.textContent = active;
                activeEl.innerHTML = active;
                if (!activeEl.classList.contains('text-white')) {
                    activeEl.classList.add('text-white');
                }
            }
            
            if (onlineEl) {
                onlineEl.textContent = online;
                onlineEl.innerHTML = online;
                if (!onlineEl.classList.contains('text-white')) {
                    onlineEl.classList.add('text-white');
                }
            }
            
            if (inactiveEl) {
                inactiveEl.textContent = inactive;
                inactiveEl.innerHTML = inactive;
                if (!inactiveEl.classList.contains('text-white')) {
                    inactiveEl.classList.add('text-white');
                }
            }
            
            // Also update using jQuery as backup - ensure text-white class
            $('#statTotalUsers').text(total).addClass('text-white');
            $('#statActiveUsers').text(active).addClass('text-white');
            $('#statOnlineUsers').text(online).addClass('text-white');
            $('#statInactiveUsers').text(inactive).addClass('text-white');
        }
        
        // ====================================
        // EVENT HANDLERS - PAGINATION
        // ====================================
        
        // Pagination click
        $(document).off('click', '#paginationControls a.page-link').on('click', '#paginationControls a.page-link', function(e) {
            e.preventDefault();
            if ($(this).parent().hasClass('disabled')) return false;
            
            const page = parseInt($(this).data('page'), 10);
            if (page && page > 0 && page !== currentPage) {
                currentPage = page;
                loadUsers();
            }
            return false;
        });
        
        // Per page change
        $('#perPageSelect').off('change').on('change', function() {
            perPage = parseInt($(this).val());
            currentPage = 1;
            loadUsers();
        });
        
        // ====================================
        // DYNAMIC FILTERING (No Reload)
        // ====================================
        
        // Store all users data for filtering
        let allUsersData = [];
        
        // Dynamic filter function
        function applyDynamicFilters() {
            const search = $('#sharedSearchInput').val().trim().toLowerCase();
            const userType = $('#sharedFilterUserType').val();
            const status = $('#sharedFilterStatus').val();
            const online = $('#sharedFilterOnline').val();
            
            const filteredUsers = allUsersData.filter(user => {
                // Search filter
                if (search) {
                    const searchText = `${user.first_name} ${user.last_name} ${user.email} ${user.user_type_name}`.toLowerCase();
                    if (!searchText.includes(search)) return false;
                }
                
                // User type filter
                if (userType && user.user_type_id != userType) return false;
                
                // Status filter
                if (status && user.status !== status) return false;
                
                // Online status filter
                if (online !== '' && ((online === '1' && user.is_online != 1) || (online === '0' && user.is_online == 1))) return false;
                
                return true;
            });
            
            // Re-render table with filtered data
            renderUsersTable(filteredUsers);
            
            // Update pagination info
            const total = filteredUsers.length;
            $('#paginationInfo').html(`Showing ${Math.min(1, total)} to ${Math.min(total, total)} of ${total} users`);
            $('#tableInfo').html(`${total} total users`);
            
            // Hide pagination controls for filtered results
            $('#paginationControls').html('');
        }
        
        // ====================================
        // EVENT HANDLERS - FILTERS (Dynamic)
        // ====================================
        
        // Search input
        $('#sharedSearchInput').off('input').on('input', function() {
            currentFilters.search = $(this).val();
            currentPage = 1;
            applyDynamicFilters();
            updateFilterVisibility();
        });
        
        // Filter changes
        $('#sharedFilterUserType, #sharedFilterStatus, #sharedFilterOnline').off('change').on('change', function() {
            currentFilters.user_type_id = $('#sharedFilterUserType').val();
            currentFilters.status = $('#sharedFilterStatus').val();
            currentFilters.is_online = $('#sharedFilterOnline').val();
            currentPage = 1;
            applyDynamicFilters();
            updateFilterVisibility();
        });
        
        // Clear filters
        $('#sharedClearFiltersBtn').off('click').on('click', function() {
            $('#sharedSearchInput').val('');
            $('#sharedFilterUserType, #sharedFilterStatus, #sharedFilterOnline').val('');
            currentFilters = {};
            currentPage = 1;
            
            // Use dynamic filtering instead of reload
            if (allUsersData.length > 0) {
                renderUsersTable(allUsersData);
                renderPagination({ current_page: 1, per_page: perPage, total: allUsersData.length, total_pages: 1, showing_from: 1, showing_to: allUsersData.length });
                $('#paginationInfo').html(`Showing 1 to ${allUsersData.length} of ${allUsersData.length} users`);
                $('#tableInfo').html(`${allUsersData.length} total users`);
            } else {
                loadUsers();
            }
            
            updateFilterVisibility();
        });
        
        // Refresh
        $('#sharedRefreshBtn').off('click').on('click', function() {
            loadUsers();
        });
        
        // Build export parameters from current filters
        function buildExportParams() {
            const params = [];
            const search = $('#sharedSearchInput').val().trim();
            const userType = $('#sharedFilterUserType').val();
            const status = $('#sharedFilterStatus').val();
            const online = $('#sharedFilterOnline').val();
            
            if (search) params.push('search=' + encodeURIComponent(search));
            if (userType) params.push('user_type_id=' + encodeURIComponent(userType));
            if (status) params.push('status=' + encodeURIComponent(status));
            if (online !== '') params.push('is_online=' + encodeURIComponent(online));
            
            return params.join('&');
        }
        
        // ====================================
        // ADD USER
        // ====================================
        $('#addUserBtn').off('click').on('click', function() {
            // Blur any active element to prevent aria-hidden warnings
            if (document.activeElement && document.activeElement.blur) {
                document.activeElement.blur();
            }
            
            clearValidationErrors();
            
            // Reset form
            $('#crudForm')[0].reset();
            $('#crudEntityId').val('');
            $('#crudAction').val('add');
            $('#crudEntityType').val('users');
            
            // Reset footer to normal
            $('#crudConfirmFooter').hide();
            $('#crudNormalFooter').show();
            
            // Set modal mode
            $('#crudFormModal').removeClass('mode-edit').addClass('mode-add');
            
            // Update title
            $('#crudModalIcon').removeClass().addClass('fas fa-user-plus me-2');
            $('#crudModalTitleText').text('Add New User');
            $('#crudSubmitText').text('Add');
            
            // Hide all entity fields, show only users
            $('.entity-fields').hide();
            $('.fields-users').show();
            
            // Show modal
            const bsModal = new bootstrap.Modal($('#crudFormModal')[0], {
                backdrop: true,
                keyboard: true,
                focus: false  // Prevent auto-focus to avoid aria-hidden issues
            });
            bsModal.show();
            
            // Focus on first field after modal is shown
            setTimeout(() => {
                $('#userFirstName').focus();
            }, 500);
        });
        
        // ====================================
        // VIEW USER
        // ====================================
        $(document).off('click', '.view-user-btn').on('click', '.view-user-btn', function() {
            const userId = $(this).data('id');
            
            // Fetch user data and show in view modal
            $.ajax({
                url: `${baseUrl}users/get/${userId}`,
                method: 'GET',
                success: function(response) {
                    if (response.success) {
                        openViewModal(userId, response.data);
                    }
                }
            });
        });
        
        // ====================================
        // OPEN VIEW MODAL
        // ====================================
        window.openViewModal = function(userId, userData) {
            const modal = $('#viewDetailsModal');
            
            // Blur any active element to prevent aria-hidden warnings
            if (document.activeElement && document.activeElement.blur) {
                document.activeElement.blur();
            }
            
            // Store data for edit button
            modal.data('user-id', userId);
            modal.data('user-data', userData);
            
            // Update title
            $('#viewModalTitleText').text('User Details');
            
            // Hide all view content, show loading
            $('.view-content').hide();
            $('#viewDetailsLoading').show();
            
            // Show modal
            const bsModal = new bootstrap.Modal(modal[0], {
                backdrop: true,
                keyboard: true,
                focus: false  // Prevent auto-focus to avoid aria-hidden issues
            });
            bsModal.show();
            
            // Display user data
            setTimeout(function() {
                displayUserViewData(userData);
            }, 300);
        };
        
        // ====================================
        // DISPLAY USER VIEW DATA
        // ====================================
        function displayUserViewData(user) {
            $('#viewDetailsLoading').hide();
            $('.view-users').show();
            
            // Format dates
            const createdDate = user.created_at ? new Date(user.created_at).toLocaleDateString('en-US', {
                year: 'numeric',
                month: 'long',
                day: 'numeric'
            }) : '-';
            
            const lastActivity = user.last_activity_at ? new Date(user.last_activity_at).toLocaleDateString('en-US', {
                year: 'numeric',
                month: 'long',
                day: 'numeric',
                hour: '2-digit',
                minute: '2-digit'
            }) : 'Never';
            
            // Set avatar
            const firstName = user.first_name || 'U';
            const firstLetter = firstName.charAt(0).toUpperCase();
            const hasProfilePic = user.profile_picture && user.profile_picture !== '';
            const avatarSrc = hasProfilePic
                ? `${baseUrl}uploads/profiles/${user.profile_picture}`
                : `data:image/svg+xml;utf8,<svg xmlns="http://www.w3.org/2000/svg" width="120" height="120" viewBox="0 0 120 120"><rect width="120" height="120" fill="%23800000"/><text x="50%" y="50%" dominant-baseline="middle" text-anchor="middle" font-family="Arial, sans-serif" font-size="50" fill="%23ffffff">${firstLetter}</text></svg>`;
            
            // Update fields
            $('#viewUserAvatar').attr('src', avatarSrc);
            $('#viewUserFullName').text((user.first_name || '') + ' ' + (user.last_name || ''));
            $('#viewUserId').text(user.user_id || '-');
            $('#viewUserEmail').text(user.email || '-');
            $('#viewUserType').text(user.user_type_name || '-');
            $('#viewUserHourBalance').html(`<span class="badge bg-info">${user.hour_balance || 0} hrs</span>`);
            
            // Online status
            const onlineStatus = (user.is_online == 1 || user.is_online === true) 
                ? '<span class="badge bg-success"><i class="fas fa-circle"></i> Online</span>'
                : '<span class="badge bg-secondary"><i class="fas fa-circle"></i> Offline</span>';
            $('#viewUserOnline').html(onlineStatus);
            
            // Status badge
            const statusBadge = getStatusBadge(user.status);
            $('#viewUserStatusBadge').html(statusBadge);
            
            $('#viewUserCreatedAt').text(createdDate);
            $('#viewUserLastActivity').text(lastActivity);
        }
        
        // Edit from view modal
        $('#viewEditBtn').off('click.users').on('click.users', function(e) {
            const modal = $('#viewDetailsModal');
            const userId = modal.data('user-id');
            const userData = modal.data('user-data');
            
            // Only handle if it's users - check if user data exists
            if (!userId && !userData) {
                return; // Let subscriptions handler take over
            }
            
            e.stopImmediatePropagation();
            e.preventDefault();
            
            // Blur active element before hiding modal
            if (document.activeElement) {
                document.activeElement.blur();
            }
            
            // Close view modal
            bootstrap.Modal.getInstance(modal[0]).hide();
            
            // Wait a bit then open edit modal
            setTimeout(function() {
                if (userData) {
                    openEditUserModal(userId, userData);
                } else {
                    // Fetch if not available
                    $.ajax({
                        url: `${baseUrl}users/get/${userId}`,
                        method: 'GET',
                        success: function(response) {
                            if (response.success) {
                                openEditUserModal(userId, response.data);
                            }
                        }
                    });
                }
            }, 300);
        });
        
        // ====================================
        // EDIT USER
        // ====================================
        $(document).off('click', '.edit-user-btn').on('click', '.edit-user-btn', function() {
            // Blur any active element to prevent aria-hidden warnings
            if (document.activeElement && document.activeElement.blur) {
                document.activeElement.blur();
            }
            
            clearValidationErrors();
            
            const userId = $(this).data('id');
            const userData = $(this).data('user');
            
            // If we have the data already, use it
            if (userData) {
                openEditUserModal(userId, userData);
            } else {
                // Fetch from server
                $.ajax({
                    url: `${baseUrl}users/get/${userId}`,
                    method: 'GET',
                    success: function(response) {
                        if (response.success) {
                            openEditUserModal(userId, response.data);
                        }
                    }
                });
            }
        });
        
        function openEditUserModal(userId, userData) {
            // Reset form
            $('#crudForm')[0].reset();
            $('#crudEntityId').val(userId);
            $('#crudAction').val('edit');
            $('#crudEntityType').val('users');
            
            // Reset footer to normal
            $('#crudConfirmFooter').hide();
            $('#crudNormalFooter').show();
            
            // Set modal mode
            $('#crudFormModal').removeClass('mode-add').addClass('mode-edit');
            
            // Update title
            $('#crudModalIcon').removeClass().addClass('fas fa-user-edit me-2');
            $('#crudModalTitleText').text('Edit User');
            $('#crudSubmitText').text('Update');
            
            // Hide all entity fields, show only users
            $('.entity-fields').hide();
            $('.fields-users').show();
            
            // Fill form
            $('#userFirstName').val(userData.first_name || '');
            $('#userLastName').val(userData.last_name || '');
            $('#userEmail').val(userData.email || '');
            $('#userTypeId').val(userData.user_type_id || '');
            $('#userHourBalance').val(userData.hour_balance || 0);
            $('#userStatus').val(userData.status || 'active');
            
            // Show modal
            const bsModal = new bootstrap.Modal($('#crudFormModal')[0], {
                backdrop: true,
                keyboard: true,
                focus: false  // Prevent auto-focus to avoid aria-hidden issues
            });
            bsModal.show();
        }
        
        // ====================================
        // DELETE USER - Using Modal
        // ====================================
        $(document).off('click', '.delete-user-btn').on('click', '.delete-user-btn', function() {
            const userId = $(this).data('id');
            const userName = $(this).data('name');
            
            // Open delete confirmation modal
            openDeleteModal(userId, userName, 'users');
        });
        
        // ====================================
        // OPEN DELETE MODAL
        // ====================================
        window.openDeleteModal = function(id, label, entityType = 'users') {
            $('#deleteEntityType').val(entityType);
            $('#deleteEntityId').val(id);
            $('#deleteEntityLabel').text(label);
            
            // Blur any active element to prevent aria-hidden warning
            if (document.activeElement && document.activeElement.blur) {
                document.activeElement.blur();
            }
            
            const modal = new bootstrap.Modal($('#deleteConfirmModal')[0], {
                backdrop: true,
                keyboard: true,
                focus: false  // Prevent auto-focus to avoid aria-hidden issues
            });
            modal.show();
        };
        
        // ====================================
        // TABLE SORTING FUNCTIONALITY
        // ====================================
        
        // Initialize sorting for users table
        function initializeUserTableSorting() {
            let sortOrder = {}; // Store sort order for each column
            
            $('#usersTable th.sortable').off('click').on('click', function() {
                const $th = $(this);
                const column = $th.data('column');
                const $table = $('#usersTable');
                const $tbody = $table.find('tbody');
                const rows = $tbody.find('tr').toArray();
                
                // Toggle sort order
                sortOrder[column] = sortOrder[column] === 'asc' ? 'desc' : 'asc';
                
                // Remove sort classes from all headers
                $table.find('th').removeClass('asc desc');
                $th.addClass(sortOrder[column]);
                
                // Sort rows
                rows.sort(function(a, b) {
                    const aValue = $(a).find('td').eq($th.index()).text().trim();
                    const bValue = $(b).find('td').eq($th.index()).text().trim();
                    
                    // Handle numeric sorting
                    if (column === 'user_id') {
                        return sortOrder[column] === 'asc' 
                            ? parseInt(aValue) - parseInt(bValue)
                            : parseInt(bValue) - parseInt(aValue);
                    }
                    
                    // Handle text sorting
                    if (sortOrder[column] === 'asc') {
                        return aValue.localeCompare(bValue);
                    } else {
                        return bValue.localeCompare(aValue);
                    }
                });
                
                // Re-append sorted rows
                $tbody.empty().append(rows);
            });
        }
        
        // Initialize sorting on page load
        initializeUserTableSorting();
        
        // ====================================
        // DYNAMIC TABLE FUNCTIONS
        // ====================================
        
        // Add user to table dynamically
        function addUserToTable(userData) {
            const statusBadge = getStatusBadge(userData.status);
            const onlineBadge = (userData.is_online == 1 || userData.is_online === true) ? 
                '<span class="badge bg-success"><i class="fas fa-circle"></i> Online</span>' : 
                '<span class="badge bg-secondary"><i class="fas fa-circle"></i> Offline</span>';
            
            // Store user data as JSON for easy access
            const userDataJson = JSON.stringify(userData).replace(/"/g, '&quot;');
            
            const userRow = `
                <tr data-user-id="${userData.user_id}">
                    <td>${userData.user_id}</td>
                    <td>
                        <strong>${escapeHtml(userData.first_name)} ${escapeHtml(userData.last_name)}</strong>
                        ${userData.external_user_id ? `<br><small class="text-muted">${escapeHtml(userData.external_user_id)}</small>` : ''}
                    </td>
                    <td>${escapeHtml(userData.email)}</td>
                    <td>${escapeHtml(userData.user_type_name || 'N/A')}</td>
                    <td><span class="badge bg-info">${userData.hour_balance || 0} hrs</span></td>
                    <td>${statusBadge}</td>
                    <td>${onlineBadge}</td>
                    <td>
                        <button class="btn btn-sm btn-outline-primary view-user-btn" 
                                data-id="${userData.user_id}" 
                                title="View"
                                style="border-color: #800000; color: #800000;">
                            <i class="fas fa-eye"></i>
                        </button>
                        <button class="btn btn-sm btn-outline-secondary edit-user-btn" 
                                data-id="${userData.user_id}"
                                data-user='${userDataJson}'
                                title="Edit"
                                style="border-color: #6c757d; color: #6c757d;">
                            <i class="fas fa-pen"></i>
                        </button>
                        <button class="btn btn-sm btn-outline-danger delete-user-btn" 
                                data-id="${userData.user_id}" 
                                data-name="${escapeHtml(userData.first_name + ' ' + userData.last_name)}" 
                                title="Delete"
                                style="border-color: #dc3545; color: #dc3545;">
                            <i class="fas fa-trash"></i>
                        </button>
                    </td>
                </tr>
            `;
            
            // Add at the top for ascending order (newest first)
            $('#userTableBody').prepend(userRow);
        }
        
        // Update user in table dynamically
        function updateUserInTable(userData) {
            const row = $(`#userTableBody tr[data-user-id="${userData.user_id}"]`);
            if (row.length) {
                const statusBadge = getStatusBadge(userData.status);
                const onlineBadge = (userData.is_online == 1 || userData.is_online === true) ? 
                    '<span class="badge bg-success"><i class="fas fa-circle"></i> Online</span>' : 
                    '<span class="badge bg-secondary"><i class="fas fa-circle"></i> Offline</span>';
                
                // Store user data as JSON for easy access
                const userDataJson = JSON.stringify(userData).replace(/"/g, '&quot;');
                
                row.find('td:eq(0)').text(userData.user_id);
                row.find('td:eq(1)').html(`
                    <strong>${escapeHtml(userData.first_name)} ${escapeHtml(userData.last_name)}</strong>
                    ${userData.external_user_id ? `<br><small class="text-muted">${escapeHtml(userData.external_user_id)}</small>` : ''}
                `);
                row.find('td:eq(2)').text(escapeHtml(userData.email));
                row.find('td:eq(3)').text(escapeHtml(userData.user_type_name || 'N/A'));
                row.find('td:eq(4)').html(`<span class="badge bg-info">${userData.hour_balance || 0} hrs</span>`);
                row.find('td:eq(5)').html(statusBadge);
                row.find('td:eq(6)').html(onlineBadge);
                
                // Update button data attributes
                row.find('.edit-user-btn').data('id', userData.user_id).data('user', userDataJson);
                row.find('.delete-user-btn').data('id', userData.user_id).data('name', `${userData.first_name} ${userData.last_name}`);
            }
        }
        
        // Remove user from table dynamically
        function removeUserFromTable(userId) {
            $(`#userTableBody tr[data-user-id="${userId}"]`).fadeOut(300, function() {
                $(this).remove();
            });
        }
        
        // ====================================
        // SUCCESS MODAL FUNCTION
        // ====================================
        function showSuccessModal(title, message) {
            // Check if modal exists and Bootstrap is loaded
            if (!$('#successModal').length) {
                console.error('Success modal not found in DOM');
                return;
            }
            
            // Check if Bootstrap is available
            if (typeof bootstrap === 'undefined') {
                console.error('Bootstrap is not loaded');
                return;
            }
            
            try {
                // Set modal content
                $('#successModalTitle').text(title);
                $('#successModalMessage').text(message);
                
                // Show modal with proper error handling
                const modalElement = $('#successModal')[0];
                const bsModal = new bootstrap.Modal(modalElement, {
                    backdrop: true,
                    keyboard: true,
                    focus: false
                });
                bsModal.show();
            } catch (error) {
                console.error('Error showing success modal:', error);
                // Fallback to alert if modal fails
                alert(`${title}: ${message}`);
            }
        }
        
        // ====================================
        // CONFIRM DELETE
        // ====================================
        window.confirmDelete = function() {
            const entity = $('#deleteEntityType').val();
            
            // Handle different entity types
            if (entity === 'users') {
                const userId = $('#deleteEntityId').val();
                const deleteBtn = $('#confirmDeleteBtn');
                const originalText = deleteBtn.html();
                
                deleteBtn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin me-1"></i> Deleting...');
                
                $.ajax({
                    url: `${baseUrl}users/delete/${userId}`,
                    method: 'POST',
                    data: {},
                    success: function(response) {
                        // Blur active element before hiding modal (fixes aria-hidden warning)
                        if (document.activeElement) {
                            document.activeElement.blur();
                        }
                        
                        bootstrap.Modal.getInstance($('#deleteConfirmModal')[0]).hide();
                        
                        if (response.success) {
                            // Show success modal
                            showSuccessModal('User Deleted Successfully', `User "${$('#deleteEntityLabel').text()}" has been removed from the system.`);
                            // Remove from table dynamically instead of reloading
                            removeUserFromTable(userId);
                        } else {
                            showSuccessModal('Delete Failed', response.message || 'Failed to delete user');
                        }
                    },
                    error: function(xhr) {
                        // Blur active element before hiding modal
                        if (document.activeElement) {
                            document.activeElement.blur();
                        }
                        
                        bootstrap.Modal.getInstance($('#deleteConfirmModal')[0]).hide();
                        
                        const errorMsg = xhr.responseJSON?.message || 'Error deleting user. Please try again.';
                        showSuccessModal('Delete Error', errorMsg);
                    },
                    complete: function() {
                        deleteBtn.prop('disabled', false).html(originalText);
                    }
                });
            } else if (entity === 'parking-section') {
                // Handle parking section deletion
                const sectionId = $('#deleteEntityId').val();
                const deleteBtn = $('#confirmDeleteBtn');
                const originalText = deleteBtn.html();
                
                deleteBtn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin me-1"></i> Deleting...');
                
                $.ajax({
                    url: `${baseUrl}parking/areas/sections/delete/${sectionId}`,
                    method: 'POST',
                    success: function(response) {
                        // Blur active element before hiding modal (fixes aria-hidden warning)
                        if (document.activeElement) {
                            document.activeElement.blur();
                        }
                        
                        bootstrap.Modal.getInstance($('#deleteConfirmModal')[0]).hide();
                        
                        if (response.success) {
                            // Show success modal
                            showSuccessModal('Section Deleted Successfully', `Section "${$('#deleteEntityLabel').text()}" has been removed from the system.`);
                            // Update UI via hook (no reload)
                            if (typeof window.onParkingSectionDeleted === 'function') {
                                window.onParkingSectionDeleted(sectionId);
                            }
                        } else {
                            showSuccessModal('Delete Failed', response.message || 'Failed to delete section');
                        }
                    },
                    error: function(xhr) {
                        // Blur active element before hiding modal
                        if (document.activeElement) {
                            document.activeElement.blur();
                        }
                        
                        bootstrap.Modal.getInstance($('#deleteConfirmModal')[0]).hide();
                        
                        const errorMsg = xhr.responseJSON?.message || 'Error deleting section. Please try again.';
                        showSuccessModal('Delete Error', errorMsg);
                    },
                    complete: function() {
                        deleteBtn.prop('disabled', false).html(originalText);
                    }
                });
            }
            // For other entity types, return without handling
        };
        
        // Attach confirmDelete to the button click
        $('#confirmDeleteBtn').off('click').on('click', function() {
            confirmDelete();
        });
        
        // ====================================
        // SUBMIT FORM
        // ====================================
        $('#crudSubmitBtn').off('click.users').on('click.users', function(e) {
            const entity = $('#crudEntityType').val();
            
            if (entity !== 'users') {
                return;
            }
            
            // Stop propagation to prevent other handlers
            e.stopImmediatePropagation();
            
            clearValidationErrors();
            
            const action = $('#crudAction').val();
            
            // Get form data for validation
            const formData = {
                first_name: $('#userFirstName').val().trim(),
                last_name: $('#userLastName').val().trim(),
                email: $('#userEmail').val().trim(),
                password: $('#userPassword').val(),
                user_type_id: $('#userTypeId').val(),
                hour_balance: $('#userHourBalance').val() || 0,
                status: $('#userStatus').val()
            };
            
            // Client-side validation - show errors below inputs
            let hasErrors = false;
            const errors = {};
            
            if (!formData.first_name) {
                errors.first_name = 'First name is required';
                hasErrors = true;
            }
            
            if (!formData.last_name) {
                errors.last_name = 'Last name is required';
                hasErrors = true;
            }
            
            if (!formData.email) {
                errors.email = 'Email is required';
                hasErrors = true;
            } else if (!isValidEmail(formData.email)) {
                errors.email = 'Please enter a valid email address';
                hasErrors = true;
            }
            
            if (action === 'add' && !formData.password) {
                errors.password = 'Password is required';
                hasErrors = true;
            } else if (action === 'add' && formData.password && formData.password.length < 8) {
                errors.password = 'Password must be at least 8 characters';
                hasErrors = true;
            }
            
            if (!formData.user_type_id) {
                errors.user_type_id = 'User type is required';
                hasErrors = true;
            }
            
            // Check for duplicate names (client-side validation)
            if (action === 'add' && formData.first_name && formData.last_name) {
                const fullName = `${formData.first_name} ${formData.last_name}`.toLowerCase();
                const existingUsers = $('#userTableBody tr').map(function() {
                    const nameText = $(this).find('td:nth-child(2) strong').text().toLowerCase();
                    return nameText;
                }).get();
                
                if (existingUsers.includes(fullName)) {
                    errors.first_name = 'A user with this name already exists';
                    errors.last_name = 'A user with this name already exists';
                    hasErrors = true;
                }
            }
            
            // Show validation errors if any
            if (hasErrors) {
                showValidationErrors(errors);
                // Focus on first invalid field
                const firstErrorField = Object.keys(errors)[0];
                $(`#crudFormModal [name="${firstErrorField}"]`).focus();
                return;
            }
            
            // Store form data for confirmation
            window.pendingCrudFormData = formData;
            window.pendingCrudAction = action;
            
            // Build confirmation summary
            const summaryHtml = `
                <div class="row">
                    <div class="col-md-6"><strong>Name:</strong></div>
                    <div class="col-md-6">${escapeHtml(formData.first_name + ' ' + formData.last_name)}</div>
                </div>
                <div class="row">
                    <div class="col-md-6"><strong>Email:</strong></div>
                    <div class="col-md-6">${escapeHtml(formData.email)}</div>
                </div>
                <div class="row">
                    <div class="col-md-6"><strong>User Type:</strong></div>
                    <div class="col-md-6">${$('#userTypeId option:selected').text() || 'N/A'}</div>
                </div>
                <div class="row">
                    <div class="col-md-6"><strong>Hour Balance:</strong></div>
                    <div class="col-md-6">${formData.hour_balance || 0} hrs</div>
                </div>
                <div class="row">
                    <div class="col-md-6"><strong>Status:</strong></div>
                    <div class="col-md-6">${formData.status || 'active'}</div>
                </div>
                ${action === 'add' && formData.password ? '<div class="row"><div class="col-md-6"><strong>Password:</strong></div><div class="col-md-6">••••••••</div></div>' : ''}
            `;
            
            // Change to confirmation view
            const message = action === 'add' 
                ? 'Are you sure you want to add this user?'
                : 'Are you sure you want to update this user?';
            const description = action === 'add'
                ? `You are about to add "${formData.first_name} ${formData.last_name}" to the system.`
                : `You are about to update user "${formData.first_name} ${formData.last_name}".`;
            
            $('#crudConfirmTitle').text('Confirm ' + (action === 'add' ? 'Add User' : 'Update User'));
            $('#crudConfirmMessage').text(message);
            $('#crudConfirmDescription').text(description);
            $('#crudConfirmSummary').html(summaryHtml);
            $('#crudConfirmYesText').text(action === 'add' ? 'Yes, Add User' : 'Yes, Update User');
            
            // Hide form section, show confirmation section
            $('#crudFormSection').hide();
            $('#crudConfirmSection').show();
            
            // Hide normal footer, show confirmation footer
            $('#crudNormalFooter').hide();
            $('#crudConfirmFooter').show();
        });
        
        // Cancel confirmation (No button)
        $('#crudConfirmCancelBtn').off('click').on('click', function() {
            // Show form section, hide confirmation section
            $('#crudFormSection').show();
            $('#crudConfirmSection').hide();
            
            // Hide confirmation footer, show normal footer
            $('#crudConfirmFooter').hide();
            $('#crudNormalFooter').show();
            
            // Clear stored data
            delete window.pendingCrudFormData;
            delete window.pendingCrudAction;
        });
        
        // Confirm button (Yes button)
        $('#crudConfirmYesBtn').off('click.users').on('click.users', function(e) {
            // Check entity type FIRST - only handle users
            const entity = $('#crudEntityType').val();
            
            if (entity !== 'users') {
                return; // Let other handlers (subscriptions) handle it
            }
            
            // Stop propagation to prevent other handlers
            e.stopImmediatePropagation();
            
            // Get stored form data
            const formData = window.pendingCrudFormData;
            const action = window.pendingCrudAction;
            const id = $('#crudEntityId').val();
            
            // Check if formData exists
            if (!formData) {
                console.error('No form data found in window.pendingCrudFormData');
                showSuccessModal('Error', 'Form data is missing. Please try again.');
                return;
            }
            
            // Remove password if empty for edit
            if (action === 'edit' && !formData.password) {
                delete formData.password;
            }
            
            const url = action === 'add' 
                ? `${baseUrl}users/create`
                : `${baseUrl}users/update/${id}`;
            
            const method = 'POST';
            
            // Show loading state
            const confirmBtn = $('#crudConfirmYesBtn');
            const originalText = confirmBtn.html();
            confirmBtn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-2"></span>Processing...');
            
            $.ajax({
                url: url,
                method: method,
                data: formData,
                success: function(response) {
                    if (response.success) {
                        // Close form modal
                        const bsModal = bootstrap.Modal.getInstance($('#crudFormModal')[0]);
                        bsModal.hide();
                        
                        // Reset footer
                        $('#crudConfirmFooter').hide();
                        $('#crudNormalFooter').show();
                        
                        // Show success modal
                        showSuccessModal(action === 'add' ? 'User Added Successfully' : 'User Updated Successfully', 
                                        action === 'add' 
                                            ? `User "${formData.first_name} ${formData.last_name}" has been added to the system.`
                                            : `User "${formData.first_name} ${formData.last_name}" has been updated successfully.`);
                        
                        // Update table dynamically instead of reloading
                        if (action === 'add' && response.data) {
                            addUserToTable(response.data);
                        } else if (action === 'edit' && response.data) {
                            updateUserInTable(response.data);
                        }
                        
                        // Clear stored data after successful operation
                        delete window.pendingCrudFormData;
                        delete window.pendingCrudAction;
                    } else {
                        // Show validation errors
                        if (response.errors) {
                            showValidationErrors(response.errors);
                            // Reset footer to normal
                            $('#crudConfirmFooter').hide();
                            $('#crudNormalFooter').show();
                        }
                    }
                },
                error: function(xhr) {
                    const response = xhr.responseJSON;
                    if (response && response.errors) {
                        showValidationErrors(response.errors);
                        // Reset footer to normal
                        $('#crudConfirmFooter').hide();
                        $('#crudNormalFooter').show();
                    }
                },
                complete: function() {
                    confirmBtn.prop('disabled', false).html(originalText);
                    // Only clear stored data on success, not on error
                    // This allows retry on failed requests
                }
            });
        });
        
        // ====================================
        // HELPER FUNCTIONS
        // ====================================
        function clearValidationErrors() {
            $('#crudFormModal .is-invalid').removeClass('is-invalid');
            $('#crudFormModal .invalid-feedback').text('').hide();
        }
        
        function showValidationErrors(errors) {
            clearValidationErrors();
            
            Object.keys(errors).forEach(field => {
                const input = $(`#crudFormModal [name="${field}"]`);
                const errorDiv = $(`#error-${field}`);
                
                if (input.length) {
                    input.addClass('is-invalid');
                    // Make sure the parent form group has the error styling
                    input.closest('.mb-3').addClass('has-error');
                }
                if (errorDiv.length) {
                    errorDiv.text(errors[field]).show();
                }
            });
        }
        
        // Email validation helper
        function isValidEmail(email) {
            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            return emailRegex.test(email);
        }
        
        // Reset footer when modal is closed
        $('#crudFormModal').off('hidden.bs.modal').on('hidden.bs.modal', function() {
            // Show form section, hide confirmation section
            $('#crudFormSection').show();
            $('#crudConfirmSection').hide();
            
            $('#crudConfirmFooter').hide();
            $('#crudNormalFooter').show();
            clearValidationErrors();
            // Clear stored data
            delete window.pendingCrudFormData;
            delete window.pendingCrudAction;
        });
        
        // If we reach here, we're on the users page and have initialized it
        // Return early to prevent other page scripts from running
        return;
        }
        
        // If NOT on users page, call original initPageScripts (for dashboard/analytics/logs)
        if (originalInitPageScripts && typeof originalInitPageScripts === 'function') {
            originalInitPageScripts();
        }
    };
} else {
    // If initPageScripts doesn't exist yet, create it
    window.initPageScripts = function() {
        // Check if we're on the users page
        if ($('#usersTable').length > 0) {
            console.log('Users page initialized (initPageScripts not defined yet)');
            // This shouldn't happen as dashboard.js should define it first
        }
    };
}

