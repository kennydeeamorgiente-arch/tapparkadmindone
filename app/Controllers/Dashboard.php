<?php

namespace App\Controllers;

use App\Models\DashboardModel;

class Dashboard extends BaseController
{
    protected $dashboardModel;
    
    public function __construct()
    {
        $this->dashboardModel = new DashboardModel();
    }
    
    public function index()
    {
        // Get filter from request (default: today)
        $filter = $this->request->getGet('filter') ?? 'today';
        $customStart = $this->request->getGet('start_date');
        $customEnd = $this->request->getGet('end_date');
        
        // Get dashboard data from model
        $data = [
            'filter' => $filter,
            'customStart' => $customStart,
            'customEnd' => $customEnd,
            
            // Stats cards
            'totalUsers' => $this->dashboardModel->getTotalUsers(),
            'activeBookings' => $this->dashboardModel->getActiveBookings(),
            'totalSpots' => $this->dashboardModel->getTotalParkingSpots(),
            'revenue' => $this->dashboardModel->getRevenue($filter, $customStart, $customEnd),
            'occupancyRate' => $this->dashboardModel->getOccupancyRate(),
            'onlineAttendants' => $this->dashboardModel->getOnlineAttendants(),
            
            // Chart data (these will be passed to JavaScript)
            'revenueChart' => $this->dashboardModel->getRevenueChartData($filter, $customStart, $customEnd),
            'occupancyChart' => $this->dashboardModel->getOccupancyChartData(),
            'bookingsChart' => $this->dashboardModel->getBookingsChartData($filter, $customStart, $customEnd),
            'userGrowthChart' => $this->dashboardModel->getUserGrowthChartData($filter, $customStart, $customEnd),
            
            // Optional enhanced charts
            'revenueVsBookings' => $this->dashboardModel->getRevenueVsBookingsData($filter, $customStart, $customEnd),
            'hourBalanceTrends' => $this->dashboardModel->getHourBalanceTrends(),
            'avgRatingTrend' => $this->dashboardModel->getAverageRatingOverTime($filter, $customStart, $customEnd),
            
            // Additional data (if needed)
            'recentActivity' => $this->dashboardModel->getRecentActivity(5),
            'activeVehicles' => $this->dashboardModel->getActiveVehiclesBreakdown(),
            'topFeedbacks' => $this->dashboardModel->getTopFeedbacks(10),
            'averageRating' => $this->dashboardModel->getAverageRating()
        ];
        
        // Check if this is an AJAX request
        if ($this->request->isAJAX()) {
            // Check if this is the first load (contentArea has loading spinner or is empty)
            // vs a filter change (dashboardContent already exists)
            // We'll use a query parameter to determine this
            $isFilterChange = $this->request->getGet('filter_change') === '1';
            
            if ($isFilterChange) {
                // Return only the dashboard content (stats + charts, without filter)
                // This allows the filter component to stay in place
                return view('pages/dashboard/content', $data);
            } else {
                // First AJAX load - return full dashboard page with filter
                return view('pages/dashboard/index', $data);
            }
        }
        
        // Return full dashboard page (direct URL access, non-AJAX)
        // This includes the filter component and initializes everything
        return view('pages/dashboard/index', $data);
    }
}

