<?php

namespace App\Models;

use CodeIgniter\Model;

class UserModel extends Model
{
    protected $table = 'users';
    protected $primaryKey = 'user_id';
    protected $allowedFields = [
        'external_user_id',
        'profile_picture',
        'email',
        'last_name',
        'first_name',
        'password',
        'hour_balance',
        'user_type_id',
        'assigned_area_id',
        'is_online',
        'last_activity_at',
        'status'
    ];
    protected $useTimestamps = true;
    protected $createdField = 'created_at';
    protected $updatedField = 'updated_at';

    /**
     * Authenticate user with email and password
     * 
     * @param string $email User's email address
     * @param string $password User's plain text password
     * @return array|false Returns user array if authenticated, false otherwise
     */
    public function authenticate($email, $password)
    {
        // Find user by email with active status
        $user = $this->where('email', $email)
                     ->where('status', 'active')
                     ->first();

        // If user not found, return false
        if (!$user) {
            return false;
        }

        // Verify password using PHP's password_verify
        // This checks the plain text password against the hashed password in database
        if (password_verify($password, $user['password'])) {
            return $user;
        }

        // Password doesn't match
        return false;
    }

    /**
     * Check if user is admin
     * 
     * Admin users have user_type_id = 3
     * 
     * @param int $userId User ID to check
     * @return bool True if admin, false otherwise
     */
    public function isAdmin($userId)
    {
        $user = $this->find($userId);
        
        // If user not found, return false
        if (!$user) {
            return false;
        }

        // Admin type_id = 3
        return $user['user_type_id'] == 3;
    }

    /**
     * Update user's online status
     * 
     * @param int $userId User ID
     * @param bool $isOnline Online status (true/false)
     * @return bool Success status
     */
    public function updateOnlineStatus($userId, $isOnline)
    {
        return $this->update($userId, [
            'is_online' => $isOnline ? 1 : 0,
            'last_activity_at' => date('Y-m-d H:i:s')
        ]);
    }

    /**
     * Get users with filters and pagination
     */
    public function getUsersWithFilters($filters = [], $limit = 10, $offset = 0)
    {
        $builder = $this->db->table('users u')
            ->select('u.*, t.account_type_name as user_type_name, pa.parking_area_name')
            ->join('types t', 'u.user_type_id = t.type_id', 'left')
            ->join('parking_area pa', 'u.assigned_area_id = pa.parking_area_id', 'left')
            ->whereNotIn('u.user_type_id', [2, 3]) // Exclude admin (3) and attendants (2), include users (1)
            ->orderBy('u.created_at', 'DESC');

        // Apply filters
        $this->applyFilters($builder, $filters);

        return $builder->limit($limit, $offset)->get()->getResultArray();
    }

    /**
     * Get total users count with filters
     */
    public function getUsersCount($filters = [])
    {
        $builder = $this->db->table('users u')
            ->whereNotIn('u.user_type_id', [2, 3]); // Exclude admin (3) and attendants (2), include users (1)

        // Apply filters
        $this->applyFilters($builder, $filters);

        return $builder->countAllResults();
    }

    /**
     * Apply filters to query builder
     */
    private function applyFilters($builder, $filters)
    {
        // Search filter
        if (!empty($filters['search'])) {
            $search = $filters['search'];
            $builder->groupStart()
                ->like('u.user_id', $search)
                ->orLike('u.first_name', $search)
                ->orLike('u.last_name', $search)
                ->orLike('u.email', $search)
                ->orLike('u.external_user_id', $search)
                ->groupEnd();
        }

        // User type filter
        if (!empty($filters['user_type_id'])) {
            $builder->where('u.user_type_id', $filters['user_type_id']);
        }

        // Status filter
        if (!empty($filters['status'])) {
            $builder->where('u.status', $filters['status']);
        }

        // Online status filter
        if (isset($filters['is_online']) && $filters['is_online'] !== '') {
            $builder->where('u.is_online', $filters['is_online']);
        }
    }

    /**
     * Get user by ID with relationships
     */
    public function getUserById($userId)
    {
        return $this->db->table('users u')
            ->select('u.*, t.account_type_name as user_type_name, pa.parking_area_name')
            ->join('types t', 'u.user_type_id = t.type_id', 'left')
            ->join('parking_area pa', 'u.assigned_area_id = pa.parking_area_id', 'left')
            ->where('u.user_id', $userId)
            ->get()
            ->getRowArray();
    }

    /**
     * Get attendant by ID with relationships
     */
    public function getAttendantById($userId)
    {
        return $this->db->table('users u')
            ->select('u.*, t.account_type_name as user_type_name, pa.parking_area_name')
            ->join('types t', 'u.user_type_id = t.type_id', 'left')
            ->join('parking_area pa', 'u.assigned_area_id = pa.parking_area_id', 'left')
            ->where('u.user_id', $userId)
            ->get()
            ->getRowArray();
    }

    /**
     * Get user types
     */
    public function getUserTypes()
    {
        // Use types table with account_type_name column
        $types = $this->db->table('types')
            ->select('type_id as user_type_id, account_type_name as user_type_name')
            ->whereNotIn('type_id', [2, 3]) // Exclude admin (3) and attendant types (2), include user types (1)
            ->get()
            ->getResultArray();
        
        return $types;
    }

