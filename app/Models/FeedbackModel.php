<?php

namespace App\Models;

use CodeIgniter\Model;

class FeedbackModel extends Model
{
    protected $db;

    public function __construct()
    {
        $this->db = \Config\Database::connect();
    }

    public function getFeedbackList($limit = 25, $offset = 0)
    {
        try {
            $builder = $this->db->table('feedback f')
                ->select("f.feedback_id, f.user_id, f.subscription_id, f.rating, f.content, f.status, f.created_at, u.first_name, u.last_name, u.email, s.status AS subscription_status")
                ->join('users u', 'u.user_id = f.user_id', 'left')
                ->join('subscriptions s', 's.subscription_id = f.subscription_id', 'left')
                ->orderby('f.created_at', 'DESC')
                ->limit((int)$limit, (int)$offset);

            return $builder->get()->getResultArray();
        } catch (\Exception $e) {
            log_message('error', 'FeedbackModel::getFeedbackList - ' . $e->getMessage());
            return [];
        }
    }

    public function getFeedbackCount()
    {
        try {
            return (int)$this->db->table('feedback')->countAllResults();
        } catch (\Exception $e) {
            log_message('error', 'FeedbackModel::getFeedbackCount - ' . $e->getMessage());
            return 0;
        }
    }

    public function getFeedbackById($feedbackId)
    {
        try {
            $builder = $this->db->table('feedback f')
                ->select("f.feedback_id, f.user_id, f.subscription_id, f.rating, f.content, f.status, f.created_at, u.first_name, u.last_name, u.email, s.status AS subscription_status")
                ->join('users u', 'u.user_id = f.user_id', 'left')
                ->join('subscriptions s', 's.subscription_id = f.subscription_id', 'left')
                ->where('f.feedback_id', (int)$feedbackId)
                ->limit(1);

            return $builder->get()->getRowArray();
        } catch (\Exception $e) {
            log_message('error', 'FeedbackModel::getFeedbackById - ' . $e->getMessage());
            return null;
        }
    }

    public function getFeedbackComments($feedbackId)
    {
        try {
            $builder = $this->db->table('feedback_comments fc')
                ->select("fc.feedback_comment_id, fc.feedback_id, fc.user_id, fc.role, fc.comment, fc.created_at, u.first_name, u.last_name, u.email")
                ->join('users u', 'u.user_id = fc.user_id', 'left')
                ->where('fc.feedback_id', (int)$feedbackId)
                ->orderby('fc.created_at', 'ASC');

            return $builder->get()->getResultArray();
        } catch (\Exception $e) {
            log_message('error', 'FeedbackModel::getFeedbackComments - ' . $e->getMessage());
            return [];
        }
    }

    public function addComment($feedbackId, $userId, $role, $comment)
    {
        try {
            $data = [
                'feedback_id' => (int)$feedbackId,
                'user_id' => $userId !== null ? (int)$userId : null,
                'role' => $role,
                'comment' => $comment
            ];

            $this->db->table('feedback_comments')->insert($data);
            return $this->db->insertID();
        } catch (\Exception $e) {
            log_message('error', 'FeedbackModel::addComment - ' . $e->getMessage());
            return false;
        }
    }
}
