<!-- Dashboard Content Only (Used for AJAX updates - excludes filter) -->
<!-- Stats Cards Row -->
<div class="row mb-4 g-3">
    <!-- Total Users -->
    <div class="col-xl-2 col-lg-3 col-md-4 col-sm-6">
        <div class="card stats-card-modern h-100 border-0 shadow-sm stats-card-maroon">
            <div class="card-body text-white position-relative overflow-hidden p-4">
                <div class="d-flex align-items-center justify-content-between">
                    <div class="flex-grow-1">
                        <h6 class="mb-1 opacity-75 fw-semibold small">Total Users</h6>
                        <h4 class="mb-0 fw-bold text-white"><?= number_format($totalUsers ?? 0) ?></h4>
                        <small class="opacity-75 d-block">
                            <i class="fas fa-users me-1"></i>
                            Registered
                        </small>
                    </div>
                    <div class="stats-icon">
                        <i class="fas fa-users fa-2x opacity-75"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Active Bookings -->
    <div class="col-xl-2 col-lg-3 col-md-4 col-sm-6">
        <div class="card stats-card-modern h-100 border-0 shadow-sm stats-card-maroon">
            <div class="card-body text-white position-relative overflow-hidden p-4">
                <div class="d-flex align-items-center justify-content-between">
                    <div class="flex-grow-1">
                        <h6 class="mb-1 opacity-75 fw-semibold small">Active Bookings</h6>
                        <h4 class="mb-0 fw-bold text-white"><?= number_format($activeBookings ?? 0) ?></h4>
                        <small class="opacity-75 d-block">
                            <i class="fas fa-calendar-check me-1"></i>
                            Active
                        </small>
                    </div>
                    <div class="stats-icon">
                        <i class="fas fa-calendar-check fa-2x opacity-75"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Total Spots -->
    <div class="col-xl-2 col-lg-3 col-md-4 col-sm-6">
        <div class="card stats-card-modern h-100 border-0 shadow-sm stats-card-maroon">
            <div class="card-body text-white position-relative overflow-hidden p-4">
                <div class="d-flex align-items-center justify-content-between">
                    <div class="flex-grow-1">
                        <h6 class="mb-1 opacity-75 fw-semibold small">Total Spots</h6>
                        <h4 class="mb-0 fw-bold text-white"><?= number_format($totalSpots ?? 0) ?></h4>
                        <small class="opacity-75 d-block">
                            <i class="fas fa-parking me-1"></i>
                            Available
                        </small>
                    </div>
                    <div class="stats-icon">
                        <i class="fas fa-parking fa-2x opacity-75"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Revenue -->
    <div class="col-xl-2 col-lg-3 col-md-4 col-sm-6">
        <div class="card stats-card-modern h-100 border-0 shadow-sm stats-card-maroon">
            <div class="card-body text-white position-relative overflow-hidden p-4">
                <div class="d-flex align-items-center justify-content-between">
                    <div class="flex-grow-1">
                        <h6 class="mb-1 opacity-75 fw-semibold small">Revenue</h6>
                        <h4 class="mb-0 fw-bold text-white">₱<?= number_format($revenue ?? 0, 2) ?></h4>
                        <small class="opacity-75 d-block">
                            <i class="fas fa-coins me-1"></i>
                            Earnings
                        </small>
                    </div>
                    <div class="stats-icon">
                        <i class="fas fa-money-bill-wave fa-2x opacity-75"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Occupancy Rate -->
    <div class="col-xl-2 col-lg-3 col-md-4 col-sm-6">
        <div class="card stats-card-modern h-100 border-0 shadow-sm stats-card-maroon">
            <div class="card-body text-white position-relative overflow-hidden p-4">
                <div class="d-flex align-items-center justify-content-between">
                    <div class="flex-grow-1">
                        <h6 class="mb-1 opacity-75 fw-semibold small">Occupancy</h6>
                        <h4 class="mb-0 fw-bold text-white"><?= number_format($occupancyRate ?? 0, 1) ?>%</h4>
                        <small class="opacity-75 d-block">
                            <i class="fas fa-chart-pie me-1"></i>
                            Rate
                        </small>
                    </div>
                    <div class="stats-icon">
                        <i class="fas fa-chart-pie fa-2x opacity-75"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Online Staff -->
    <div class="col-xl-2 col-lg-3 col-md-4 col-sm-6">
        <div class="card stats-card-modern h-100 border-0 shadow-sm stats-card-maroon">
            <div class="card-body text-white position-relative overflow-hidden p-4">
                <div class="d-flex align-items-center justify-content-between">
                    <div class="flex-grow-1">
                        <h6 class="mb-1 opacity-75 fw-semibold small">Online Staff</h6>
                        <h4 class="mb-0 fw-bold text-white"><?= number_format($onlineAttendants ?? 0) ?></h4>
                        <small class="opacity-75 d-block">
                            <i class="fas fa-user-tie me-1"></i>
                            Online
                        </small>
                    </div>
                    <div class="stats-icon">
                        <i class="fas fa-user-tie fa-2x opacity-75"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Charts Row 1 -->
