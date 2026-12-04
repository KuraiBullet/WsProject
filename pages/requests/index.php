<?php

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/includes/auth.php';
require_login();
require_once dirname(__DIR__, 2) . '/config/database.php';

$user = current_user();
$isOfficial = in_array($user['role'], ['staff', 'admin'], true);
$search = isset($_GET['q']) && is_string($_GET['q']) ? trim($_GET['q']) : '';
$status = isset($_GET['status']) && is_string($_GET['status']) ? $_GET['status'] : '';
$rawTypeId = $_GET['document_type_id'] ?? '';
$validatedTypeId = is_string($rawTypeId) && $rawTypeId !== ''
    ? filter_var($rawTypeId, FILTER_VALIDATE_INT)
    : 0;
$documentTypeId = $validatedTypeId !== false && $validatedTypeId > 0 ? $validatedTypeId : 0;
$rawPage = $_GET['page'] ?? '1';
$validatedPage = is_string($rawPage) ? filter_var($rawPage, FILTER_VALIDATE_INT) : false;
$page = $validatedPage !== false && $validatedPage > 0 ? $validatedPage : 1;
$pageSize = 50;
$allowedStatuses = ['submitted', 'under_review', 'approved', 'rejected', 'ready_for_release', 'released'];
$errors = [];
$requests = [];
$documentTypes = [];
$totalRequests = 0;
$pageCount = 1;
$pageError = null;
$flash = get_flash();

if ($status !== '' && !in_array($status, $allowedStatuses, true)) {
    $errors[] = 'The selected status filter is invalid.';
    $status = '';
}
if (text_length($search) > 100) {
    $errors[] = 'Search text must be 100 characters or fewer.';
    $search = '';
}
if ($validatedTypeId === false || ($rawTypeId !== '' && $documentTypeId === 0)) {
    $errors[] = 'The selected document filter is invalid.';
    $documentTypeId = 0;
}
if ($validatedPage === false || $validatedPage < 1) {
    $errors[] = 'The selected page is invalid.';
    $page = 1;
}

try {
    $documentTypes = $pdo->query(
        'SELECT id, name FROM document_types ORDER BY name'
    )->fetchAll();
    if ($documentTypeId > 0 && !in_array($documentTypeId, array_map('intval', array_column($documentTypes, 'id')), true)) {
        $errors[] = 'The selected document filter is invalid.';
        $documentTypeId = 0;
    }

    $where = [];
    $parameters = [];
    if (!$isOfficial) {
        $where[] = 'requests.resident_user_id = :resident_user_id';
        $parameters['resident_user_id'] = $user['id'];
    }
    if ($status !== '') {
        $where[] = 'requests.status = :status';
        $parameters['status'] = $status;
    }
    if ($documentTypeId > 0) {
        $where[] = 'requests.document_type_id = :document_type_id';
        $parameters['document_type_id'] = $documentTypeId;
    }
    if ($search !== '') {
        $where[] = '(requests.request_code LIKE :request_code OR types.name LIKE :document_name OR requests.purpose LIKE :purpose)';
        $parameters['request_code'] = '%' . $search . '%';
        $parameters['document_name'] = '%' . $search . '%';
        $parameters['purpose'] = '%' . $search . '%';
        if ($isOfficial) {
            $where[count($where) - 1] .= ' OR users.full_name LIKE :resident_name';
            $parameters['resident_name'] = '%' . $search . '%';
            $where[count($where) - 1] = '(' . $where[count($where) - 1] . ')';
        }
    }

    $fromSql = ' FROM document_requests AS requests
                 INNER JOIN document_types AS types ON types.id = requests.document_type_id
                 INNER JOIN users ON users.id = requests.resident_user_id';
    $whereSql = $where !== [] ? ' WHERE ' . implode(' AND ', $where) : '';
    $countStatement = $pdo->prepare('SELECT COUNT(*)' . $fromSql . $whereSql);
    $countStatement->execute($parameters);
    $totalRequests = (int) $countStatement->fetchColumn();
    $pageCount = max(1, (int) ceil($totalRequests / $pageSize));
    $page = min($page, $pageCount);

    $sql = 'SELECT requests.id, requests.request_code, requests.purpose, requests.status,
                   requests.review_note, requests.created_at, types.name AS document_name,
                   users.full_name AS resident_name'
        . $fromSql . $whereSql
        . ' ORDER BY requests.created_at DESC, requests.id DESC LIMIT :limit OFFSET :offset';
    $statement = $pdo->prepare($sql);
    foreach ($parameters as $name => $value) {
        $statement->bindValue(':' . $name, $value);
    }
    $statement->bindValue(':limit', $pageSize, PDO::PARAM_INT);
    $statement->bindValue(':offset', ($page - 1) * $pageSize, PDO::PARAM_INT);
    $statement->execute();
    $requests = $statement->fetchAll();
} catch (PDOException $exception) {
    log_exception($exception);
    $pageError = 'Document requests could not be loaded. Please try again later.';
}

