<?php

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/includes/auth.php';
require_login();
require_once dirname(__DIR__, 2) . '/config/database.php';

$user = current_user();
$isOfficial = in_array($user['role'], ['staff', 'admin'], true);
$search = isset($_GET['q']) && is_string($_GET['q']) ? trim($_GET['q']) : '';
$status = isset($_GET['status']) && is_string($_GET['status']) ? $_GET['status'] : '';
$priority = isset($_GET['priority']) && is_string($_GET['priority']) ? $_GET['priority'] : '';
$rawPage = $_GET['page'] ?? '1';
$validatedPage = is_string($rawPage) ? filter_var($rawPage, FILTER_VALIDATE_INT) : false;
$page = $validatedPage !== false && $validatedPage > 0 ? $validatedPage : 1;
$pageSize = 50;
$allowedStatuses = ['open', 'answered', 'closed'];
$allowedPriorities = ['routine', 'semi_urgent', 'urgent'];
$errors = [];
$questions = [];
$totalQuestions = 0;
$pageCount = 1;
$pageError = null;
$flash = get_flash();

if ($status !== '' && !in_array($status, $allowedStatuses, true)) {
    $errors[] = 'The selected status filter is invalid.';
    $status = '';
}
if ($priority !== '' && !in_array($priority, $allowedPriorities, true)) {
    $errors[] = 'The selected priority filter is invalid.';
    $priority = '';
}
if ($validatedPage === false || $validatedPage < 1) {
    $errors[] = 'The selected page is invalid.';
    $page = 1;
}
if (text_length($search) > 100) {
    $errors[] = 'Search text must be 100 characters or fewer.';
    $search = '';
}

try {
    $where = [];
    $parameters = [];
    if (!$isOfficial) {
        $where[] = 'questions.resident_user_id = :resident_user_id';
        $parameters['resident_user_id'] = $user['id'];
    }
    if ($status !== '') {
        $where[] = 'questions.status = :status';
        $parameters['status'] = $status;
    }
    if ($priority !== '') {
        $where[] = 'questions.priority = :priority';
        $parameters['priority'] = $priority;
    }
    if ($search !== '') {
        $where[] = '(questions.subject LIKE :subject OR questions.message LIKE :message';
        $parameters['subject'] = '%' . $search . '%';
        $parameters['message'] = '%' . $search . '%';
        if ($isOfficial) {
            $parameters['resident_name'] = '%' . $search . '%';
            $where[count($where) - 1] .= ' OR residents.full_name LIKE :resident_name';
        }
        $where[count($where) - 1] .= ')';
    }

    $fromSql = ' FROM resident_questions AS questions
                 INNER JOIN users AS residents ON residents.id = questions.resident_user_id';
    $whereSql = $where !== [] ? ' WHERE ' . implode(' AND ', $where) : '';
    $countStatement = $pdo->prepare('SELECT COUNT(*)' . $fromSql . $whereSql);
    $countStatement->execute($parameters);
    $totalQuestions = (int) $countStatement->fetchColumn();
    $pageCount = max(1, (int) ceil($totalQuestions / $pageSize));
    $page = min($page, $pageCount);

    $sql = 'SELECT questions.id, questions.subject, questions.message, questions.priority,
                   questions.status, questions.staff_reply, questions.created_at, questions.replied_at,
                   residents.full_name AS resident_name, repliers.full_name AS replier_name'
        . $fromSql
        . ' LEFT JOIN users AS repliers ON repliers.id = questions.replied_by'
        . $whereSql
        . ($isOfficial
            ? " ORDER BY FIELD(questions.priority, 'urgent', 'semi_urgent', 'routine'), questions.created_at ASC, questions.id ASC"
            : ' ORDER BY questions.created_at DESC, questions.id DESC')
        . ' LIMIT :limit OFFSET :offset';
    $statement = $pdo->prepare($sql);
    foreach ($parameters as $name => $value) {
        $statement->bindValue(':' . $name, $value);
    }
    $statement->bindValue(':limit', $pageSize, PDO::PARAM_INT);
    $statement->bindValue(':offset', ($page - 1) * $pageSize, PDO::PARAM_INT);
    $statement->execute();
    $questions = $statement->fetchAll();
} catch (PDOException $exception) {
    log_exception($exception);
    $pageError = 'Questions could not be loaded. Please try again later.';
}