<div class="row mb-4">
    <!-- Revenue Chart -->
    <div class="col-lg-8 mb-3">
        <div class="card h-100 shadow-sm">
            <div class="card-header bg-transparent border-0 pb-0">
                <h5 class="mb-1 fw-bold">
                    <i class="fas fa-chart-line text-primary me-2"></i>Revenue Trend
                </h5>
                <small class="text-muted">Revenue trends over the selected time period</small>
            </div>
            <div class="card-body">
                <div style="height: 350px; position: relative;">
                    <canvas id="revenueChart"></canvas>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Occupancy Chart -->
    <div class="col-lg-4 mb-3">
        <div class="card h-100 shadow-sm">
            <div class="card-header bg-transparent border-0 pb-0">
                <h6 class="mb-1 fw-bold">
                    <i class="fas fa-chart-pie text-primary me-2"></i>Parking Occupancy
                </h6>
            </div>
            <div class="card-body d-flex align-items-center justify-content-center">
                <div style="max-width: 250px; max-height: 250px;">
                    <canvas id="occupancyChart"></canvas>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Charts Row 2 -->
<div class="row mb-4">
    <!-- Bookings Chart -->
    <div class="col-lg-6 mb-3">
        <div class="card h-100 shadow-sm">
            <div class="card-header bg-transparent border-0 pb-0">
                <h5 class="mb-1 fw-bold">
                    <i class="fas fa-calendar-check text-primary me-2"></i>Bookings Overview
                </h5>
                <small class="text-muted">Booking trends over the selected time period</small>
            </div>
            <div class="card-body">
                <div style="height: 300px; position: relative;">
                    <canvas id="bookingsChart"></canvas>
                </div>
            </div>
        </div>
    </div>
    
    <!-- User Growth Chart -->
    <div class="col-lg-6 mb-3">
        <div class="card h-100 shadow-sm">
            <div class="card-header bg-transparent border-0 pb-0">
                <h5 class="mb-1 fw-bold">
                    <i class="fas fa-users text-primary me-2"></i>User Growth
                </h5>
                <small class="text-muted">Cumulative user growth over time</small>
            </div>
            <div class="card-body">
                <div style="height: 300px; position: relative;">
                    <canvas id="userGrowthChart"></canvas>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Charts Row 3 (Optional Enhanced Charts) -->
<div class="row mb-4">
    <!-- Revenue vs Bookings Chart -->
    <div class="col-lg-8 mb-3">
        <div class="card h-100 shadow-sm">
            <div class="card-header bg-transparent border-0 pb-0">
                <h5 class="mb-1 fw-bold">
                    <i class="fas fa-chart-line text-primary me-2"></i>Revenue vs Bookings Comparison
                </h5>
                <small class="text-muted">Dual-axis chart showing revenue and booking trends</small>
            </div>
            <div class="card-body">
                <div style="height: 350px; position: relative;">
                    <canvas id="revenueVsBookingsChart"></canvas>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Hour Balance Chart -->
    <div class="col-lg-4 mb-3">
        <div class="card h-100 shadow-sm">
            <div class="card-header bg-transparent border-0 pb-0">
                <h5 class="mb-1 fw-bold">
                    <i class="fas fa-clock text-primary me-2"></i>Hour Balance Trends
                </h5>
                <small class="text-muted">Purchased, used, and remaining hours</small>
            </div>
            <div class="card-body">
                <div style="height: 300px; position: relative;">
                    <canvas id="hourBalanceChart"></canvas>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row mb-4">
    <div class="col-lg-6 mb-3">
        <div class="card h-100 shadow-sm">
            <div class="card-header bg-transparent border-0 pb-0">
                <h5 class="mb-1 fw-bold">
                    <i class="fas fa-star text-primary me-2"></i>Average Rating Over Time
                </h5>
                <small class="text-muted">Average feedback rating trend for the selected time period</small>
            </div>
            <div class="card-body">
                <div style="height: 300px; position: relative;">
                    <canvas id="avgRatingChart"></canvas>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Pass PHP data to JavaScript via global variable -->
<script>
    // Make dashboard data available to dashboard.js
    window.dashboardData = {
        revenueChart: <?= json_encode($revenueChart ?? ['labels' => [], 'data' => []]) ?>,
        occupancyChart: <?= json_encode($occupancyChart ?? ['labels' => ['Occupied', 'Available'], 'data' => [0, 0]]) ?>,
        bookingsChart: <?= json_encode($bookingsChart ?? ['labels' => [], 'data' => []]) ?>,
        userGrowthChart: <?= json_encode($userGrowthChart ?? ['labels' => [], 'data' => []]) ?>,
        revenueVsBookings: <?= json_encode($revenueVsBookings ?? ['labels' => [], 'revenue' => [], 'bookings' => []]) ?>,
        hourBalanceTrends: <?= json_encode($hourBalanceTrends ?? ['labels' => ['Purchased', 'Used', 'Remaining'], 'data' => [0, 0, 0]]) ?>,
        avgRatingTrend: <?= json_encode($avgRatingTrend ?? ['labels' => [], 'data' => []]) ?>
    };
    
    // Initialize dashboard charts after data is set
    // Use setTimeout to ensure DOM is ready and Chart.js is loaded
    // Note: When loaded via AJAX, loadPage() will also call initPageScripts()
    // This ensures charts initialize even if called directly
    setTimeout(function() {
        if (typeof window.initPageScripts === 'function') {
            window.initPageScripts();
        } else {
            console.warn('⚠️ initPageScripts not found. Make sure dashboard.js is loaded.');
        }
    }, 150);
</script>

