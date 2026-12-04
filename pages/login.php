<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/config/database.php';

if (is_logged_in()) {
    redirect('pages/dashboard.php');
}

$errors = [];
$email = isset($_COOKIE['brygo_email']) && is_string($_COOKIE['brygo_email'])
    ? $_COOKIE['brygo_email']
    : '';
$rememberEmail = $email !== '';
$flash = get_flash();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = strtolower(posted_string('email'));
    $password = isset($_POST['password']) && is_string($_POST['password']) ? $_POST['password'] : '';
    $rememberEmail = posted_string('remember_email') === '1';

    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Your form session expired. Please try again.';
    } elseif (
        $email === ''
        || text_length($email) > 190
        || filter_var($email, FILTER_VALIDATE_EMAIL) === false
    ) {
        $errors[] = 'Enter a valid email address and password.';
    } elseif ($password === '') {
        $errors[] = 'Enter a valid email address and password.';
    } else {
        try {
            $statement = $pdo->prepare(
                'SELECT id, full_name, email, password_hash, role
                 FROM users
                 WHERE email = :email AND is_active = 1
                 LIMIT 1'
            );
            $statement->execute(['email' => $email]);
            $user = $statement->fetch();

            if ($user === false || !password_verify($password, $user['password_hash'])) {
                $errors[] = 'The email or password is incorrect.';
            } else {
                session_regenerate_id(true);
                $_SESSION['user'] = [
                    'id' => (int) $user['id'],
                    'full_name' => $user['full_name'],
                    'email' => $user['email'],
                    'role' => $user['role'],
                ];

                setcookie('brygo_email', $rememberEmail ? $email : '', [
                    'expires' => $rememberEmail ? time() + (30 * 24 * 60 * 60) : time() - 3600,
                    'path' => app_base_url() ?: '/',
                    'secure' => is_https(),
                    'httponly' => true,
                    'samesite' => 'Lax',
                ]);

                redirect('pages/dashboard.php');
            }
        } catch (PDOException $exception) {
            log_exception($exception);
            $errors[] = 'We could not sign you in right now. Please try again later.';
        }
    }
}

$pageTitle = 'Log in';
require dirname(__DIR__) . '/includes/header.php';
?>
<section class="auth-card">
    <h1>Welcome to Brygo</h1>
    <p class="muted">Log in to your barangay portal account.</p>

    <?php if ($flash !== null): ?>
        <div class="alert <?= e($flash['type'] === 'success' ? 'alert-success' : 'alert-error') ?>"
             role="status"><?= e($flash['message']) ?></div>
    <?php endif; ?>

    <?php if ($errors !== []): ?>
        <div class="alert alert-error" role="alert">
            <?php foreach ($errors as $error): ?>
                <p><?= e($error) ?></p>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <form method="post" action="<?= e(app_url('pages/login.php')) ?>">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

        <label for="email">Email address</label>
        <input id="email" name="email" type="email" maxlength="190" autocomplete="username"
               value="<?= e($email) ?>" required>

        <label for="password">Password</label>
        <input id="password" name="password" type="password" autocomplete="current-password" required>

        <label class="checkbox-label" for="remember_email">
            <input id="remember_email" name="remember_email" type="checkbox" value="1"
                <?= $rememberEmail ? 'checked' : '' ?>>
            Remember my email on this device
        </label>

        <button type="submit" class="button button-primary">Log in</button>
    </form>
    <p class="form-footer">New to Brygo? <a href="<?= e(app_url('pages/register.php')) ?>">Create an account</a></p>
</section>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>