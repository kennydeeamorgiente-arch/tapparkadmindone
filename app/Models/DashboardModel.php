<?php

namespace App\Models;

use CodeIgniter\Model;

class DashboardModel extends Model
{
    protected $db;
    
    public function __construct()
    {
        $this->db = \Config\Database::connect();
    }
    
    /**
     * Get date range based on filter type
     */
    private function getDateRange($filter = 'today', $customStart = null, $customEnd = null)
    {
        $baseDate = date('Y-m-d');
        $end = $baseDate . ' 23:59:59';
        
        switch ($filter) {
            case 'today':
                $start = $baseDate . ' 00:00:00';
                break;
            case 'weekly':
                $start = date('Y-m-d 00:00:00', strtotime($baseDate . ' -6 days'));
                break;
            case 'monthly':
                $start = date('Y-m-d 00:00:00', strtotime($baseDate . ' -29 days'));
                break;
            case 'custom':
                $customStartDate = $customStart ? date('Y-m-d', strtotime($customStart)) : date('Y-m-d', strtotime($baseDate . ' -29 days'));
                $customEndDate = $customEnd ? date('Y-m-d', strtotime($customEnd)) : $baseDate;
                
                if (strtotime($customStartDate) > strtotime($customEndDate)) {
                    [$customStartDate, $customEndDate] = [$customEndDate, $customStartDate];
                }
                
                $start = $customStartDate . ' 00:00:00';
                $end = $customEndDate . ' 23:59:59';
                break;
            default:
                $start = $baseDate . ' 00:00:00';
        }
        
        return ['start' => $start, 'end' => $end];
    }
    
    /**
     * Get total users count (regular users/subscribers only, excludes attendants and admins)
     */
    public function getTotalUsers()
    {
        return $this->db->table('users')
            ->where('status', 'active')
            ->whereNotIn('user_type_id', [2, 3]) // Exclude attendants (2) and admins (3), include users (1)
            ->countAllResults();
    }
    
    /**
     * Get active bookings count
     */
    public function getActiveBookings()
    {
        // Placeholder - adjust table/column names to match your database
        return $this->db->table('reservations')
            ->where('start_time IS NOT NULL')
            ->where('end_time IS NULL')
            ->countAllResults();
    }
    
    /**
     * Get total parking spots
     */
    public function getTotalParkingSpots()
    {
        // Placeholder - adjust table/column names to match your database
        $result = $this->db->table('parking_section')
            ->select('SUM(`rows` * `columns`) as total_spots', false)
            ->where('status', 'active')
            ->get()
            ->getRow();
        
        return $result->total_spots ?? 100; // Default to 100 if table doesn't exist
    }
    
    /**
     * Get revenue based on filter
     */
    public function getRevenue($filter = 'today', $customStart = null, $customEnd = null)
    {
        $dateRange = $this->getDateRange($filter, $customStart, $customEnd);
        
        // Placeholder - adjust table/column names to match your database
        $result = $this->db->table('payments')
            ->selectSum('amount')
            ->where('status', 'paid')
            ->where('payment_date >=', $dateRange['start'])
            ->where('payment_date <=', $dateRange['end'])
            ->get()
            ->getRow();
        
        return $result->amount ?? 0;
    }
    
    /**
     * Get occupancy rate
     */
    public function getOccupancyRate()
    {
        $totalSpots = $this->getTotalParkingSpots();
        
        if ($totalSpots == 0) {
            return 0;
        }
        
        $occupiedSpots = $this->getActiveBookings();
        $occupancyRate = ($occupiedSpots / $totalSpots) * 100;
        
        return round($occupancyRate, 1);
    }
    
    /**
     * Get online attendants count (includes attendants (2) and admins (3))
     */
    public function getOnlineAttendants()
    {
        return $this->db->table('users')
            ->where('is_online', 1)
            ->whereIn('user_type_id', [2, 3]) // Only count attendants (2) and admins (3)
            ->countAllResults();
    }
    
