<!-- ============================================
   SHARED FILTER COMPONENT
   One filter card for all entity types
   Uses data-entity to show/hide relevant filters
   ============================================ -->
<div class="card shadow-sm mb-4" id="sharedFiltersCard">
    <div class="card-body" style="padding: 1.5rem;">
        <!-- Hidden field to store current entity type -->
        <input type="hidden" id="filterEntityType" value="">
        
        <div class="row g-3">
            <!-- ============================
                 SEARCH (All entities)
                 ============================ -->
            <div class="col-md-3 filter-field filter-search">
                <label class="form-label">
                    <i class="fas fa-search me-2"></i>Search
                </label>
                <input type="text" class="form-control" id="sharedSearchInput" placeholder="Search...">
            </div>
            
            <!-- ============================
                 USER TYPE (Users & Attendants)
                 ============================ -->
            <div class="col-md-3 filter-field filter-user-type" style="display: none;">
                <label class="form-label">
                    <i class="fas fa-user-tag me-2"></i>User Type
                </label>
                <select class="form-select" id="sharedFilterUserType">
                    <option value="">All Types</option>
                    <!-- Will be populated dynamically -->
                </select>
            </div>
            
            <!-- ============================
                 STATUS (Users & Attendants)
                 ============================ -->
            <div class="col-md-3 filter-field filter-status" style="display: none;">
                <label class="form-label">
                    <i class="fas fa-toggle-on me-2"></i>Status
                </label>
                <select class="form-select" id="sharedFilterStatus">
                    <option value="">All Status</option>
                    <option value="active">Active</option>
                    <option value="inactive">Inactive</option>
                    <option value="suspended">Suspended</option>
                </select>
            </div>
            
            <!-- ============================
                 ONLINE STATUS (Users & Attendants)
                 ============================ -->
            <div class="col-md-3 filter-field filter-online-status" style="display: none;">
                <label class="form-label">
                    <i class="fas fa-circle me-2"></i>Online Status
                </label>
                <select class="form-select" id="sharedFilterOnline">
                    <option value="">All</option>
                    <option value="1">Online</option>
                    <option value="0">Offline</option>
                </select>
            </div>
            
            <!-- ============================
                 PRICE RANGE (Subscriptions)
                 ============================ -->
            <div class="col-md-3 filter-field filter-price-range" style="display: none;">
                <label class="form-label">
                    <i class="fas fa-dollar-sign me-2"></i>Price Range
                </label>
                <select class="form-select" id="sharedFilterPriceRange">
                    <option value="">All Prices</option>
                    <option value="0-100">₱0 - ₱100</option>
                    <option value="100-500">₱100 - ₱500</option>
                    <option value="500-1000">₱500 - ₱1,000</option>
                    <option value="1000-5000">₱1,000 - ₱5,000</option>
                    <option value="5000+">₱5,000+</option>
                </select>
            </div>
            
            <!-- ============================
                 HOURS RANGE (Subscriptions)
                 ============================ -->
            <div class="col-md-3 filter-field filter-hours-range" style="display: none;">
                <label class="form-label">
                    <i class="fas fa-clock me-2"></i>Hours Range
                </label>
                <select class="form-select" id="sharedFilterHoursRange">
                    <option value="">All Hours</option>
                    <option value="1-10">1 - 10 hours</option>
                    <option value="10-50">10 - 50 hours</option>
                    <option value="50-100">50 - 100 hours</option>
                    <option value="100-500">100 - 500 hours</option>
                    <option value="500+">500+ hours</option>
                </select>
            </div>
            
            <!-- ============================
                 PLAN STATUS (Subscriptions)
                 ============================ -->
            <div class="col-md-3 filter-field filter-plan-status" style="display: none;">
                <label class="form-label">
                    <i class="fas fa-toggle-on me-2"></i>Plan Status
                </label>
                <select class="form-select" id="sharedFilterPlanStatus">
                    <option value="">All Status</option>
                    <option value="active">Active</option>
                    <option value="inactive">Inactive</option>
                </select>
            </div>
        </div>
        
        <!-- Action Buttons - Hidden by default, shown only when filters are active -->
        <div class="mt-4 d-flex flex-wrap align-items-center gap-3 filter-actions-hidden" id="filterActionsContainer">
            <button class="btn btn-secondary btn-sm px-4 py-2" id="sharedClearFiltersBtn">
                <i class="fas fa-times me-2"></i>Clear Filters
            </button>
            <button class="btn btn-info btn-sm px-4 py-2" id="sharedRefreshBtn">
                <i class="fas fa-sync-alt me-2"></i><span id="sharedRefreshBtnText">Refresh</span>
            </button>
        </div>
    </div>
</div>

<style>
/* Filter field spacing */
#sharedFiltersCard .filter-field {
    transition: all 0.3s ease;
}

/* Filter Actions Visibility */
.filter-actions-hidden {
    display: none !important;
}

.filter-actions-visible {
    display: flex !important;
}

/* Smooth show/hide animation */
#sharedFiltersCard .filter-field[style*="display: none"] {
    opacity: 0;
    height: 0;
    overflow: hidden;
    margin: 0;
    padding: 0;
}

#sharedFiltersCard .filter-field:not([style*="display: none"]) {
    opacity: 1;
    height: auto;
}

/* Action Buttons - Better spacing */
#sharedFiltersCard .mt-4 {
    margin-top: 1.5rem !important;
}

#sharedFiltersCard .gap-3 {
    gap: 1rem !important;
}

/* Override page-specific .btn-sm styles for shared filter buttons */
#sharedFiltersCard .btn-sm,
#sharedFiltersCard button.btn-sm {
    padding: 0.5rem 1rem !important;
    min-width: 120px !important;
    font-weight: 500 !important;
    border-radius: 8px !important;
    transition: all 0.2s ease !important;
}

#sharedFiltersCard .btn-sm:hover {
    transform: translateY(-1px) !important;
    box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1) !important;
}

/* Responsive button spacing */
@media (max-width: 576px) {
    #sharedFiltersCard .d-flex {
        flex-direction: column;
    }
    
    #sharedFiltersCard .btn-sm {
        width: 100%;
        min-width: auto;
    }
}
</style>

