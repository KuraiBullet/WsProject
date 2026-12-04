<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';
require_login();
require_once dirname(__DIR__) . '/config/database.php';

$user = current_user();
$stats = null;
$announcements = [];
$dashboardError = null;
$flash = get_flash();

try {
    if ($user['role'] === 'resident') {
        $statsStatement = $pdo->prepare(
            "SELECT COUNT(*) AS total_requests,
                    SUM(CASE WHEN status NOT IN ('released', 'rejected') THEN 1 ELSE 0 END) AS open_requests
             FROM document_requests
             WHERE resident_user_id = :user_id"
        );
        $statsStatement->execute(['user_id' => $user['id']]);
    } else {
        $statsStatement = $pdo->query(
            "SELECT COUNT(*) AS total_requests,
                    SUM(CASE WHEN status NOT IN ('released', 'rejected') THEN 1 ELSE 0 END) AS open_requests
             FROM document_requests"
        );
    }

    $stats = $statsStatement->fetch();

    $announcementStatement = $pdo->query(
        'SELECT announcements.title, announcements.body, announcements.published_at,
                users.full_name AS author_name
         FROM announcements
         LEFT JOIN users ON users.id = announcements.author_id
         WHERE announcements.is_published = 1
         ORDER BY announcements.published_at DESC, announcements.created_at DESC
         LIMIT 5'
    );
    $announcements = $announcementStatement->fetchAll();
} catch (PDOException $exception) {
    log_exception($exception);
    $dashboardError = 'We could not load your dashboard right now. Please refresh the page later.';
}

$pageTitle = 'Dashboard';
require dirname(__DIR__) . '/includes/header.php';
?>
<section class="dashboard-welcome">
    <p class="eyebrow">Barangay community portal</p>
    <h1>Welcome, <?= e($user['full_name']) ?></h1>
    <p><?= $user['role'] === 'resident'
        ? 'Choose an option below to request a document, track a request, or contact the office.'
        : 'Choose an option below to review requests, update document information, or share an announcement.' ?></p>
</section>

<?php if ($flash !== null): ?>
    <div class="alert <?= e($flash['type'] === 'success' ? 'alert-success' : 'alert-error') ?>"
         role="status"><?= e($flash['message']) ?></div>
<?php endif; ?>

<?php if ($dashboardError !== null): ?>
    <div class="alert alert-error" role="alert"><?= e($dashboardError) ?></div>
<?php else: ?>
    <section class="dashboard-actions" aria-labelledby="dashboard-actions-title">
        <div class="dashboard-actions-heading">
            <h2 id="dashboard-actions-title"><?= $user['role'] === 'resident' ? 'What would you like to do?' : 'Official tools' ?></h2>
            <p class="muted">Select an option to continue.</p>
        </div>
    <?php if ($user['role'] === 'resident'): ?>
        <section class="quick-links" aria-label="Quick actions">
            <a class="quick-link quick-link-featured" href="<?= e(app_url('pages/requests/create.php')) ?>">
                <strong>Request a document</strong><span>Apply for a barangay document</span>
            </a>
            <a class="quick-link" href="<?= e(app_url('pages/requests/index.php')) ?>">
                <strong>Track a request</strong><span>Check your document status</span>
            </a>
            <a class="quick-link" href="<?= e(app_url('pages/questions/create.php')) ?>">
                <strong>Ask a question</strong><span>Contact the barangay office</span>
            </a>
        </section>
    <?php else: ?>
        <section class="quick-links" aria-label="Official tools">
            <a class="quick-link quick-link-featured" href="<?= e(app_url('pages/requests/index.php?scope=all')) ?>">
                <strong>Document inbox</strong><span>Review resident requests</span>
            </a>
            <a class="quick-link" href="<?= e(app_url('pages/questions/index.php?scope=all')) ?>">
                <strong>Question inbox</strong><span>Reply to resident questions</span>
            </a>
            <a class="quick-link" href="<?= e(app_url('pages/document-types/index.php')) ?>">
                <strong>Manage documents</strong><span>Update resident instructions and fee estimates</span>
            </a>
            <a class="quick-link" href="<?= e(app_url('pages/announcements/create.php')) ?>">
                <strong>Post an announcement</strong><span>Share an update with residents</span>
            </a>
        </section>
    <?php endif; ?>
    </section>
    <section class="stats-grid" aria-label="Document request summary">
        <article class="stat-card">
            <span class="stat-label"><?= $user['role'] === 'resident' ? 'Your document requests' : 'All document requests' ?></span>
            <strong><?= e($stats['total_requests'] ?? 0) ?></strong>
        </article>
        <article class="stat-card">
            <span class="stat-label">Requests in progress</span>
            <strong><?= e($stats['open_requests'] ?? 0) ?></strong>
        </article>
    </section>

    <section class="content-section">
        <div class="section-heading">
            <div>
                <p class="eyebrow">Community updates</p>
                <h2>Latest announcements</h2>
            </div>
        </div>

        <?php if ($announcements === []): ?>
            <div class="empty-state">
                <h3>No announcements yet</h3>
                <p>Published barangay announcements will appear here.</p>
            </div>
        <?php else: ?>
            <div class="announcement-list">
                <?php foreach ($announcements as $announcement): ?>
                    <article class="announcement-card">
                        <h3><?= e($announcement['title']) ?></h3>
                        <p class="announcement-meta">
                            <?= e($announcement['published_at'] ?: 'Recently published') ?>
                            <?php if ($announcement['author_name'] !== null): ?>
                                · Posted by <?= e($announcement['author_name']) ?>
                            <?php endif; ?>
                        </p>
                        <p class="announcement-body"><?= nl2br(e($announcement['body'])) ?></p>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
<?php endif; ?>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>