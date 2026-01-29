<?php

namespace App\Controllers;

use App\Models\UserModel;

class Users extends BaseController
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
            return view('pages/users/index');
        }
        
        // Return full page (for direct URL access, non-AJAX)
        $data = [
            'content' => view('pages/users/index')
        ];
        return view('main_layout', $data);
    }

    /**
     * Get users list (AJAX endpoint)
     */
    public function list()
    {
        // Get filters from request
        $filters = [
            'search' => $this->request->getGet('search'),
            'user_type_id' => $this->request->getGet('user_type_id'),
            'status' => $this->request->getGet('status'),
            'is_online' => $this->request->getGet('is_online')
        ];

        // Get pagination params
        $page = $this->request->getGet('page') ?? 1;
        $perPage = $this->request->getGet('per_page') ?? 25;
        $offset = ($page - 1) * $perPage;

        // Get users
        $users = $this->userModel->getUsersWithFilters($filters, $perPage, $offset);
        $totalUsers = $this->userModel->getUsersCount($filters);
        $stats = $this->userModel->getUserStats();

        // Calculate pagination data
        $totalPages = ceil($totalUsers / $perPage);
        $showingFrom = $totalUsers > 0 ? (($page - 1) * $perPage) + 1 : 0;
        $showingTo = min($page * $perPage, $totalUsers);

        return $this->response->setJSON([
            'success' => true,
            'data' => $users,
            'pagination' => [
                'current_page' => (int)$page,
                'per_page' => (int)$perPage,
                'total' => $totalUsers,
                'total_pages' => $totalPages,
                'showing_from' => $showingFrom,
                'showing_to' => $showingTo
            ],
            'stats' => $stats
        ]);
    }

    /**
     * Get single user by ID (AJAX endpoint)
     */
    public function get($userId)
    {
        $user = $this->userModel->getUserById($userId);

        if (!$user) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'User not found'
            ])->setStatusCode(404);
        }

        return $this->response->setJSON([
            'success' => true,
            'data' => $user
        ]);
    }

    /**
     * Get user types (AJAX endpoint)
     */
    public function getUserTypes()
    {
        $userTypes = $this->userModel->getUserTypes();

        return $this->response->setJSON([
            'success' => true,
            'data' => $userTypes
        ]);
    }

    /**
     * Create new user (AJAX endpoint)
     */
    public function create()
    {
        $data = $this->request->getPost();
        
        // Validate input
        if (!$this->validate([
            'first_name' => 'required|min_length[2]|max_length[100]',
            'last_name' => 'required|min_length[2]|max_length[100]',
            'email' => 'required|valid_email|is_unique[users.email]',
            'password' => 'required|min_length[8]'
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
            $logResult = log_create('User', $userId, "{$data['first_name']} {$data['last_name']}");
            if ($logResult === false) {
                log_message('error', 'Users::create - Activity log failed for user_id ' . $userId);
            }

            // Get the full user data for dynamic table update
            $newUser = $this->userModel->getUserById($userId);
            
            return $this->response->setJSON([
                'success' => true,
                'message' => 'User created successfully',
                'data' => $newUser  // Return full user data
            ]);
        }

        return $this->response->setJSON([
            'success' => false,
            'message' => 'Failed to create user'
        ])->setStatusCode(500);
    }

    /**
     * Update user (AJAX endpoint)
     */
    public function update($userId)
    {
        $user = $this->userModel->find($userId);

        if (!$user) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'User not found'
            ])->setStatusCode(404);
        }

        $data = [
            'first_name' => $this->request->getPost('first_name'),
            'last_name' => $this->request->getPost('last_name'),
            'email' => $this->request->getPost('email'),
            'user_type_id' => $this->request->getPost('user_type_id'),
            'status' => $this->request->getPost('status'),
            'hour_balance' => $this->request->getPost('hour_balance')
        ];

        // Only update password if provided
        $password = $this->request->getPost('password');
        if (!empty($password)) {
            $data['password'] = $password;
        }

        // Validate
        $rules = [
            'first_name' => 'required|min_length[2]|max_length[100]',
            'last_name' => 'required|min_length[2]|max_length[100]',
            'email' => "required|valid_email|is_unique[users.email,user_id,{$userId}]"
        ];

        if (!empty($password)) {
            $rules['password'] = 'min_length[8]';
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
            $logResult = log_update('User', $userId, "{$data['first_name']} {$data['last_name']}");
            if ($logResult === false) {
                log_message('error', 'Users::update - Activity log failed for user_id ' . $userId);
            }

            // Get the updated user data for dynamic table update
            $updatedUser = $this->userModel->getUserById($userId);

            return $this->response->setJSON([
                'success' => true,
                'message' => 'User updated successfully',
                'data' => $updatedUser  // Return full user data
            ]);
        }

        return $this->response->setJSON([
            'success' => false,
            'message' => 'Failed to update user'
        ])->setStatusCode(500);
    }

    /**
     * Delete user (AJAX endpoint)
     */
    public function delete($userId)
    {
        $user = $this->userModel->find($userId);

        if (!$user) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'User not found'
            ])->setStatusCode(404);
        }

        if ($this->userModel->deleteUser($userId)) {
            // Log activity
            $logResult = log_delete('User', $userId, "{$user['first_name']} {$user['last_name']}");
            if ($logResult === false) {
                log_message('error', 'Users::delete - Activity log failed for user_id ' . $userId);
            }

            return $this->response->setJSON([
                'success' => true,
                'message' => 'User deleted successfully'
            ]);
        }

        return $this->response->setJSON([
            'success' => false,
            'message' => 'Failed to delete user'
        ])->setStatusCode(500);
    }

    /**
     * Export users to CSV based on current filters
     */
    public function export()
    {
        // Get filters from request (same as list)
        $filters = [
            'search' => $this->request->getGet('search'),
            'user_type_id' => $this->request->getGet('user_type_id'),
            'status' => $this->request->getGet('status'),
            'is_online' => $this->request->getGet('is_online')
        ];

        // Get ALL users with filters (no pagination for export)
        $users = $this->userModel->getUsersWithFilters($filters, 999999, 0);
        
        // Generate filename with current date
        $filename = 'Users_Export_' . date('Y-m-d_His') . '.csv';
        
        // Set headers for CSV download
        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Pragma: no-cache');
        header('Expires: 0');
        
        // Open output stream
        $output = fopen('php://output', 'w');
        
        // Add BOM for UTF-8 (helps Excel recognize UTF-8)
        fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));
        
        // Add CSV headers
        fputcsv($output, [
            'ID',
            'First Name',
            'Last Name',
            'Email',
            'User Type',
            'Hour Balance',
            'Status',
            'Online Status',
            'Created At'
        ]);
        
        // Add data rows
        foreach ($users as $user) {
            // Format created_at safely
            $createdAt = '';
            if (!empty($user['created_at'])) {
                $timestamp = strtotime($user['created_at']);
                if ($timestamp !== false) {
                    $createdAt = date('Y-m-d H:i:s', $timestamp);
                }
            }
            
            fputcsv($output, [
                $user['user_id'] ?? $user['id'] ?? '',
                $user['first_name'] ?? '',
                $user['last_name'] ?? '',
                $user['email'] ?? '',
                $user['user_type_name'] ?? $user['type_name'] ?? 'N/A',
                $user['hour_balance'] ?? 0,
                ucfirst($user['status'] ?? 'N/A'),
                (!empty($user['is_online']) && $user['is_online']) ? 'Online' : 'Offline',
                $createdAt
            ]);
        }
        
        fclose($output);
        exit;
    }
}

