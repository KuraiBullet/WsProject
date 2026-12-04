<?php

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/includes/auth.php';
require_login();
require_once dirname(__DIR__, 2) . '/config/database.php';

$user = current_user();
if ($user['role'] !== 'resident') {
    redirect('pages/requests/index.php?scope=all');
}

$rawId = $_GET['id'] ?? '';
$requestId = is_string($rawId) ? filter_var($rawId, FILTER_VALIDATE_INT) : false;
if ($requestId === false || $requestId < 1) {
    http_response_code(404);
    exit('Request not found.');
}

$request = null;
$pageError = null;
$errors = [];

try {
    $statement = $pdo->prepare(
        "SELECT id, request_code, status FROM document_requests
         WHERE id = :id AND resident_user_id = :resident_user_id AND status = 'submitted'"
    );
    $statement->execute([
        'id' => $requestId,
        'resident_user_id' => $user['id'],
    ]);
    $request = $statement->fetch();
} catch (PDOException $exception) {
    log_exception($exception);
    $pageError = 'The request could not be loaded. Please try again later.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $request !== false && $request !== null && $pageError === null) {
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Your form session expired. Please try again.';
    } else {
        try {
            $delete = $pdo->prepare(
                "DELETE FROM document_requests
                 WHERE id = :id AND resident_user_id = :resident_user_id AND status = 'submitted'"
            );
            $delete->execute([
                'id' => $requestId,
                'resident_user_id' => $user['id'],
            ]);

            if ($delete->rowCount() === 1) {
                set_flash('success', 'Your submitted request was cancelled.');
            } else {
                set_flash('error', 'This request can no longer be cancelled.');
            }
            redirect('pages/requests/index.php');
        } catch (PDOException $exception) {
            log_exception($exception);
            $errors[] = 'The request could not be cancelled. Please try again later.';
        }
    }
}

$pageTitle = 'Cancel document request';
require dirname(__DIR__, 2) . '/includes/header.php';
?>
<section class="page-heading"><h1>Cancel request</h1></section>
<?php if ($pageError !== null): ?>
    <div class="alert alert-error" role="alert"><?= e($pageError) ?></div>
<?php elseif ($request === false || $request === null): ?>
    <div class="empty-state">
        <h3>Request not found or already being processed</h3>
        <p>Only your requests with a submitted status can be cancelled.</p>
    </div>
<?php else: ?>
    <?php if ($errors !== []): ?>
        <div class="alert alert-error" role="alert"><?php foreach ($errors as $error): ?><p><?= e($error) ?></p><?php endforeach; ?></div>
    <?php endif; ?>
    <section class="content-card">
        <p>Are you sure you want to cancel request <strong><?= e($request['request_code']) ?></strong>?</p>
        <form method="post" action="<?= e(app_url('pages/requests/delete.php?id=' . (int) $request['id'])) ?>">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <button type="submit" class="button button-danger">Yes, cancel request</button>
            <a class="button-link button-secondary" href="<?= e(app_url('pages/requests/index.php')) ?>">Keep request</a>
        </form>
    </section>
<?php endif; ?>
<?php require dirname(__DIR__, 2) . '/includes/footer.php'; ?>