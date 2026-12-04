<?php

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/includes/auth.php';
require_role(['staff', 'admin']);
require_once dirname(__DIR__, 2) . '/config/database.php';

$errors = [];
$title = '';
$body = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = posted_string('title');
    $body = posted_string('body');

    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Your form session expired. Please try again.';
    }
    if ($title === '' || text_length($title) > 200) {
        $errors[] = 'Enter a title using no more than 200 characters.';
    }
    if ($body === '' || text_length($body) > 10000) {
        $errors[] = 'Enter announcement details using no more than 10,000 characters.';
    }

    if ($errors === []) {
        try {
            $statement = $pdo->prepare(
                'INSERT INTO announcements (title, body, author_id, is_published, published_at)
                 VALUES (:title, :body, :author_id, 1, NOW())'
            );
            $statement->execute([
                'title' => $title,
                'body' => $body,
                'author_id' => current_user()['id'],
            ]);
            set_flash('success', 'Your announcement has been published.');
            redirect('pages/dashboard.php');
        } catch (PDOException $exception) {
            log_exception($exception);
            $errors[] = 'The announcement could not be published. Please try again later.';
        }
    }
}

$pageTitle = 'Post an announcement';
require dirname(__DIR__, 2) . '/includes/header.php';
?>
<section class="page-heading">
    <p class="eyebrow">Official workspace</p>
    <h1>Post an announcement</h1>
    <p class="muted">Published announcements are visible to residents on their dashboard.</p>
</section>
<?php if ($errors !== []): ?>
    <div class="alert alert-error" role="alert">
        <p>Please check the following:</p>
        <ul><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul>
    </div>
<?php endif; ?>
<section class="content-card">
    <form method="post" action="<?= e(app_url('pages/announcements/create.php')) ?>">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <label for="title">Announcement title</label>
        <input id="title" name="title" type="text" maxlength="200" value="<?= e($title) ?>" required>
        <label for="body">Announcement details</label>
        <textarea id="body" name="body" maxlength="10000" required><?= e($body) ?></textarea>
        <button type="submit" class="button button-primary">Publish announcement</button>
    </form>
</section>
<?php require dirname(__DIR__, 2) . '/includes/footer.php'; ?>