$pageTitle = $isOfficial ? 'Document inbox' : 'My document requests';
require dirname(__DIR__, 2) . '/includes/header.php';
?>
<section class="page-heading">
    <p class="eyebrow"><?= $isOfficial ? 'Official workspace' : 'Barangay services' ?></p>
    <h1><?= e($pageTitle) ?></h1>
    <p class="muted"><?= $isOfficial ? 'Review requests submitted by barangay residents.' : 'Track each request and its latest status.' ?></p>
</section>

<?php if ($flash !== null): ?>
    <div class="alert <?= e($flash['type'] === 'success' ? 'alert-success' : 'alert-error') ?>"
         role="status"><?= e($flash['message']) ?></div>
<?php endif; ?>
<?php if ($errors !== []): ?>
    <div class="alert alert-error" role="alert"><?php foreach ($errors as $error): ?><p><?= e($error) ?></p><?php endforeach; ?></div>
<?php endif; ?>
<?php if ($pageError !== null): ?>
    <div class="alert alert-error" role="alert"><?= e($pageError) ?></div>
<?php else: ?>
    <?php if (!$isOfficial): ?>
        <p><a class="button-link" href="<?= e(app_url('pages/requests/create.php')) ?>">Start a document request</a></p>
    <?php endif; ?>
    <section class="content-card">
        <form method="get" action="<?= e(app_url('pages/requests/index.php')) ?>" class="filter-form">
            <?php if ($isOfficial): ?><input type="hidden" name="scope" value="all"><?php endif; ?>
            <div class="filter-field">
                <label for="q">Search <?= $isOfficial ? 'reference, document, resident, or purpose' : 'reference, document, or purpose' ?></label>
                <input id="q" type="search" name="q" maxlength="100" value="<?= e($search) ?>">
            </div>
            <div class="filter-field">
                <label for="status">Status</label>
                <select id="status" name="status">
                    <option value="">All statuses</option>
                    <?php foreach ($allowedStatuses as $option): ?>
                        <option value="<?= e($option) ?>" <?= $status === $option ? 'selected' : '' ?>>
                            <?= e(ucwords(str_replace('_', ' ', $option))) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="filter-field">
                <label for="document_type_id">Document</label>
                <select id="document_type_id" name="document_type_id">
                    <option value="">All documents</option>
                    <?php foreach ($documentTypes as $type): ?>
                        <option value="<?= e($type['id']) ?>" <?= (int) $type['id'] === $documentTypeId ? 'selected' : '' ?>>
                            <?= e($type['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <button class="button button-primary button-small" type="submit">Filter</button>
        </form>
    </section>

    <p class="muted result-count">
        Showing <?= e($requests === [] ? 0 : (($page - 1) * $pageSize) + 1) ?>–<?= e(min($page * $pageSize, $totalRequests)) ?>
        of <?= e($totalRequests) ?> requests
    </p>
    <?php if ($requests === []): ?>
        <div class="empty-state">
            <h3>No document requests found</h3>
            <p><?= $isOfficial ? 'New resident requests will appear here.' : 'Your submitted requests will appear here.' ?></p>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                <tr>
                    <th>Reference</th>
                    <?php if ($isOfficial): ?><th>Resident</th><?php endif; ?>
                    <th>Document</th>
                    <th>Status</th>
                    <th>Submitted</th>
                    <th>Details</th>
                    <th>Action</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($requests as $request): ?>
                    <tr>
                        <td><?= e($request['request_code']) ?></td>
                        <?php if ($isOfficial): ?><td><?= e($request['resident_name']) ?></td><?php endif; ?>
                        <td><?= e($request['document_name']) ?></td>
                        <td><span class="status-badge"><?= e(ucwords(str_replace('_', ' ', $request['status']))) ?></span></td>
                        <td><?= e($request['created_at']) ?></td>
                        <td>
                            <div class="message-block"><?= e($request['purpose']) ?></div>
                            <?php if ($request['review_note'] !== null && $request['review_note'] !== ''): ?>
                                <div class="question-reply"><strong>Office note:</strong> <?= e($request['review_note']) ?></div>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($isOfficial): ?>
                                <a class="button-link" href="<?= e(app_url('pages/requests/update_status.php?id=' . (int) $request['id'])) ?>">Review</a>
                            <?php elseif ($request['status'] === 'submitted'): ?>
                                <a class="button-link button-danger" href="<?= e(app_url('pages/requests/delete.php?id=' . (int) $request['id'])) ?>">Cancel</a>
                            <?php else: ?>
                                <span class="muted">—</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
    <?php if ($pageCount > 1): ?>
        <?php
        $pageParameters = [];
        if ($isOfficial) {
            $pageParameters['scope'] = 'all';
        }
        if ($search !== '') {
            $pageParameters['q'] = $search;
        }
        if ($status !== '') {
            $pageParameters['status'] = $status;
        }
        if ($documentTypeId > 0) {
            $pageParameters['document_type_id'] = $documentTypeId;
        }
        $windowStart = max(1, min($page - 2, $pageCount - 4));
        $windowEnd = min($pageCount, $windowStart + 4);
        ?>
        <nav class="pagination" aria-label="Document request pages">
            <?php if ($page > 1): ?>
                <a class="button-link button-secondary" href="<?= e(app_url('pages/requests/index.php?' . http_build_query($pageParameters + ['page' => $page - 1]))) ?>">Previous</a>
            <?php endif; ?>
            <div class="pagination-pages">
                <?php if ($windowStart > 1): ?>
                    <a class="button-link button-secondary pagination-number" href="<?= e(app_url('pages/requests/index.php?' . http_build_query($pageParameters + ['page' => 1]))) ?>">1</a>
                    <?php if ($windowStart > 2): ?><span class="pagination-ellipsis" aria-hidden="true">…</span><?php endif; ?>
                <?php endif; ?>
                <?php for ($pageNumber = $windowStart; $pageNumber <= $windowEnd; $pageNumber++): ?>
                    <a class="button-link <?= $pageNumber === $page ? 'pagination-current' : 'button-secondary' ?>"
                       href="<?= e(app_url('pages/requests/index.php?' . http_build_query($pageParameters + ['page' => $pageNumber]))) ?>"
                       <?= $pageNumber === $page ? 'aria-current="page"' : '' ?>><?= e($pageNumber) ?></a>
                <?php endfor; ?>
                <?php if ($windowEnd < $pageCount): ?>
                    <?php if ($windowEnd < $pageCount - 1): ?><span class="pagination-ellipsis" aria-hidden="true">…</span><?php endif; ?>
                    <a class="button-link button-secondary pagination-number" href="<?= e(app_url('pages/requests/index.php?' . http_build_query($pageParameters + ['page' => $pageCount]))) ?>"><?= e($pageCount) ?></a>
                <?php endif; ?>
            </div>
            <?php if ($page < $pageCount): ?>
                <a class="button-link button-secondary" href="<?= e(app_url('pages/requests/index.php?' . http_build_query($pageParameters + ['page' => $page + 1]))) ?>">Next</a>
            <?php endif; ?>
            <span class="muted pagination-summary">Page <?= e($page) ?> of <?= e($pageCount) ?></span>
        </nav>
    <?php endif; ?>
<?php endif; ?>
<?php require dirname(__DIR__, 2) . '/includes/footer.php'; ?>