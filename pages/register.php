<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/config/database.php';

if (is_logged_in()) {
    redirect('pages/dashboard.php');
}

$errors = [];
$fullName = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullName = posted_string('full_name');
    $email = strtolower(posted_string('email'));
    $password = isset($_POST['password']) && is_string($_POST['password']) ? $_POST['password'] : '';
    $confirmPassword = isset($_POST['confirm_password']) && is_string($_POST['confirm_password'])
        ? $_POST['confirm_password']
        : '';

    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Your form session expired. Please try again.';
    }
    if ($fullName === '' || text_length($fullName) > 150) {
        $errors[] = 'Enter your name using no more than 150 characters.';
    }
    if (
        $email === ''
        || text_length($email) > 190
        || filter_var($email, FILTER_VALIDATE_EMAIL) === false
    ) {
        $errors[] = 'Enter a valid email address.';
    }
    if (strlen($password) < 8 || strlen($password) > 72) {
        $errors[] = 'Your password must be between 8 and 72 characters.';
    }
    if ($password !== $confirmPassword) {
        $errors[] = 'The password confirmation does not match.';
    }

    if ($errors === []) {
        try {
            $checkUser = $pdo->prepare('SELECT id FROM users WHERE email = :email LIMIT 1');
            $checkUser->execute(['email' => $email]);

            if ($checkUser->fetch() !== false) {
                $errors[] = 'An account with that email address already exists.';
            } else {
                $passwordHash = password_hash($password, PASSWORD_DEFAULT);

                if ($passwordHash === false) {
                    throw new RuntimeException('Password hashing failed.');
                }

                $createUser = $pdo->prepare(
                    'INSERT INTO users (full_name, email, password_hash, role)
                     VALUES (:full_name, :email, :password_hash, :role)'
                );
                $createUser->execute([
                    'full_name' => $fullName,
                    'email' => $email,
                    'password_hash' => $passwordHash,
                    'role' => 'resident',
                ]);

                set_flash('success', 'Your account was created. You can now log in.');
                redirect('pages/login.php');
            }
        } catch (PDOException $exception) {
            if ($exception->getCode() === '23000') {
                $errors[] = 'An account with that email address already exists.';
            } else {
                log_exception($exception);
                $errors[] = 'We could not create your account right now. Please try again later.';
            }
        } catch (RuntimeException $exception) {
            log_exception($exception);
            $errors[] = 'We could not create your account right now. Please try again later.';
        }
    }
}

$pageTitle = 'Create account';
require dirname(__DIR__) . '/includes/header.php';
?>
<section class="auth-card">
    <h1>Create a resident account</h1>
    <p class="muted">Register to follow barangay announcements and document requests.</p>

    <?php if ($errors !== []): ?>
        <div class="alert alert-error" role="alert">
            <p>Please check the following:</p>
            <ul>
                <?php foreach ($errors as $error): ?>
                    <li><?= e($error) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form method="post" action="<?= e(app_url('pages/register.php')) ?>" novalidate>
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

        <label for="full_name">Full name</label>
        <input id="full_name" name="full_name" type="text" maxlength="150" autocomplete="name"
               value="<?= e($fullName) ?>" required>

        <label for="email">Email address</label>
        <input id="email" name="email" type="email" maxlength="190" autocomplete="email"
               value="<?= e($email) ?>" required>

        <label for="password">Password</label>
        <input id="password" name="password" type="password" minlength="8" maxlength="72"
               autocomplete="new-password" required>

        <label for="confirm_password">Confirm password</label>
        <input id="confirm_password" name="confirm_password" type="password" minlength="8"
               maxlength="72" autocomplete="new-password" required>

        <button type="submit" class="button button-primary">Create account</button>
    </form>
    <p class="form-footer">Already registered? <a href="<?= e(app_url('pages/login.php')) ?>">Log in</a></p>
</section>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>