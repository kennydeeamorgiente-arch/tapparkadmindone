<?php

namespace App\Controllers;

use App\Models\UserModel;

class Attendants extends BaseController
{
    protected $userModel;

    public function __construct()
    {
        $this->userModel = new UserModel();
        helper('activity'); // Load activity helper for logging
    }

    /**
     * Main index - returns the view
     */
    public function index()
    {
        // Check if this is an AJAX request
        if ($this->request->isAJAX()) {
            // Return only the content (for AJAX loading)
            return view('pages/attendants/index');
        }
        
        // Return full page (for direct URL access, non-AJAX)
        $data = [
            'content' => view('pages/attendants/index')
        ];
        return view('main_layout', $data);
    }

    /**
     * Get staff list (AJAX endpoint)
     * Shows both Attendants (type_id = 2) and Admins (type_id = 3)
     */
    public function list()
    {
        // Get filters from request
        $filters = [
            'search' => $this->request->getGet('search'),
            'user_type_id' => $this->request->getGet('user_type_id'),
            'status' => $this->request->getGet('status'),
            'is_online' => $this->request->getGet('is_online'),
            'attendant_only' => true // Special flag to only show admin/attendant
        ];

        // Get pagination params
        $page = $this->request->getGet('page') ?? 1;
        $perPage = $this->request->getGet('per_page') ?? 25;
        $offset = ($page - 1) * $perPage;

        // Get attendants
        $attendants = $this->userModel->getAttendantsWithFilters($filters, $perPage, $offset);
        $totalAttendants = $this->userModel->getAttendantsCount($filters);
        $stats = $this->userModel->getAttendantStats();

        // Calculate pagination info
        $totalPages = ceil($totalAttendants / $perPage);
        $showingFrom = $totalAttendants > 0 ? (($page - 1) * $perPage) + 1 : 0;
        $showingTo = min($page * $perPage, $totalAttendants);

        return $this->response->setJSON([
            'success' => true,
            'data' => $attendants,
            'pagination' => [
                'current_page' => (int)$page,
                'per_page' => (int)$perPage,
                'total' => $totalAttendants,
                'total_pages' => $totalPages,
                'showing_from' => $showingFrom,
                'showing_to' => $showingTo
            ],
            'stats' => $stats
        ]);
    }

