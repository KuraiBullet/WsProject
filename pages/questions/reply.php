<?php

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/includes/auth.php';
require_role(['staff', 'admin']);
require_once dirname(__DIR__, 2) . '/config/database.php';

$rawId = $_GET['id'] ?? '';
$questionId = is_string($rawId) ? filter_var($rawId, FILTER_VALIDATE_INT) : false;
if ($questionId === false || $questionId < 1) {
    http_response_code(404);
    exit('Question not found.');
}

$question = null;
$pageError = null;
$errors = [];
$reply = '';
$newStatus = 'answered';

try {
    $statement = $pdo->prepare(
        'SELECT questions.id, questions.subject, questions.message, questions.status,
                questions.staff_reply, residents.full_name AS resident_name
         FROM resident_questions AS questions
         INNER JOIN users AS residents ON residents.id = questions.resident_user_id
         WHERE questions.id = :id'
    );
    $statement->execute(['id' => $questionId]);
    $question = $statement->fetch();
} catch (PDOException $exception) {
    log_exception($exception);
    $pageError = 'The question could not be loaded. Please try again later.';
}

if ($question === false) {
    http_response_code(404);
    $question = null;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $question !== null && $pageError === null) {
    $reply = posted_string('staff_reply');
    $newStatus = posted_string('status');

    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Your form session expired. Please try again.';
    }
    if ($reply === '' || text_length($reply) > 5000) {
        $errors[] = 'Enter a response using no more than 5,000 characters.';
    }
    if (!in_array($newStatus, ['answered', 'closed'], true)) {
        $errors[] = 'Choose a valid question status.';
    }

    if ($errors === []) {
        try {
            $update = $pdo->prepare(
                'UPDATE resident_questions
                 SET staff_reply = :staff_reply, status = :status,
                     replied_by = :replied_by, replied_at = NOW()
                 WHERE id = :id'
            );
            $update->execute([
                'staff_reply' => $reply,
                'status' => $newStatus,
                'replied_by' => current_user()['id'],
                'id' => $questionId,
            ]);
            set_flash('success', 'Your response was sent to the resident.');
            redirect('pages/questions/index.php?scope=all');
        } catch (PDOException $exception) {
            log_exception($exception);
            $errors[] = 'The response could not be saved. Please try again later.';
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' && $question !== null) {
    $reply = $question['staff_reply'] ?? '';
    $newStatus = in_array($question['status'], ['answered', 'closed'], true)
        ? $question['status']
        : 'answered';
}

$pageTitle = 'Reply to resident question';
require dirname(__DIR__, 2) . '/includes/header.php';
?>
<section class="page-heading">
    <p class="eyebrow">Official workspace</p>
    <h1>Reply to question</h1>
</section>
<?php if ($pageError !== null): ?>
    <div class="alert alert-error" role="alert"><?= e($pageError) ?></div>
<?php elseif ($question === null): ?>
    <div class="empty-state"><h3>Question not found</h3><p>This question may have been removed.</p></div>
<?php else: ?>
    <?php if ($errors !== []): ?>
        <div class="alert alert-error" role="alert"><?php foreach ($errors as $error): ?><p><?= e($error) ?></p><?php endforeach; ?></div>
    <?php endif; ?>
    <section class="content-card">
        <p><strong>From:</strong> <?= e($question['resident_name']) ?></p>
        <h2><?= e($question['subject']) ?></h2>
        <div class="message-block"><?= e($question['message']) ?></div>
        <form method="post" action="<?= e(app_url('pages/questions/reply.php?id=' . (int) $question['id'])) ?>">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <label for="staff_reply">Official response</label>
            <textarea id="staff_reply" name="staff_reply" maxlength="5000" required><?= e($reply) ?></textarea>
            <label for="status">Question status</label>
            <select id="status" name="status" required>
                <option value="answered" <?= $newStatus === 'answered' ? 'selected' : '' ?>>Answered</option>
                <option value="closed" <?= $newStatus === 'closed' ? 'selected' : '' ?>>Closed</option>
            </select>
            <button type="submit" class="button button-primary">Send response</button>
        </form>
    </section>
<?php endif; ?>
<?php require dirname(__DIR__, 2) . '/includes/footer.php'; ?>
