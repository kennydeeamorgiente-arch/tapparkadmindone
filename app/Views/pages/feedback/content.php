<div class="card shadow-sm">
    <div class="card-header">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">
            <div>
                <h5 class="mb-0">Feedback List</h5>
                <small class="text-muted">
                    <?php if (!empty($pagination)) : ?>
                        Showing <?= (int)($pagination['showing_from'] ?? 0) ?> to <?= (int)($pagination['showing_to'] ?? 0) ?> of <?= (int)($pagination['total'] ?? 0) ?> entries
                    <?php else : ?>
                        &nbsp;
                    <?php endif; ?>
                </small>
            </div>
        </div>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>User</th>
                        <th>Rating</th>
                        <th>Feedback</th>
                        <th>Subscription</th>
                        <th>Date</th>
                        <th class="text-end">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($feedbacks)) : ?>
                        <tr>
                            <td colspan="7" class="text-center text-muted py-4">No feedback found.</td>
                        </tr>
                    <?php else : ?>
                        <?php foreach ($feedbacks as $item) : ?>
                            <tr>
                                <td>#<?= esc($item['feedback_id']) ?></td>
                                <td>
                                    <div class="fw-semibold">
                                        <?= esc(trim(($item['first_name'] ?? '') . ' ' . ($item['last_name'] ?? ''))) ?>
                                    </div>
                                    <div class="small text-muted"><?= esc($item['email'] ?? '') ?></div>
                                </td>
                                <td>
                                    <span class="badge bg-primary">
                                        <?= esc($item['rating']) ?>/5
                                    </span>
                                </td>
                                <td style="max-width: 420px;">
                                    <div class="text-truncate" title="<?= esc($item['content'] ?? '') ?>">
                                        <?= esc($item['content'] ?? '') ?>
                                    </div>
                                </td>
                                <td>
                                    <span class="badge bg-secondary">
                                        #<?= esc($item['subscription_id']) ?>
                                    </span>
                                    <?php if (!empty($item['subscription_status'])) : ?>
                                        <div class="small text-muted"><?= esc($item['subscription_status']) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="small">
                                        <?= esc($item['created_at']) ?>
                                    </div>
                                </td>
                                <td class="text-end">
                                    <button
                                        type="button"
                                        class="btn btn-sm btn-outline-primary"
                                        onclick="loadPage('feedback/view/<?= esc($item['feedback_id']) ?>', 'Feedback')">
                                        View
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