    /**
     * Get single attendant details (AJAX endpoint)
     */
    public function get($userId)
    {
        $user = $this->userModel->getUserById($userId);

        if (!$user) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Attendant not found'
            ])->setStatusCode(404);
        }

        // Verify user is attendant (admin = 3, attendants = 2)
        if (!in_array($user['user_type_id'], [2, 3])) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'User is not an admin or attendant'
            ])->setStatusCode(403);
        }

        return $this->response->setJSON([
            'success' => true,
            'data' => $user
        ]);
    }

    /**
     * Get user types (admin and attendant only)
     */
    public function getUserTypes()
    {
        $types = $this->userModel->getAttendantUserTypes();

        return $this->response->setJSON([
            'success' => true,
            'data' => $types
        ]);
    }

    /**
     * Get parking areas (for dropdown)
     */
    public function getParkingAreas()
    {
        $areas = $this->userModel->db->table('parking_area')
            ->select('parking_area_id, parking_area_name')
            ->orderBy('parking_area_name', 'ASC')
            ->get()
            ->getResultArray();

        return $this->response->setJSON([
            'success' => true,
            'data' => $areas
        ]);
    }

    /**
     * Create new attendant (AJAX endpoint)
     */
    public function create()
    {
        $data = [
            'first_name' => $this->request->getPost('first_name'),
            'last_name' => $this->request->getPost('last_name'),
            'email' => $this->request->getPost('email'),
            'password' => $this->request->getPost('password'),
            'user_type_id' => $this->request->getPost('user_type_id'),
            'assigned_area_id' => $this->request->getPost('assigned_area_id') ?: null,
            'status' => $this->request->getPost('status'),
            'hour_balance' => 0
        ];

        // Validate
        if (!$this->validate([
            'first_name' => 'required|min_length[2]|max_length[100]',
            'last_name' => 'required|min_length[2]|max_length[100]',
            'email' => 'required|valid_email|is_unique[users.email]',
            'password' => 'required|min_length[6]',
            'user_type_id' => 'required|in_list[2,3]', // Only attendant (2) and admin (3) types
            'status' => 'required|in_list[active,inactive]'
        ])) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $this->validator->getErrors()
            ])->setStatusCode(400);
        }

        $userId = $this->userModel->createUser($data);

        if ($userId) {
            // Log activity
            $typeName = 'Attendant';
            log_create($typeName, $userId, "{$data['first_name']} {$data['last_name']}");

            // Get the full attendant data for dynamic table update
            $newAttendant = $this->userModel->getAttendantById($userId);

            return $this->response->setJSON([
                'success' => true,
                'message' => 'Attendant created successfully',
                'data' => $newAttendant  // Return full attendant data
            ]);
        }

        return $this->response->setJSON([
            'success' => false,
            'message' => 'Failed to create attendant'
        ])->setStatusCode(500);
    }

    /**
     * Update attendant (AJAX endpoint)
     */
    public function update($userId)
    {
        $user = $this->userModel->find($userId);

        if (!$user) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Attendant not found'
            ])->setStatusCode(404);
        }

        // Verify user is attendant (admin = 3, attendants = 2)
        if (!in_array($user['user_type_id'], [2, 3])) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'User is not an admin or attendant'
            ])->setStatusCode(403);
        }

        $data = [
            'first_name' => $this->request->getPost('first_name'),
            'last_name' => $this->request->getPost('last_name'),
            'email' => $this->request->getPost('email'),
            'user_type_id' => $this->request->getPost('user_type_id'),
            'assigned_area_id' => $this->request->getPost('assigned_area_id') ?: null,
            'status' => $this->request->getPost('status')
        ];

        $password = $this->request->getPost('password');
        if (!empty($password)) {
            $data['password'] = $password;
        }

        // Validate
        $rules = [
            'first_name' => 'required|min_length[2]|max_length[100]',
            'last_name' => 'required|min_length[2]|max_length[100]',
            'email' => "required|valid_email|is_unique[users.email,user_id,{$userId}]",
            'user_type_id' => 'required|in_list[2,3]',
            'status' => 'required|in_list[active,inactive,suspended]'
        ];

        if (!empty($password)) {
            $rules['password'] = 'min_length[6]';
        }

        if (!$this->validate($rules)) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $this->validator->getErrors()
            ])->setStatusCode(400);
        }

        if ($this->userModel->updateUser($userId, $data)) {
            // Log activity
            $typeName = 'Attendant';
            log_update($typeName, $userId, "{$data['first_name']} {$data['last_name']}");

            // Get the updated attendant data for dynamic table update
            $updatedAttendant = $this->userModel->getAttendantById($userId);

            return $this->response->setJSON([
                'success' => true,
                'message' => 'Attendant updated successfully',
                'data' => $updatedAttendant  // Return full attendant data
            ]);
        }

        return $this->response->setJSON([
            'success' => false,
            'message' => 'Failed to update attendant',
            'errors' => $this->userModel->errors()
        ])->setStatusCode(500);
    }

    /**
     * Delete attendant (AJAX endpoint)
     */
    public function delete($userId)
    {
        $user = $this->userModel->find($userId);

        if (!$user) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Attendant not found'
            ])->setStatusCode(404);
        }

        // Verify user is attendant (admin = 3, attendants = 2)
        if (!in_array($user['user_type_id'], [2, 3])) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'User is not an admin or attendant'
            ])->setStatusCode(403);
        }

        if ($this->userModel->deleteUser($userId)) {
            // Log activity
            $typeName = 'Attendant';
            log_delete($typeName, $userId, "{$user['first_name']} {$user['last_name']}");

            return $this->response->setJSON([
                'success' => true,
                'message' => 'Attendant deleted successfully'
            ]);
        }

        return $this->response->setJSON([
            'success' => false,
            'message' => 'Failed to delete attendant'
        ])->setStatusCode(500);
    }

    /**
     * Export attendants to CSV
     */
    public function export()
    {
        // Get filters from request
        $filters = [
            'search' => $this->request->getGet('search'),
            'user_type_id' => $this->request->getGet('user_type_id'),
            'status' => $this->request->getGet('status'),
            'is_online' => $this->request->getGet('is_online'),
            'attendant_only' => true
        ];

        $attendants = $this->userModel->getAllAttendants($filters);

        // Generate CSV
        $filename = 'attendants_export_' . date('Y-m-d_H-i-s') . '.csv';
        
        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Pragma: no-cache');
        header('Expires: 0');
        
        $output = fopen('php://output', 'w');
        
        // Add BOM for UTF-8 (helps Excel recognize UTF-8)
        fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));
        
        // CSV Headers
        fputcsv($output, [
            'User ID',
            'External ID',
            'First Name',
            'Last Name',
            'Email',
            'User Type',
            'Assigned Area',
            'Status',
            'Online Status',
            'Created At'
        ]);
        
        // CSV Data
        foreach ($attendants as $attendant) {
            // Format created_at safely
            $createdAt = '';
            if (!empty($attendant['created_at'])) {
                $timestamp = strtotime($attendant['created_at']);
                if ($timestamp !== false) {
                    $createdAt = date('Y-m-d H:i:s', $timestamp);
                } else {
                    $createdAt = $attendant['created_at']; // Use original if can't parse
                }
            }
            
            fputcsv($output, [
                $attendant['user_id'] ?? '',
                $attendant['external_user_id'] ?? '',
                $attendant['first_name'] ?? '',
                $attendant['last_name'] ?? '',
                $attendant['email'] ?? '',
                $attendant['account_type_name'] ?? $attendant['user_type_name'] ?? 'N/A',
                $attendant['parking_area_name'] ?? 'Not Assigned',
                ucfirst($attendant['status'] ?? 'N/A'),
                (!empty($attendant['is_online']) && $attendant['is_online']) ? 'Online' : 'Offline',
                $createdAt
            ]);
        }
        
        fclose($output);
        exit;
    }
}

