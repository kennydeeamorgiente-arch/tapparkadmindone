<?php
/**
 * Reusable Date Filter Component
 * 
 * Usage:
 * <?= view('partials/components/date_filter', [
 *     'filter' => $filter ?? 'today',
 *     'customStart' => $customStart ?? null,
 *     'customEnd' => $customEnd ?? null,
 *     'filterCallback' => 'loadDashboardWithFilter' // JavaScript function name to call
 * ]) ?>
 * 
 * @var string $filter Current filter value (today, weekly, monthly, custom)
 * @var string|null $customStart Custom start date (Y-m-d format)
 * @var string|null $customEnd Custom end date (Y-m-d format)
 * @var string $filterCallback JavaScript function name to call when filter changes (default: 'loadDashboardWithFilter')
 * @var string $componentId Unique ID for this filter instance (default: 'dateFilter')
 */

// Default values
$filter = $filter ?? 'today';
$customStart = $customStart ?? null;
$customEnd = $customEnd ?? null;
$filterCallback = $filterCallback ?? 'loadDashboardWithFilter';
$componentId = $componentId ?? 'dateFilter';

// Filter options: can be 'dashboard' (today/weekly/monthly) or 'reports' (30days/90days) or custom array
$filterType = $filterType ?? 'dashboard';
if ($filterType === 'reports') {
    $filterButtons = [
        ['value' => '30days', 'label' => '30 Days', 'icon' => 'fa-calendar-alt'],
        ['value' => '90days', 'label' => '90 Days', 'icon' => 'fa-calendar-week']
    ];
} else {
    // Dashboard default
    $filterButtons = [
        ['value' => 'today', 'label' => 'Today', 'icon' => 'fa-calendar-day'],
        ['value' => 'weekly', 'label' => 'Weekly', 'icon' => 'fa-calendar-week'],
        ['value' => 'monthly', 'label' => 'Monthly', 'icon' => 'fa-calendar-alt']
    ];
}
?>

