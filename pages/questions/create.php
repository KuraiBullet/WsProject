<?php

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/includes/auth.php';
require_login();
require_once dirname(__DIR__, 2) . '/config/database.php';

$errors = [];
$subject = '';
$message = '';
$priority = 'routine';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $subject = posted_string('subject');
    $message = posted_string('message');
    $priority = posted_string('priority');

    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Your form session expired. Please try again.';
    }
    if (!in_array($priority, ['routine', 'semi_urgent', 'urgent'], true)) {
        $errors[] = 'Choose a valid priority.';
        $priority = 'routine';
    }
    if ($subject === '' || text_length($subject) > 180) {
        $errors[] = 'Enter a subject using no more than 180 characters.';
    }
    if ($message === '' || text_length($message) > 5000) {
        $errors[] = 'Enter your question using no more than 5,000 characters.';
    }

    if ($errors === []) {
        try {
            $statement = $pdo->prepare(
                'INSERT INTO resident_questions (resident_user_id, subject, message, priority)
                 VALUES (:resident_user_id, :subject, :message, :priority)'
            );
            $statement->execute([
                'resident_user_id' => current_user()['id'],
                'subject' => $subject,
                'message' => $message,
                'priority' => $priority,
            ]);
            set_flash('success', 'Your question was sent to the barangay office.');
            redirect('pages/questions/index.php');
        } catch (PDOException $exception) {
            log_exception($exception);
            $errors[] = 'We could not send your question right now. Please try again later.';
        }
    }
}

$pageTitle = 'Ask a question';
require dirname(__DIR__, 2) . '/includes/header.php';
?>
<section class="page-heading">
    <p class="eyebrow">Community support</p>
    <h1>Ask the barangay office</h1>
    <p class="muted">Send a question and check this page later for the official response.</p>
</section>
<?php if ($errors !== []): ?>
    <div class="alert alert-error" role="alert">
        <p>Please check the following:</p>
        <ul><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul>
    </div>
<?php endif; ?>
<section class="content-card">
    <form method="post" action="<?= e(app_url('pages/questions/create.php')) ?>">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <label for="subject">Subject</label>
        <input id="subject" name="subject" type="text" maxlength="180" value="<?= e($subject) ?>" required>
        <label for="priority">How soon do you need a response?</label>
        <select id="priority" name="priority" required>
            <option value="routine" <?= $priority === 'routine' ? 'selected' : '' ?>>Routine — no immediate deadline</option>
            <option value="semi_urgent" <?= $priority === 'semi_urgent' ? 'selected' : '' ?>>Semi-urgent — needed soon</option>
            <option value="urgent" <?= $priority === 'urgent' ? 'selected' : '' ?>>Urgent — time-sensitive</option>
        </select>
        <p class="muted">Priority helps the office organize replies; it does not guarantee an immediate response.</p>
        <label for="message">Your question</label>
        <textarea id="message" name="message" maxlength="5000" required><?= e($message) ?></textarea>
        <button type="submit" class="button button-primary">Send question</button>
    </form>
</section>
<?php require dirname(__DIR__, 2) . '/includes/footer.php'; ?>
