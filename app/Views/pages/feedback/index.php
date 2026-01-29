<div class="container-fluid">
    <div class="card mb-4 border-0 shadow-sm">
        <div class="card-body py-4">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">
                <div>
                    <h2 class="mb-2 fw-bold">
                        <i class="fas fa-star me-3 text-primary"></i>Feedback
                    </h2>
                    <p class="mb-0 text-muted">View user feedback and reply as admin</p>
                </div>
            </div>
        </div>
    </div>

    <div id="feedbackContent">
        <?= view('pages/feedback/content', [
            'feedbacks' => $feedbacks ?? [],
            'pagination' => $pagination ?? null
        ]) ?>
    </div>
</div>
