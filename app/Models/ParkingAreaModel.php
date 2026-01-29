<?php

namespace App\Models;

use CodeIgniter\Model;

class ParkingAreaModel extends Model
{
    protected $table = 'parking_area';
    protected $primaryKey = 'parking_area_id';
    protected $allowedFields = [
        'parking_area_name',
        'location',
        'total_capacity',
        'num_of_floors',
        'status'
    ];
    protected $useTimestamps = true;
    protected $createdField = 'created_at';
    protected $updatedField = 'updated_at';
    
    /**
     * Get all parking areas with calculated stats
     */
    public function getAreasWithStats()
    {
        // Get all areas with section counts and spot calculations
        $areas = $this->db->table($this->table . ' pa')
            ->select('
                pa.parking_area_id,
                pa.parking_area_name,
                pa.location,
                pa.total_capacity as capacity,
                pa.status,
                pa.created_at,
                pa.updated_at,
                COUNT(DISTINCT ps.parking_section_id) as total_sections,
                COALESCE(SUM(`ps`.`rows` * `ps`.`columns`), 0) as total_spots,
                COALESCE(MAX(`ps`.`floor`), 1) as num_of_floors
            ', false)
            ->join('parking_section ps', 'pa.parking_area_id = ps.parking_area_id', 'left')
            ->groupBy('pa.parking_area_id')
            ->orderBy('pa.parking_area_name', 'ASC')
            ->get()
            ->getResultArray();
        
        // For each area, calculate occupied spots
        foreach ($areas as &$area) {
            $occupied = $this->getOccupiedSpots($area['parking_area_id']);
            $area['occupied_spots'] = $occupied;
            $area['available_spots'] = $area['total_spots'] - $occupied;
            
            // Convert to integers
            $area['total_sections'] = (int)$area['total_sections'];
            $area['total_spots'] = (int)$area['total_spots'];
            $area['num_of_floors'] = (int)$area['num_of_floors'];
        }
        
        return $areas;
    }
    
    /**
     * Get occupied spots count for an area
     */
    private function getOccupiedSpots($areaId)
    {
        // Count reservations that are currently active (have start_time but no end_time)
        // joined through parking_spot and parking_section to parking_area
        $result = $this->db->table('reservations r')
            ->select('COUNT(DISTINCT r.parking_spots_id) as occupied')
            ->join('parking_spot pspot', 'r.parking_spots_id = pspot.parking_spot_id')
            ->join('parking_section ps', 'pspot.parking_section_id = ps.parking_section_id')
            ->where('ps.parking_area_id', $areaId)
            ->where('r.start_time IS NOT NULL')
            ->where('r.end_time IS NULL')
            ->get()
            ->getRowArray();
        
        return (int)($result['occupied'] ?? 0);
    }
    
    /**
     * Get overall statistics
     */
    public function getOverallStats()
    {
        $areas = $this->findAll();
        $totalSections = 0;
        $totalSpots = 0;
        $activeAreas = 0;
        
        foreach ($areas as $area) {
            if ($area['status'] === 'active') {
                $activeAreas++;
            }
        }
        
        // Get total sections
        $sectionCount = $this->db->table('parking_section')
            ->countAllResults();
        
        // Get total spots (sum of all rows * columns)
        // Use raw SQL for calculation because rows/columns are reserved words
        $spotResult = $this->db->query('SELECT SUM(`rows` * `columns`) as total FROM parking_section')->getRowArray();
        
        $totalSpots = (int)($spotResult['total'] ?? 0);
        
        return [
            'total_areas' => count($areas),
            'active_areas' => $activeAreas,
            'total_sections' => $sectionCount,
            'total_spots' => $totalSpots
        ];
    }
    
    /**
     * Delete parking area and all associated sections
     */
    public function delete($id = null, bool $purge = false)
    {
        // First delete all sections in this area
        $sectionModel = new \App\Models\ParkingSectionModel();
        $sectionModel->deleteByArea($id);
        
        // Then delete the area itself
        return parent::delete($id, $purge);
    }
}

