<?php

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/includes/auth.php';
require_role(['staff', 'admin']);
require_once dirname(__DIR__, 2) . '/config/database.php';

$rawId = $_GET['id'] ?? '';
$requestId = is_string($rawId) ? filter_var($rawId, FILTER_VALIDATE_INT) : false;
if ($requestId === false || $requestId < 1) {
    http_response_code(404);
    exit('Request not found.');
}

$statuses = ['submitted', 'under_review', 'approved', 'rejected', 'ready_for_release', 'released'];
$errors = [];
$request = null;
$pageError = null;
$selectedStatus = '';
$reviewNote = '';

try {
    $statement = $pdo->prepare(
        'SELECT requests.id, requests.request_code, requests.purpose, requests.status,
                requests.review_note, requests.created_at, users.full_name AS resident_name,
                types.name AS document_name
         FROM document_requests AS requests
         INNER JOIN users ON users.id = requests.resident_user_id
         INNER JOIN document_types AS types ON types.id = requests.document_type_id
         WHERE requests.id = :id'
    );
    $statement->execute(['id' => $requestId]);
    $request = $statement->fetch();
} catch (PDOException $exception) {
    log_exception($exception);
    $pageError = 'The request could not be loaded. Please try again later.';
}

if ($request === false) {
    http_response_code(404);
    $request = null;
} elseif ($request !== null) {
    $selectedStatus = $request['status'];
    $reviewNote = $request['review_note'] ?? '';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $request !== null && $pageError === null) {
    $selectedStatus = posted_string('status');
    $reviewNote = posted_string('review_note');

    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Your form session expired. Please try again.';
    }
    if (!in_array($selectedStatus, $statuses, true)) {
        $errors[] = 'Choose a valid request status.';
    }
    if (text_length($reviewNote) > 2000) {
        $errors[] = 'The office note must be 2,000 characters or fewer.';
    }

    if ($errors === []) {
        try {
            $update = $pdo->prepare(
                'UPDATE document_requests
                 SET status = :status, review_note = :review_note,
                     reviewed_by = :reviewed_by, reviewed_at = NOW()
                 WHERE id = :id'
            );
            $update->execute([
                'status' => $selectedStatus,
                'review_note' => $reviewNote !== '' ? $reviewNote : null,
                'reviewed_by' => current_user()['id'],
                'id' => $requestId,
            ]);
            set_flash('success', 'Request status updated.');
            redirect('pages/requests/index.php?scope=all');
        } catch (PDOException $exception) {
            log_exception($exception);
            $errors[] = 'The request could not be updated. Please try again later.';
        }
    }
}

$pageTitle = 'Review document request';
require dirname(__DIR__, 2) . '/includes/header.php';
?>
<section class="page-heading">
    <p class="eyebrow">Official workspace</p>
    <h1>Review request</h1>
</section>
<?php if ($pageError !== null): ?>
    <div class="alert alert-error" role="alert"><?= e($pageError) ?></div>
<?php elseif ($request === null): ?>
    <div class="empty-state"><h3>Request not found</h3><p>This request may have been removed.</p></div>
<?php else: ?>
    <?php if ($errors !== []): ?>
        <div class="alert alert-error" role="alert"><?php foreach ($errors as $error): ?><p><?= e($error) ?></p><?php endforeach; ?></div>
    <?php endif; ?>
    <section class="content-card">
        <p><strong>Reference:</strong> <?= e($request['request_code']) ?></p>
        <p><strong>Resident:</strong> <?= e($request['resident_name']) ?></p>
        <p><strong>Document:</strong> <?= e($request['document_name']) ?></p>
        <p><strong>Purpose:</strong></p>
        <div class="message-block"><?= e($request['purpose']) ?></div>
        <form method="post" action="<?= e(app_url('pages/requests/update_status.php?id=' . (int) $request['id'])) ?>">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <label for="status">Update status</label>
            <select id="status" name="status" required>
                <?php foreach ($statuses as $option): ?>
                    <option value="<?= e($option) ?>" <?= $selectedStatus === $option ? 'selected' : '' ?>>
                        <?= e(ucwords(str_replace('_', ' ', $option))) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <label for="review_note">Note for resident (optional)</label>
            <textarea id="review_note" name="review_note" maxlength="2000"><?= e($reviewNote) ?></textarea>
            <button type="submit" class="button button-primary">Save status</button>
        </form>
    </section>
<?php endif; ?>
<?php require dirname(__DIR__, 2) . '/includes/footer.php'; ?>