    /**
     * Get revenue chart data
     * Returns array with 'labels' and 'data' keys for Chart.js
     */
    public function getRevenueChartData($filter = 'today', $customStart = null, $customEnd = null)
    {
        $dateRange = $this->getDateRange($filter, $customStart, $customEnd);
        
        $labels = [];
        $data = [];
        
        if ($filter === 'today') {
            // Hourly revenue for today
            $todayDate = date('Y-m-d', strtotime($dateRange['start']));
            
            try {
                $results = $this->db->table('payments')
                    ->select('HOUR(payment_date) as hour,
                             COALESCE(SUM(amount), 0) as revenue')
                    ->where('status', 'paid')
                    ->where('DATE(payment_date)', $todayDate)
                    ->groupby('HOUR(payment_date)')
                    ->orderby('hour')
                    ->get()
                    ->getResultArray();
                
                // Fill in all 24 hours (even if no data)
                $hourlyData = array_fill(0, 24, 0);
                foreach ($results as $row) {
                    $hourlyData[$row['hour']] = (float)$row['revenue'];
                }
                
                for ($i = 0; $i < 24; $i++) {
                    $labels[] = sprintf('%02d:00', $i);
                    $data[] = $hourlyData[$i];
                }
            } catch (\Exception $e) {
                // If table doesn't exist, return sample data
                for ($i = 0; $i < 24; $i++) {
                    $labels[] = sprintf('%02d:00', $i);
                    $data[] = 0;
                }
            }
            
        } else {
            // Daily revenue for weekly/monthly
            $startDate = new \DateTime($dateRange['start']);
            $endDate = new \DateTime($dateRange['end']);
            $period = new \DatePeriod($startDate, new \DateInterval('P1D'), (clone $endDate)->modify('+1 day'));
            $labelFormat = $filter === 'weekly' ? 'D, M d' : 'M d';

            foreach ($period as $currentDate) {
                $labels[] = $currentDate->format($labelFormat);
                
                try {
                    $result = $this->db->table('payments')
                        ->selectSum('amount')
                        ->where('status', 'paid')
                        ->where('DATE(payment_date)', $currentDate->format('Y-m-d'))
                        ->get()
                        ->getRow();
                    
                    $data[] = (float)($result->amount ?? 0);
                } catch (\Exception $e) {
                    $data[] = 0;
                }
            }
        }
        
        return [
            'labels' => $labels,
            'data' => $data
        ];
    }
    
    /**
     * Get occupancy chart data (for donut chart)
     */
    public function getOccupancyChartData()
    {
        $totalSpots = $this->getTotalParkingSpots();
        $occupiedSpots = $this->getActiveBookings();
        $availableSpots = $totalSpots - $occupiedSpots;
        
        return [
            'labels' => ['Occupied', 'Available'],
            'data' => [$occupiedSpots, $availableSpots]
        ];
    }
    
    /**
     * Get bookings chart data
     */
    public function getBookingsChartData($filter = 'today', $customStart = null, $customEnd = null)
    {
        $dateRange = $this->getDateRange($filter, $customStart, $customEnd);
        $labels = [];
        $data = [];
        
        if ($filter === 'today') {
            // Group by hour for today
            $todayDate = date('Y-m-d', strtotime($dateRange['start']));
            $query = "
                SELECT 
                    HOUR(created_at) as hour,
                    COUNT(*) as booking_count
                FROM reservations
                WHERE DATE(created_at) = ?
                GROUP BY HOUR(created_at)
                ORDER BY hour
            ";
            
            try {
                $results = $this->db->query($query, [$todayDate])->getResultArray();
                
                $hourlyData = array_fill(0, 24, 0);
                foreach ($results as $row) {
                    $hourlyData[$row['hour']] = (int)$row['booking_count'];
                }
                
                for ($i = 0; $i < 24; $i++) {
                    $labels[] = sprintf('%02d:00', $i);
                    $data[] = $hourlyData[$i];
                }
            } catch (\Exception $e) {
                for ($i = 0; $i < 24; $i++) {
                    $labels[] = sprintf('%02d:00', $i);
                    $data[] = 0;
                }
            }
            
        } else {
            // Daily bookings
            $startDate = new \DateTime($dateRange['start']);
            $endDate = new \DateTime($dateRange['end']);
            $period = new \DatePeriod($startDate, new \DateInterval('P1D'), (clone $endDate)->modify('+1 day'));
            $labelFormat = $filter === 'weekly' ? 'D, M d' : 'M d';

            foreach ($period as $currentDate) {
                $labels[] = $currentDate->format($labelFormat);
                
                try {
                    $result = $this->db->table('reservations')
                        ->selectCount('reservation_id', 'booking_count')
                        ->where('DATE(created_at)', $currentDate->format('Y-m-d'))
                        ->get()
                        ->getRow();
                    
                    $data[] = (int)($result->booking_count ?? 0);
                } catch (\Exception $e) {
                    $data[] = 0;
                }
            }
        }
        
        return [
            'labels' => $labels,
            'data' => $data
        ];
    }
    
    /**
     * Get user growth chart data
     */
    public function getUserGrowthChartData($filter = 'monthly', $customStart = null, $customEnd = null)
    {
        $dateRange = $this->getDateRange($filter, $customStart, $customEnd);
        
        $labels = [];
        $data = [];
        
        $start = new \DateTime($dateRange['start']);
        $end = new \DateTime($dateRange['end']);
        $interval = $start->diff($end);
        $days = min($interval->days + 1, 30); // Limit to 30 days max
        
        for ($i = 0; $i < $days; $i++) {
            $currentDate = clone $start;
            $currentDate->modify("+{$i} days");
            $date = $currentDate->format('Y-m-d');
            
            $labels[] = $currentDate->format('M d');
            
            try {
                $result = $this->db->table('users')
                    ->selectCount('user_id', 'user_count')
                    ->where('DATE(created_at) <=', $date)
                    ->whereNotIn('user_type_id', [2, 3]) // Exclude attendants (2) and admins (3), include users (1)
                    ->get()
                    ->getRow();
                
                $data[] = (int)($result->user_count ?? 0);
            } catch (\Exception $e) {
                $data[] = 0;
            }
        }
        
        return [
            'labels' => $labels,
            'data' => $data
        ];
    }
    
    /**
     * Get Revenue vs Bookings comparison data
     */
    public function getRevenueVsBookingsData($filter = 'today', $customStart = null, $customEnd = null)
    {
        try {
            $dateRange = $this->getDateRange($filter, $customStart, $customEnd);
            
            $labels = [];
            $revenueData = [];
            $bookingsData = [];
            
            if ($filter === 'today') {
                // Hourly data
                $todayDate = date('Y-m-d', strtotime($dateRange['start']));
                
                $hourlyRevenue = array_fill(0, 24, 0);
                $hourlyBookings = array_fill(0, 24, 0);
                
                try {
                    // Revenue query
                    $revenueResults = $this->db->query("
                        SELECT HOUR(payment_date) as hour, COALESCE(SUM(amount), 0) as revenue
                        FROM payments WHERE status = 'paid' AND DATE(payment_date) = ?
                        GROUP BY HOUR(payment_date) ORDER BY hour
                    ", [$todayDate])->getResultArray();
                    
                    foreach ($revenueResults as $row) {
                        $hourlyRevenue[$row['hour']] = (float)$row['revenue'];
                    }
                    
                    // Bookings query
                    $bookingsResults = $this->db->query("
                        SELECT HOUR(created_at) as hour, COUNT(*) as booking_count
                        FROM reservations WHERE DATE(created_at) = ?
                        GROUP BY HOUR(created_at) ORDER BY hour
                    ", [$todayDate])->getResultArray();
                    
                    foreach ($bookingsResults as $row) {
                        $hourlyBookings[$row['hour']] = (int)$row['booking_count'];
                    }
                } catch (\Exception $e) {
                    // Tables don't exist, use empty data
                }
                
                for ($i = 0; $i < 24; $i++) {
                    $labels[] = sprintf('%02d:00', $i);
                    $revenueData[] = $hourlyRevenue[$i];
                    $bookingsData[] = $hourlyBookings[$i];
                }
                
            } else {
                // Daily data
                $startDate = new \DateTime($dateRange['start']);
                $endDate = new \DateTime($dateRange['end']);
                $period = new \DatePeriod($startDate, new \DateInterval('P1D'), (clone $endDate)->modify('+1 day'));
                $labelFormat = $filter === 'weekly' ? 'D, M d' : 'M d';

                foreach ($period as $currentDate) {
                    $labels[] = $currentDate->format($labelFormat);
                    $dateString = $currentDate->format('Y-m-d');
                    
                    try {
                        $revenue = $this->db->table('payments')
                            ->selectSum('amount')
                            ->where('status', 'paid')
                            ->where('DATE(payment_date)', $dateString)
                            ->get()
                            ->getRow();
                        $revenueData[] = (float)($revenue->amount ?? 0);
                    } catch (\Exception $e) {
                        $revenueData[] = 0;
                    }
                    
                    try {
                        $bookings = $this->db->table('reservations')
                            ->where('DATE(created_at)', $dateString)
                            ->countAllResults();
                        $bookingsData[] = (int)$bookings;
                    } catch (\Exception $e) {
                        $bookingsData[] = 0;
                    }
                }
            }
            
            return [
                'labels' => $labels,
                'revenue' => $revenueData,
                'bookings' => $bookingsData
            ];
        } catch (\Exception $e) {
            return [
                'labels' => ['No Data'],
                'revenue' => [0],
                'bookings' => [0]
            ];
        }
    }
    
    /**
     * Get Hour Balance Trends
     */
    public function getHourBalanceTrends()
    {
        try {
            $result = $this->db->query("
                SELECT 
                    SUM(CASE WHEN transaction_type = 'hour_addition' THEN hours ELSE 0 END) as total_purchased,
                    SUM(CASE WHEN transaction_type = 'hour_deduction' THEN hours ELSE 0 END) as total_used
                FROM transactions
            ")->getRow();
            
            $purchased = (float)($result->total_purchased ?? 0);
            $used = (float)($result->total_used ?? 0);
            $remaining = $purchased - $used;
            
            return [
                'labels' => ['Purchased', 'Used', 'Remaining'],
                'data' => [$purchased, $used, $remaining]
            ];
        } catch (\Exception $e) {
            return [
                'labels' => ['Purchased', 'Used', 'Remaining'],
                'data' => [0, 0, 0]
            ];
        }
    }
    
    /**
     * Get recent activity from the system
     */
    public function getRecentActivity($limit = 5)
    {
        try {
            // Ensure limit is an integer (prevents SQL errors when binding to LIMIT)
            $limit = (int) $limit;

            $query = "
                SELECT 
                    CONCAT(u.first_name, ' ', u.last_name) as user_name,
                    u.email,
                    r.start_time,
                    r.end_time,
                    r.created_at as booking_date,
                    psec.section_name as parking_area,
                    r.booking_status as booking_status,
                    ps.spot_number as spot_number
                FROM reservations r
                LEFT JOIN users u ON r.user_id = u.user_id
                LEFT JOIN parking_spot ps ON r.parking_spots_id = ps.parking_spot_id
                LEFT JOIN parking_section psec ON ps.parking_section_id = psec.parking_section_id
                ORDER BY r.created_at DESC
                LIMIT " . $limit . "
            ";

            $result = $this->db->query($query);

            // If the query failed, log the DB error and return an empty array
            if ($result === false) {
                $err = $this->db->error();
                log_message('error', 'DashboardModel::getRecentActivity - Query failed: ' . ($err['message'] ?? json_encode($err)));
                return [];
            }

            return $result->getResultArray();
        } catch (\Exception $e) {
            log_message('error', 'DashboardModel::getRecentActivity - ' . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Get active vehicles breakdown by type
     */
    public function getActiveVehiclesBreakdown()
    {
        try {
            $query = "
                SELECT 
                    COALESCE(LOWER(v.vehicle_type), 'unknown') as vehicle_type,
                    COUNT(DISTINCT r.user_id) as unique_users,
                    COUNT(r.reservation_id) as active_bookings,
                    AVG(TIMESTAMPDIFF(HOUR, r.start_time, COALESCE(r.end_time, NOW()))) as avg_duration_hours
                FROM reservations r
                LEFT JOIN vehicles v ON r.vehicle_id = v.vehicle_id
                WHERE r.start_time IS NOT NULL 
                AND (r.end_time IS NULL OR r.end_time > NOW() - INTERVAL 24 HOUR)
                GROUP BY vehicle_type
                ORDER BY active_bookings DESC
            ";

            $result = $this->db->query($query);
            if ($result === false) {
                $err = $this->db->error();
                log_message('error', 'DashboardModel::getActiveVehiclesBreakdown - Query failed: ' . ($err['message'] ?? json_encode($err)));
                return [];
            }

            return $result->getResultArray();
        } catch (\Exception $e) {
            log_message('error', 'DashboardModel::getActiveVehiclesBreakdown - ' . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Get top feedbacks/ratings
     */
    public function getTopFeedbacks($limit = 10)
    {
        try {
            $query = "
                SELECT 
                    CONCAT(u.first_name, ' ', u.last_name) as user_name,
                    u.email,
                    f.rating,
                    f.content,
                    f.created_at as feedback_date,
                    f.subscription_id
                FROM feedback f
                LEFT JOIN users u ON f.user_id = u.user_id
                ORDER BY f.created_at DESC
                LIMIT ?
            ";
            
            return $this->db->query($query, [$limit])->getResultArray();
        } catch (\Exception $e) {
            log_message('error', 'DashboardModel::getTopFeedbacks - ' . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Get average rating across all feedbacks
     */
    public function getAverageRating()
    {
        try {
            $query = "
                SELECT AVG(rating) as avg_rating, COUNT(*) as total_ratings
                FROM feedback
                WHERE rating IS NOT NULL
                AND status = 'active'
                AND created_at > DATE_SUB(NOW(), INTERVAL 90 DAY)
            ";
            
            $result = $this->db->query($query)->getRow();
            
            if ($result && $result->avg_rating > 0) {
                return round($result->avg_rating, 1);
            }
            
            return 0;
            
        } catch (\Exception $e) {
            log_message('error', 'DashboardModel::getAverageRating - ' . $e->getMessage());
            return 0;
        }
    }

    public function getAverageRatingOverTime($filter = 'today', $customStart = null, $customEnd = null)
    {
        try {
            $dateRange = $this->getDateRange($filter, $customStart, $customEnd);

            $labels = [];
            $data = [];

            if ($filter === 'today') {
                $dateOnly = date('Y-m-d', strtotime($dateRange['start']));
                $query = "
                    SELECT 
                        HOUR(created_at) as hr,
                        ROUND(AVG(rating), 2) as avg_rating
                    FROM feedback
                    WHERE status = 'active'
                    AND DATE(created_at) = ?
                    GROUP BY HOUR(created_at)
                    ORDER BY hr ASC
                ";

                $rows = $this->db->query($query, [$dateOnly])->getResultArray();
                $map = [];
                foreach ($rows as $r) {
                    $map[(int)$r['hr']] = (float)$r['avg_rating'];
                }
                for ($h = 0; $h < 24; $h++) {
                    $labels[] = $h . ':00';
                    $data[] = isset($map[$h]) ? $map[$h] : 0;
                }
            } else {
                $query = "
                    SELECT 
                        DATE(created_at) as d,
                        ROUND(AVG(rating), 2) as avg_rating
                    FROM feedback
                    WHERE status = 'active'
                    AND created_at >= ?
                    AND created_at <= ?
                    GROUP BY DATE(created_at)
                    ORDER BY d ASC
                ";

                $rows = $this->db->query($query, [$dateRange['start'], $dateRange['end']])->getResultArray();
                $map = [];
                foreach ($rows as $r) {
                    $map[$r['d']] = (float)$r['avg_rating'];
                }

                $startDate = new \DateTime(date('Y-m-d', strtotime($dateRange['start'])));
                $endDate = new \DateTime(date('Y-m-d', strtotime($dateRange['end'])));
                $period = new \DatePeriod($startDate, new \DateInterval('P1D'), (clone $endDate)->modify('+1 day'));
                $labelFormat = $filter === 'weekly' ? 'D, M d' : 'M d';

                foreach ($period as $currentDate) {
                    $key = $currentDate->format('Y-m-d');
                    $labels[] = $currentDate->format($labelFormat);
                    $data[] = isset($map[$key]) ? $map[$key] : 0;
                }
            }

            return ['labels' => $labels, 'data' => $data];
        } catch (\Exception $e) {
            log_message('error', 'DashboardModel::getAverageRatingOverTime - ' . $e->getMessage());
            return ['labels' => [], 'data' => []];
        }
    }
}

