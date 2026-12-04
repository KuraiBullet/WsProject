<?php

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/includes/auth.php';
require_role(['staff', 'admin']);
require_once dirname(__DIR__, 2) . '/config/database.php';

$rawId = $_GET['id'] ?? '';
$documentTypeId = is_string($rawId) ? filter_var($rawId, FILTER_VALIDATE_INT) : false;
$errors = [];
$documentType = null;
$pageError = null;

if ($documentTypeId === false || $documentTypeId < 1) {
    http_response_code(404);
    $pageError = 'Document type not found.';
} else {
    try {
        $statement = $pdo->prepare(
            'SELECT id, name, description, requirements, fee_label
             FROM document_types
             WHERE id = :id'
        );
        $statement->execute(['id' => $documentTypeId]);
        $documentType = $statement->fetch();
        if ($documentType === false) {
            http_response_code(404);
            $documentType = null;
            $pageError = 'Document type not found.';
        }
    } catch (PDOException $exception) {
        log_exception($exception);
        $pageError = 'Document information could not be loaded. Please try again later.';
    }
}

$description = $documentType['description'] ?? '';
$requirements = $documentType['requirements'] ?? '';
$feeLabel = $documentType['fee_label'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $documentType !== null && $pageError === null) {
    $description = posted_string('description');
    $requirements = posted_string('requirements');
    $feeLabel = posted_string('fee_label');

    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Your form session expired. Please try again.';
    }
    if ($description === '' || text_length($description) > 500) {
        $errors[] = 'Enter common uses using no more than 500 characters.';
    }
    if ($requirements === '' || text_length($requirements) > 3000) {
        $errors[] = 'Enter standard requirements using no more than 3,000 characters.';
    }
    if ($feeLabel === '' || text_length($feeLabel) > 120) {
        $errors[] = 'Enter an estimated fee using no more than 120 characters.';
    }

    if ($errors === []) {
        try {
            $update = $pdo->prepare(
                'UPDATE document_types
                 SET description = :description, requirements = :requirements, fee_label = :fee_label
                 WHERE id = :id'
            );
            $update->execute([
                'description' => $description,
                'requirements' => $requirements,
                'fee_label' => $feeLabel,
                'id' => $documentTypeId,
            ]);
            set_flash('success', 'Document information updated.');
            redirect('pages/document-types/index.php');
        } catch (PDOException $exception) {
            log_exception($exception);
            $errors[] = 'Document information could not be saved. Please try again later.';
        }
    }
}

$pageTitle = 'Edit document information';
require dirname(__DIR__, 2) . '/includes/header.php';
?>
<section class="page-heading">
    <p class="eyebrow">Official workspace</p>
    <h1>Edit document information</h1>
    <?php if ($documentType !== null): ?><p class="muted"><?= e($documentType['name']) ?></p><?php endif; ?>
</section>
<?php if ($pageError !== null): ?>
    <div class="alert alert-error" role="alert"><?= e($pageError) ?></div>
<?php elseif ($documentType !== null): ?>
    <?php if ($errors !== []): ?>
        <div class="alert alert-error" role="alert">
            <p>Please check the following:</p>
            <ul><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul>
        </div>
    <?php endif; ?>
    <section class="content-card">
        <form method="post" action="<?= e(app_url('pages/document-types/edit.php?id=' . (int) $documentType['id'])) ?>">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <label for="description">Common uses</label>
            <textarea id="description" name="description" maxlength="500" required><?= e($description) ?></textarea>

            <label for="requirements">Standard requirements</label>
            <textarea id="requirements" name="requirements" maxlength="3000" required><?= e($requirements) ?></textarea>
            <p class="muted">Put each requirement on a separate line; residents will see them as a checklist.</p>

            <label for="fee_label">Estimated fee</label>
            <input id="fee_label" name="fee_label" type="text" maxlength="120" value="<?= e($feeLabel) ?>"
                   placeholder="For example: ₱20–₱100 or Free (₱0)" required>
            <p class="muted">Use a range or a free-text estimate as needed. Residents will be told that fees may vary.</p>

            <div class="form-actions">
                <button type="submit" class="button button-primary">Save document information</button>
                <a class="button-link button-secondary" href="<?= e(app_url('pages/document-types/index.php')) ?>">Cancel</a>
            </div>
        </form>
    </section>
<?php endif; ?>
<?php require dirname(__DIR__, 2) . '/includes/footer.php'; ?>