<!-- Date Filter Component -->
<div class="row mb-4">
    <div class="col-12">
        <div class="card shadow-sm">
            <div class="card-body">
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
                    <h5 class="mb-0"><i class="fas fa-filter me-2"></i>Date Range</h5>
                    
                    <div class="d-flex align-items-center gap-3 flex-wrap">
                        <!-- Show custom date range when selected -->
                        <div class="date-range-info" id="<?= $componentId ?>Info" style="display: <?= ($filter === 'custom' && $customStart && $customEnd) ? 'block' : 'none' ?>;">
                            <small class="text-muted">
                                <i class="fas fa-info-circle me-1"></i>
                                Showing data from 
                                <strong id="<?= $componentId ?>StartDateDisplay"><?= ($filter === 'custom' && $customStart) ? date('M d, Y', strtotime($customStart)) : '' ?></strong> 
                                to <strong id="<?= $componentId ?>EndDateDisplay"><?= ($filter === 'custom' && $customEnd) ? date('M d, Y', strtotime($customEnd)) : '' ?></strong>
                            </small>
                        </div>
                        
                        <div class="btn-group" role="group">
                            <?php foreach ($filterButtons as $btn): ?>
                            <button type="button" 
                                    class="btn btn-outline-primary filter-btn <?= $filter === $btn['value'] ? 'active' : '' ?>" 
                                    data-filter="<?= $btn['value'] ?>"
                                    data-component-id="<?= $componentId ?>">
                                <i class="fas <?= $btn['icon'] ?> me-1"></i> <?= $btn['label'] ?>
                            </button>
                            <?php endforeach; ?>
                            <button type="button" 
                                    class="btn btn-outline-primary <?= $filter === 'custom' ? 'active' : '' ?>" 
                                    id="<?= $componentId ?>CustomBtn"
                                    data-component-id="<?= $componentId ?>">
                                <i class="fas fa-calendar me-1"></i> Custom
                            </button>
                        </div>
                    </div>
                </div>
                
                <!-- Custom Date Range (Hidden by default) -->
                <div id="<?= $componentId ?>CustomRange" class="mt-3" style="display: <?= $filter === 'custom' ? 'block' : 'none' ?>;">
                    <div class="row">
                        <div class="col-md-4">
                            <label class="form-label">Start Date</label>
                            <input type="date" 
                                   class="form-control" 
                                   id="<?= $componentId ?>StartDate" 
                                   value="<?= $customStart ?? '' ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">End Date</label>
                            <input type="date" 
                                   class="form-control" 
                                   id="<?= $componentId ?>EndDate" 
                                   value="<?= $customEnd ?? '' ?>">
                        </div>
                        <div class="col-md-4 d-flex align-items-end gap-2">
                            <button type="button" 
                                    class="btn btn-primary" 
                                    id="<?= $componentId ?>ApplyBtn">
                                <i class="fas fa-check me-1"></i> Apply
                            </button>
                            <button type="button" 
                                    class="btn btn-outline-secondary" 
                                    id="<?= $componentId ?>CancelBtn">
                                Cancel
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Initialize filter component JavaScript -->
<script>
(function() {
    'use strict';
    
    const componentId = '<?= $componentId ?>';
    const filterCallback = '<?= $filterCallback ?>';
    
    // Unbind old handlers first to prevent duplicates
    $(`.filter-btn[data-component-id="${componentId}"]`).off('click');
    $(`#${componentId}CustomBtn`).off('click');
    $(`#${componentId}ApplyBtn`).off('click');
    $(`#${componentId}CancelBtn`).off('click');
    
    // Filter button clicks (exclude custom button which has its own handler)
    $(`.filter-btn[data-component-id="${componentId}"]`).on('click', function() {
        const filter = $(this).data('filter');
        
        // Make sure filter is defined
        if (!filter) {
            console.error('Filter value is undefined for button:', this);
            return;
        }
        
        // Remove active from all buttons in this component
        $(`.filter-btn[data-component-id="${componentId}"]`).removeClass('active');
        $(`#${componentId}CustomBtn`).removeClass('active');
        
        // Add active to clicked button
        $(this).addClass('active');
        
        // Hide custom date range if open
        $(`#${componentId}CustomRange`).slideUp(300);
        
        // Hide the date range info when switching to non-custom filters
        $(`#${componentId}Info`).slideUp(200);
        
        // Call the filter callback function
        // Wait a moment to ensure the function is loaded (in case script loads after component)
        const tryCallFilter = function(attempts = 0) {
            if (typeof window[filterCallback] === 'function') {
                // For preset filters, only pass the filter parameter (no dates needed)
                window[filterCallback](filter);
            } else if (attempts < 10) {
                // Retry up to 10 times (1 second total)
                setTimeout(function() {
                    tryCallFilter(attempts + 1);
                }, 100);
            } else {
                console.error(`Filter callback function "${filterCallback}" not found after ${attempts} attempts!`);
                console.error('Available functions:', Object.keys(window).filter(k => typeof window[k] === 'function' && (k.includes('Filter') || k.includes('Reports') || k.includes('Dashboard'))));
                alert('Filter function not available. Please refresh the page.');
            }
        };
        tryCallFilter();
    });
    
    // Custom range button (separate handler - not a filter-btn)
    $(`#${componentId}CustomBtn`).on('click', function(e) {
        e.preventDefault();
        e.stopPropagation();
        
        // Remove active from filter buttons
        $(`.filter-btn[data-component-id="${componentId}"]`).removeClass('active');
        
        // Toggle custom date range (don't call callback yet - wait for Apply button)
        $(`#${componentId}CustomRange`).slideToggle(300);
    });
    
    // Apply custom range
    $(`#${componentId}ApplyBtn`).on('click', function() {
        const startDate = $(`#${componentId}StartDate`).val();
        const endDate = $(`#${componentId}EndDate`).val();
        
        if (!startDate || !endDate) {
            alert('Please select both start and end dates');
            return;
        }
        
        // Remove active from filter buttons
        $(`.filter-btn[data-component-id="${componentId}"]`).removeClass('active');
        
        // Add active to custom button
        $(`#${componentId}CustomBtn`).addClass('active');
        
        // Hide the custom date range panel
        $(`#${componentId}CustomRange`).slideUp(300);
        
        // Format dates for display (e.g., "2024-11-28" -> "Nov 28, 2024")
        const formatDateForDisplay = function(dateString) {
            // Handle date string format (YYYY-MM-DD)
            const date = new Date(dateString + 'T00:00:00'); // Add time to avoid timezone issues
            const months = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
            return months[date.getMonth()] + ' ' + date.getDate() + ', ' + date.getFullYear();
        };
        
        // Update the date range info display
        const $infoDiv = $(`#${componentId}Info`);
        const $startDisplay = $(`#${componentId}StartDateDisplay`);
        const $endDisplay = $(`#${componentId}EndDateDisplay`);
        
        console.log('Updating filter display:', startDate, endDate);
        console.log('Info div found:', $infoDiv.length);
        console.log('Start display found:', $startDisplay.length);
        console.log('End display found:', $endDisplay.length);
        
        if ($startDisplay.length && $endDisplay.length) {
            $startDisplay.text(formatDateForDisplay(startDate));
            $endDisplay.text(formatDateForDisplay(endDate));
            $infoDiv.show().css('display', 'block'); // Force show
            console.log('✅ Date range display updated');
        } else {
            console.error('❌ Date display elements not found!');
        }
        
        // Call the filter callback function with custom dates
        // Wait a moment to ensure the function is loaded
        const tryCallCustomFilter = function(attempts = 0) {
            console.log(`Attempt ${attempts}: Checking for ${filterCallback}...`, typeof window[filterCallback]);
            
            if (typeof window[filterCallback] === 'function') {
                console.log(`✅ Found ${filterCallback}! Calling with custom filter:`, startDate, endDate);
                window[filterCallback]('custom', startDate, endDate);
            } else if (attempts < 20) {
                // Retry up to 20 times (2 seconds total)
                setTimeout(function() {
                    tryCallCustomFilter(attempts + 1);
                }, 100);
            } else {
                console.error(`❌ Filter callback function "${filterCallback}" not found after ${attempts} attempts!`);
                console.error('All window functions with "Filter", "Reports", or "Dashboard":', 
                    Object.keys(window).filter(k => typeof window[k] === 'function' && 
                        (k.toLowerCase().includes('filter') || 
                         k.toLowerCase().includes('reports') || 
                         k.toLowerCase().includes('dashboard'))));
                console.error('Full window.loadReportsWithFilter:', window.loadReportsWithFilter);
                alert('Filter function not available. Please refresh the page.');
            }
        };
        tryCallCustomFilter();
    });
    
    // Cancel custom range
    $(`#${componentId}CancelBtn`).on('click', function() {
        $(`#${componentId}CustomRange`).slideUp(300);
        $(`#${componentId}CustomBtn`).removeClass('active');
    });
})();
</script>

