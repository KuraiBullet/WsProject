<?php

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/includes/auth.php';
require_role(['staff', 'admin']);
require_once dirname(__DIR__, 2) . '/config/database.php';

$documentTypes = [];
$pageError = null;
$flash = get_flash();

try {
    $documentTypes = $pdo->query(
        'SELECT id, name, description, fee_label, is_active
         FROM document_types
         ORDER BY name'
    )->fetchAll();
} catch (PDOException $exception) {
    log_exception($exception);
    $pageError = 'Document information could not be loaded. Please try again later.';
}

$pageTitle = 'Manage documents';
require dirname(__DIR__, 2) . '/includes/header.php';
?>
<section class="page-heading">
    <p class="eyebrow">Official workspace</p>
    <h1>Manage document information</h1>
    <p class="muted">Keep resident-facing uses, requirements, and fee estimates up to date.</p>
</section>
<?php if ($flash !== null): ?>
    <div class="alert <?= e($flash['type'] === 'success' ? 'alert-success' : 'alert-error') ?>"
         role="status"><?= e($flash['message']) ?></div>
<?php endif; ?>
<?php if ($pageError !== null): ?>
    <div class="alert alert-error" role="alert"><?= e($pageError) ?></div>
<?php elseif ($documentTypes === []): ?>
    <div class="empty-state"><h3>No document types found</h3></div>
<?php else: ?>
    <section class="document-manage-list" aria-label="Document types">
        <?php foreach ($documentTypes as $type): ?>
            <article class="document-manage-card">
                <div class="document-manage-heading">
                    <div>
                        <p class="document-guide-kicker">Barangay document</p>
                        <h2><?= e($type['name']) ?></h2>
                    </div>
                    <span class="status-badge"><?= (int) $type['is_active'] === 1 ? 'Available to residents' : 'Unavailable' ?></span>
                </div>
                <p class="document-manage-uses"><?= e($type['description']) ?></p>
                <p class="document-manage-fee">
                    <span>Estimated fee</span>
                    <strong><?= e($type['fee_label']) ?></strong>
                </p>
                <a class="button-link" href="<?= e(app_url('pages/document-types/edit.php?id=' . (int) $type['id'])) ?>">Edit requirements and fee</a>
            </article>
        <?php endforeach; ?>
    </section>
<?php endif; ?>
<?php require dirname(__DIR__, 2) . '/includes/footer.php'; ?>
