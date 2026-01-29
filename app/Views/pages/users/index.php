<div class="container-fluid">
    <!-- Enhanced Page Header -->
    <div class="card mb-4 border-0 shadow-sm">
        <div class="card-body py-4">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">
                <div>
                    <h2 class="mb-2 fw-bold">
                        <i class="fas fa-users me-3 text-primary"></i>Subscriber Management
                    </h2>
                    <p class="mb-0 text-muted">Manage subscribers and their accounts</p>
                </div>
                <button class="btn btn-maroon" id="addUserBtn">
                    <i class="fas fa-user-plus me-2"></i>Add Subscriber
                </button>
            </div>
        </div>
    </div>

    <!-- Enhanced Stats Row -->
    <div class="row mb-4 g-3">
        <div class="col-xl-3 col-lg-3 col-md-6 col-sm-6">
            <div class="card stats-card-modern h-100 border-0 shadow-sm hover-lift stats-card-maroon">
                <div class="card-body text-white position-relative overflow-hidden p-4">
                    <div class="d-flex align-items-center justify-content-between mb-3">
                        <div class="flex-grow-1">
                            <h5 class="mb-2 fw-semibold" style="font-size: 0.95rem; opacity: 0.9;">Total Subscribers</h5>
                            <h2 class="mb-0 fw-bold text-white" id="statTotalUsers" style="font-size: 2.5rem; line-height: 1.2;">-</h2>
                        </div>
                        <div class="stats-icon" style="font-size: 2.5rem; opacity: 0.2;">
                            <i class="fas fa-users"></i>
                        </div>
                    </div>
                    <p class="mb-0 text-white" style="opacity: 0.8; font-size: 0.9rem;">
                        <i class="fas fa-users me-2"></i>Registered
                    </p>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-lg-3 col-md-6 col-sm-6">
            <div class="card stats-card-modern h-100 border-0 shadow-sm hover-lift stats-card-gray">
                <div class="card-body text-white position-relative overflow-hidden p-4">
                    <div class="d-flex align-items-center justify-content-between mb-3">
                        <div class="flex-grow-1">
                            <h5 class="mb-2 fw-semibold" style="font-size: 0.95rem; opacity: 0.9;">Active Subscribers</h5>
                            <h2 class="mb-0 fw-bold text-white" id="statActiveUsers" style="font-size: 2.5rem; line-height: 1.2;">-</h2>
                        </div>
                        <div class="stats-icon" style="font-size: 2.5rem; opacity: 0.2;">
                            <i class="fas fa-check-circle"></i>
                        </div>
                    </div>
                    <p class="mb-0 text-white" style="opacity: 0.8; font-size: 0.9rem;">
                        <i class="fas fa-check-circle me-2"></i>Active
                    </p>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-lg-3 col-md-6 col-sm-6">
            <div class="card stats-card-modern h-100 border-0 shadow-sm hover-lift stats-card-gray">
                <div class="card-body text-white position-relative overflow-hidden p-4">
                    <div class="d-flex align-items-center justify-content-between mb-3">
                        <div class="flex-grow-1">
                            <h5 class="mb-2 fw-semibold" style="font-size: 0.95rem; opacity: 0.9;">Online Now</h5>
                            <h2 class="mb-0 fw-bold text-white" id="statOnlineUsers" style="font-size: 2.5rem; line-height: 1.2;">-</h2>
                        </div>
                        <div class="stats-icon" style="font-size: 2.5rem; opacity: 0.2;">
                            <i class="fas fa-circle"></i>
                        </div>
                    </div>
                    <p class="mb-0 text-white" style="opacity: 0.8; font-size: 0.9rem;">
                        <i class="fas fa-circle me-2"></i>Online
                    </p>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-lg-3 col-md-6 col-sm-6">
            <div class="card stats-card-modern h-100 border-0 shadow-sm hover-lift stats-card-maroon">
                <div class="card-body text-white position-relative overflow-hidden p-4">
                    <div class="d-flex align-items-center justify-content-between mb-3">
                        <div class="flex-grow-1">
                            <h5 class="mb-2 fw-semibold" style="font-size: 0.95rem; opacity: 0.9;">Inactive</h5>
                            <h2 class="mb-0 fw-bold text-white" id="statInactiveUsers" style="font-size: 2.5rem; line-height: 1.2;">-</h2>
                        </div>
                        <div class="stats-icon" style="font-size: 2.5rem; opacity: 0.2;">
                            <i class="fas fa-pause-circle"></i>
                        </div>
                    </div>
                    <p class="mb-0 text-white" style="opacity: 0.8; font-size: 0.9rem;">
                        <i class="fas fa-pause-circle me-2"></i>Inactive
                    </p>
                </div>
            </div>
        </div>
    </div>

    <!-- Shared Filters Component -->
    <?= view('partials/filters/shared_filters') ?>

    <!-- Users Table -->
    <div class="card shadow-sm">
        <div class="card-header">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">
                <div>
                    <h5 class="mb-0">Subscribers List</h5>
                    <small class="text-muted" id="tableInfo">Loading subscribers...</small>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <label class="mb-0">Per Page:</label>
                    <select class="form-select form-select-sm" style="min-width: 80px; width: auto;" id="perPageSelect">
                        <option value="10">10</option>
                        <option value="25" selected>25</option>
                        <option value="50">50</option>
                        <option value="100">100</option>
                    </select>
                    <button class="btn btn-success btn-sm" id="exportUsersBtn">
                        <i class="fas fa-file-excel me-2"></i>Export Subscribers to CSV
                    </button>
                </div>
            </div>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover" id="usersTable">
                    <thead class="table-light">
                        <tr>
                            <th class="sortable" data-column="user_id">ID <i class="fas fa-sort text-muted ms-1"></i></th>
                            <th class="sortable" data-column="name">Name <i class="fas fa-sort text-muted ms-1"></i></th>
                            <th class="sortable" data-column="email">Email <i class="fas fa-sort text-muted ms-1"></i></th>
                            <th>User Type</th>
                            <th class="sortable" data-column="hour_balance">Hour Balance <i class="fas fa-sort text-muted ms-1"></i></th>
                            <th class="sortable" data-column="status">Status <i class="fas fa-sort text-muted ms-1"></i></th>
                            <th class="sortable" data-column="online">Online <i class="fas fa-sort text-muted ms-1"></i></th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody id="userTableBody">
                        <tr>
                            <td colspan="8" class="text-center py-5">
                                <div class="spinner-border text-primary" role="status">
                                    <span class="visually-hidden">Loading...</span>
                                </div>
                                <p class="mt-2 text-muted">Loading subscribers...</p>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <div class="d-flex justify-content-between align-items-center mt-3">
                <div id="paginationInfo"></div>
                <nav>
                    <ul class="pagination mb-0" id="paginationControls"></ul>
                </nav>
            </div>
        </div>
    </div>
</div>

<!-- Load external CSS -->
<link rel="stylesheet" href="<?= base_url('assets/css/users.css') ?>">

<!-- Set base URL for JavaScript -->
<script>
window.APP_BASE_URL = '<?= base_url() ?>';
</script>

<!-- Load external JavaScript -->
<script src="<?= base_url('assets/js/users.js') ?>"></script>
