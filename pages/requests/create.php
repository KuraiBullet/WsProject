<?php

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/includes/auth.php';
require_login();
require_once dirname(__DIR__, 2) . '/config/database.php';

$errors = [];
$documentTypes = [];
$purpose = '';
$selectedTypeId = 0;
$pageError = null;

try {
    $documentTypes = $pdo->query(
        'SELECT id, name, description, requirements, fee_label, processing_days
         FROM document_types
         WHERE is_active = 1
         ORDER BY name'
    )->fetchAll();
} catch (PDOException $exception) {
    log_exception($exception);
    $pageError = 'Document types could not be loaded. Please try again later.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $pageError === null) {
    $purpose = posted_string('purpose');
    $rawTypeId = $_POST['document_type_id'] ?? null;
    $validatedTypeId = is_string($rawTypeId) ? filter_var($rawTypeId, FILTER_VALIDATE_INT) : false;
    $selectedTypeId = $validatedTypeId !== false && $validatedTypeId > 0 ? $validatedTypeId : 0;

    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Your form session expired. Please try again.';
    }
    if (!in_array($selectedTypeId, array_column($documentTypes, 'id'), false)) {
        $errors[] = 'Choose a valid document type.';
    }
    if ($purpose === '' || text_length($purpose) > 500) {
        $errors[] = 'Enter a purpose using no more than 500 characters.';
    }

    if ($errors === []) {
        try {
            $requestCode = 'BRY-' . date('ymd') . '-' . strtoupper(bin2hex(random_bytes(4)));
            $statement = $pdo->prepare(
                'INSERT INTO document_requests
                    (request_code, resident_user_id, document_type_id, purpose)
                 VALUES
                    (:request_code, :resident_user_id, :document_type_id, :purpose)'
            );
            $statement->execute([
                'request_code' => $requestCode,
                'resident_user_id' => current_user()['id'],
                'document_type_id' => $selectedTypeId,
                'purpose' => $purpose,
            ]);

            set_flash('success', 'Your document request was submitted. Reference: ' . $requestCode);
            redirect('pages/requests/index.php');
        } catch (PDOException $exception) {
            log_exception($exception);
            $errors[] = 'We could not submit your request. Please try again later.';
        }
    }
}

$pageTitle = 'Request a document';
require dirname(__DIR__, 2) . '/includes/header.php';
?>
<section class="page-heading">
    <p class="eyebrow">Barangay services</p>
    <h1>Request a document</h1>
    <p class="muted">Choose a document and tell us what you need it for.</p>
</section>

<?php if ($pageError !== null): ?>
    <div class="alert alert-error" role="alert"><?= e($pageError) ?></div>
<?php elseif ($documentTypes === []): ?>
    <div class="empty-state">
        <h3>No documents are available</h3>
        <p>Please contact the barangay office for assistance.</p>
    </div>
<?php else: ?>
    <?php if ($errors !== []): ?>
        <div class="alert alert-error" role="alert">
            <p>Please check the following:</p>
            <ul><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul>
        </div>
    <?php endif; ?>
    <section class="content-card">
        <form method="post" action="<?= e(app_url('pages/requests/create.php')) ?>">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <label for="document_type_id">Document type</label>
            <select id="document_type_id" name="document_type_id" aria-controls="document-guide-panels" required>
                <option value="">Select a document</option>
                <?php foreach ($documentTypes as $type): ?>
                    <option value="<?= e($type['id']) ?>"
                        <?= (int) $type['id'] === $selectedTypeId ? 'selected' : '' ?>>
                        <?= e($type['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <p id="document-guide-empty" class="document-guide-empty" <?= $selectedTypeId > 0 ? 'hidden' : '' ?>>
                Choose a document to see its common uses, requirements, and estimated fee.
            </p>
            <section id="document-guide-panels" class="document-guide" aria-label="Selected document information" aria-live="polite">
                <?php foreach ($documentTypes as $type): ?>
                    <article class="document-guide-card" data-document-type="<?= e($type['id']) ?>"
                        <?= (int) $type['id'] === $selectedTypeId ? '' : 'hidden' ?>>
                        <div class="document-guide-heading">
                            <div class="document-guide-title">
                                <p class="document-guide-kicker">Selected document</p>
                                <h2><?= e($type['name']) ?></h2>
                            </div>
                            <div class="document-fee">
                                <span>Estimated fee</span>
                                <strong><?= e($type['fee_label']) ?></strong>
                            </div>
                        </div>
                        <h3>Common uses</h3>
                        <p><?= e($type['description']) ?></p>
                        <h3>Standard requirements</h3>
                        <ul>
                            <?php foreach (explode("\n", (string) $type['requirements']) as $requirement): ?>
                                <?php if (trim($requirement) !== ''): ?>
                                    <li><?= e(trim($requirement)) ?></li>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </ul>
                        <p class="muted document-guide-note">Fees and requirements are estimates and may vary by barangay and purpose. Please confirm details with the barangay office before applying.</p>
                    </article>
                <?php endforeach; ?>
            </section>

            <label for="purpose">Purpose of request</label>
            <textarea id="purpose" name="purpose" maxlength="500" required><?= e($purpose) ?></textarea>
            <p class="muted">Processing time varies by document. The office will update your request status here.</p>
            <button type="submit" class="button button-primary">Submit request</button>
        </form>
    </section>
    <script>
        const documentTypeSelect = document.getElementById('document_type_id');
        const documentGuidePanels = document.querySelectorAll('.document-guide-card[data-document-type]');
        const documentGuideEmpty = document.getElementById('document-guide-empty');

        function updateDocumentGuide() {
            const selectedTypeId = documentTypeSelect.value;
            documentGuidePanels.forEach((panel) => {
                panel.hidden = panel.dataset.documentType !== selectedTypeId;
            });
            documentGuideEmpty.hidden = selectedTypeId !== '';
        }

        documentTypeSelect.addEventListener('change', updateDocumentGuide);
        updateDocumentGuide();
    </script>
<?php endif; ?>
<?php require dirname(__DIR__, 2) . '/includes/footer.php'; ?>