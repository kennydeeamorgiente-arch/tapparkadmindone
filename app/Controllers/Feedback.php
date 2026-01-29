<?php

namespace App\Controllers;

use App\Models\FeedbackModel;

class Feedback extends BaseController
{
    protected $feedbackModel;

    public function __construct()
    {
        $this->feedbackModel = new FeedbackModel();
    }

    public function index()
    {
        $page = (int)($this->request->getGet('page') ?? 1);
        $perPage = (int)($this->request->getGet('per_page') ?? 25);
        if ($perPage < 1) {
            $perPage = 25;
        }
        if ($page < 1) {
            $page = 1;
        }
        $offset = ($page - 1) * $perPage;

        $total = $this->feedbackModel->getFeedbackCount();
        $items = $this->feedbackModel->getFeedbackList($perPage, $offset);
        $totalPages = $perPage > 0 ? (int)ceil($total / $perPage) : 1;

        $data = [
            'feedbacks' => $items,
            'pagination' => [
                'total' => $total,
                'per_page' => $perPage,
                'current_page' => $page,
                'total_pages' => $totalPages,
                'showing_from' => $total > 0 ? $offset + 1 : 0,
                'showing_to' => min($offset + $perPage, $total)
            ]
        ];

        if ($this->request->isAJAX()) {
            $isListUpdate = $this->request->getGet('list_only') === '1';
            if ($isListUpdate) {
                return view('pages/feedback/content', $data);
            }
            return view('pages/feedback/index', $data);
        }

        return view('pages/feedback/index', $data);
    }

    public function view($feedbackId)
    {
        $feedback = $this->feedbackModel->getFeedbackById($feedbackId);
        if (!$feedback) {
            if ($this->request->isAJAX()) {
                return view('pages/errors/404');
            }
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        $comments = $this->feedbackModel->getFeedbackComments($feedbackId);

        $data = [
            'feedback' => $feedback,
            'comments' => $comments
        ];

        if ($this->request->isAJAX()) {
            return view('pages/feedback/view', $data);
        }

        return view('pages/feedback/view', $data);
    }

    public function reply()
    {
        $feedbackId = $this->request->getPost('feedback_id');
        $comment = $this->request->getPost('comment');

        if (empty($feedbackId) || empty($comment)) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Feedback and comment are required.'
            ])->setStatusCode(400);
        }

        $adminUserId = session()->get('user_id');

        $insertId = $this->feedbackModel->addComment($feedbackId, $adminUserId, 'admin', $comment);

        if (!$insertId) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Failed to post reply.'
            ])->setStatusCode(500);
        }

        return $this->response->setJSON([
            'success' => true,
            'message' => 'Reply posted successfully.'
        ]);
    }
}