$pageTitle = $isOfficial ? 'Question inbox' : 'My questions';
require dirname(__DIR__, 2) . '/includes/header.php';
?>
<section class="page-heading">
    <p class="eyebrow"><?= $isOfficial ? 'Official workspace' : 'Community support' ?></p>
    <h1><?= e($pageTitle) ?></h1>
    <p class="muted"><?= $isOfficial ? 'Read resident questions and send an official response.' : 'Review your questions and replies from the barangay office.' ?></p>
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
        <p><a class="button-link" href="<?= e(app_url('pages/questions/create.php')) ?>">Ask the office a question</a></p>
    <?php endif; ?>
    <section class="content-card">
        <form method="get" action="<?= e(app_url('pages/questions/index.php')) ?>" class="filter-form">
            <?php if ($isOfficial): ?><input type="hidden" name="scope" value="all"><?php endif; ?>
            <div class="filter-field">
                <label for="q">Search <?= $isOfficial ? 'question or resident' : 'your questions' ?></label>
                <input id="q" type="search" name="q" maxlength="100" value="<?= e($search) ?>">
            </div>
            <div class="filter-field">
                <label for="status">Status</label>
                <select id="status" name="status">
                    <option value="">All statuses</option>
                    <?php foreach ($allowedStatuses as $option): ?>
                        <option value="<?= e($option) ?>" <?= $status === $option ? 'selected' : '' ?>>
                            <?= e(ucfirst($option)) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="filter-field">
                <label for="priority">Priority</label>
                <select id="priority" name="priority">
                    <option value="">All priorities</option>
                    <?php foreach ($allowedPriorities as $option): ?>
                        <?php $priorityLabel = $option === 'semi_urgent' ? 'Semi-urgent' : ucfirst($option); ?>
                        <option value="<?= e($option) ?>" <?= $priority === $option ? 'selected' : '' ?>>
                            <?= e($priorityLabel) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <button class="button button-primary button-small" type="submit">Filter</button>
        </form>
    </section>

    <p class="muted result-count">
        Showing <?= e($questions === [] ? 0 : (($page - 1) * $pageSize) + 1) ?>–<?= e(min($page * $pageSize, $totalQuestions)) ?>
        of <?= e($totalQuestions) ?> questions
    </p>
    <?php if ($questions === []): ?>
        <div class="empty-state">
            <h3>No questions found</h3>
            <p><?= $isOfficial ? 'Questions sent by residents will appear here.' : 'Questions you send to the office will appear here.' ?></p>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                <tr>
                    <?php if ($isOfficial): ?><th>Resident</th><?php endif; ?>
                    <th>Subject and question</th>
                    <th>Priority</th>
                    <th>Status</th>
                    <th>Sent</th>
                    <th>Office response</th>
                    <?php if ($isOfficial): ?><th>Action</th><?php endif; ?>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($questions as $question): ?>
                    <tr>
                        <?php if ($isOfficial): ?><td><?= e($question['resident_name']) ?></td><?php endif; ?>
                        <td>
                            <strong><?= e($question['subject']) ?></strong>
                            <div class="message-block"><?= e($question['message']) ?></div>
                        </td>
                        <td><span class="priority-badge priority-<?= e($question['priority']) ?>">
                            <?= e($question['priority'] === 'semi_urgent' ? 'Semi-urgent' : ucfirst($question['priority'])) ?>
                        </span></td>
                        <td><span class="status-badge"><?= e(ucfirst($question['status'])) ?></span></td>
                        <td><?= e($question['created_at']) ?></td>
                        <td>
                            <?php if ($question['staff_reply'] !== null && $question['staff_reply'] !== ''): ?>
                                <div class="message-block"><?= e($question['staff_reply']) ?></div>
                                <small class="muted">
                                    <?= $question['replier_name'] !== null ? 'By ' . e($question['replier_name']) . ' · ' : '' ?>
                                    <?= e($question['replied_at'] ?? '') ?>
                                </small>
                            <?php else: ?>
                                <span class="muted">Awaiting response</span>
                            <?php endif; ?>
                        </td>
                        <?php if ($isOfficial): ?>
                            <td><a class="button-link" href="<?= e(app_url('pages/questions/reply.php?id=' . (int) $question['id'])) ?>">Reply</a></td>
                        <?php endif; ?>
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
        if ($priority !== '') {
            $pageParameters['priority'] = $priority;
        }
        $windowStart = max(1, min($page - 2, $pageCount - 4));
        $windowEnd = min($pageCount, $windowStart + 4);
        ?>
        <nav class="pagination" aria-label="Question pages">
            <?php if ($page > 1): ?>
                <a class="button-link button-secondary" href="<?= e(app_url('pages/questions/index.php?' . http_build_query($pageParameters + ['page' => $page - 1]))) ?>">Previous</a>
            <?php endif; ?>
            <div class="pagination-pages">
                <?php if ($windowStart > 1): ?>
                    <a class="button-link button-secondary pagination-number" href="<?= e(app_url('pages/questions/index.php?' . http_build_query($pageParameters + ['page' => 1]))) ?>">1</a>
                    <?php if ($windowStart > 2): ?><span class="pagination-ellipsis" aria-hidden="true">…</span><?php endif; ?>
                <?php endif; ?>
                <?php for ($pageNumber = $windowStart; $pageNumber <= $windowEnd; $pageNumber++): ?>
                    <a class="button-link <?= $pageNumber === $page ? 'pagination-current' : 'button-secondary' ?>"
                       href="<?= e(app_url('pages/questions/index.php?' . http_build_query($pageParameters + ['page' => $pageNumber]))) ?>"
                       <?= $pageNumber === $page ? 'aria-current="page"' : '' ?>><?= e($pageNumber) ?></a>
                <?php endfor; ?>
                <?php if ($windowEnd < $pageCount): ?>
                    <?php if ($windowEnd < $pageCount - 1): ?><span class="pagination-ellipsis" aria-hidden="true">…</span><?php endif; ?>
                    <a class="button-link button-secondary pagination-number" href="<?= e(app_url('pages/questions/index.php?' . http_build_query($pageParameters + ['page' => $pageCount]))) ?>"><?= e($pageCount) ?></a>
                <?php endif; ?>
            </div>
            <?php if ($page < $pageCount): ?>
                <a class="button-link button-secondary" href="<?= e(app_url('pages/questions/index.php?' . http_build_query($pageParameters + ['page' => $page + 1]))) ?>">Next</a>
            <?php endif; ?>
            <span class="muted pagination-summary">Page <?= e($page) ?> of <?= e($pageCount) ?></span>
        </nav>
    <?php endif; ?>
<?php endif; ?>
<?php require dirname(__DIR__, 2) . '/includes/footer.php'; ?>