    /**
     * Get user statistics
     */
    public function getUserStats()
    {
        $total = $this->whereNotIn('user_type_id', [2, 3])->countAllResults();
        $active = $this->whereNotIn('user_type_id', [2, 3])->where('status', 'active')->countAllResults();
        $online = $this->whereNotIn('user_type_id', [2, 3])->where('is_online', 1)->countAllResults();
        $inactive = $this->whereNotIn('user_type_id', [2, 3])->where('status', 'inactive')->countAllResults();

        return [
            'total' => $total,
            'active' => $active,
            'online' => $online,
            'inactive' => $inactive
        ];
    }

    /**
     * Create new user
     */
    public function createUser($data)
    {
        // Hash password if provided
        if (!empty($data['password'])) {
            $data['password'] = password_hash($data['password'], PASSWORD_DEFAULT);
        }

        // Generate external user ID if not provided
        if (empty($data['external_user_id'])) {
            $data['external_user_id'] = 'USR-' . strtoupper(substr(uniqid(), -8));
        }

        // Skip model validation since we validate in the controller (like updateUser method)
        $this->skipValidation(true);
        return $this->insert($data);
    }

    /**
     * Update user
     */
    public function updateUser($userId, $data)
    {
        // Hash password if provided and not empty
        if (!empty($data['password'])) {
            $data['password'] = password_hash($data['password'], PASSWORD_DEFAULT);
        } else {
            unset($data['password']);
        }

        // Skip model validation since we validate in the controller
        $this->skipValidation(true);
        return $this->update($userId, $data);
    }

    /**
     * Delete user
     */
    public function deleteUser($userId)
    {
        return $this->delete($userId);
    }

    /**
     * Get staff with filters and pagination (Admin (3) and Attendant (2) only)
     */
    public function getAttendantsWithFilters($filters = [], $limit = 10, $offset = 0)
    {
        $builder = $this->db->table('users u')
            ->select('u.*, t.account_type_name as user_type_name, pa.parking_area_name')
            ->join('types t', 'u.user_type_id = t.type_id', 'left')
            ->join('parking_area pa', 'u.assigned_area_id = pa.parking_area_id', 'left')
            ->whereIn('u.user_type_id', [2, 3]) // Include attendants (2) and admins (3)
            ->orderBy('u.created_at', 'DESC');

        // Apply filters
        $this->applyAttendantFilters($builder, $filters);

        return $builder->limit($limit, $offset)->get()->getResultArray();
    }

    /**
     * Get total staff count with filters (Admin and Attendant)
     */
    public function getAttendantsCount($filters = [])
    {
        $builder = $this->db->table('users u')
            ->whereIn('u.user_type_id', [2, 3]); // Include attendants (2) and admins (3)

        // Apply filters
        $this->applyAttendantFilters($builder, $filters);

        return $builder->countAllResults();
    }

    /**
     * Apply filters for attendants
     */
    private function applyAttendantFilters($builder, $filters)
    {
        // Search filter
        if (!empty($filters['search'])) {
            $search = $filters['search'];
            $builder->groupStart()
                ->like('u.user_id', $search)
                ->orLike('u.first_name', $search)
                ->orLike('u.last_name', $search)
                ->orLike('u.email', $search)
                ->orLike('u.external_user_id', $search)
                ->groupEnd();
        }

        // User type filter
        if (!empty($filters['user_type_id'])) {
            $builder->where('u.user_type_id', $filters['user_type_id']);
        }

        // Status filter
        if (!empty($filters['status'])) {
            $builder->where('u.status', $filters['status']);
        }

        // Online status filter
        if (isset($filters['is_online']) && $filters['is_online'] !== '') {
            $builder->where('u.is_online', $filters['is_online']);
        }
    }

    /**
     * Get attendant statistics (includes attendants (2) and admins (3))
     */
    public function getAttendantStats()
    {
        $total = $this->whereIn('user_type_id', [2, 3])->countAllResults();
        $active = $this->whereIn('user_type_id', [2, 3])->where('status', 'active')->countAllResults();
        $online = $this->whereIn('user_type_id', [2, 3])->where('is_online', 1)->countAllResults();
        $inactive = $this->whereIn('user_type_id', [2, 3])->where('status', 'inactive')->countAllResults();

        return [
            'total' => $total,
            'active' => $active,
            'online' => $online,
            'inactive' => $inactive
        ];
    }

    /**
     * Get staff user types (Admin and Attendant)
     */
    public function getAttendantUserTypes()
    {
        $types = $this->db->table('types')
            ->select('type_id as user_type_id, account_type_name as user_type_name')
            ->whereIn('type_id', [2, 3]) // Include attendant type (2) and admin type (3)
            ->get()
            ->getResultArray();
        
        return $types;
    }

    /**
     * Get all attendants (no pagination, for export)
     */
    public function getAllAttendants($filters = [])
    {
        $builder = $this->db->table('users u')
            ->select('u.*, t.account_type_name as user_type_name, pa.parking_area_name')
            ->join('types t', 'u.user_type_id = t.type_id', 'left')
            ->join('parking_area pa', 'u.assigned_area_id = pa.parking_area_id', 'left')
            ->whereIn('u.user_type_id', [2, 3])
            ->orderBy('u.created_at', 'DESC');

        // Apply filters
        $this->applyAttendantFilters($builder, $filters);

        return $builder->get()->getResultArray();
    }
}

