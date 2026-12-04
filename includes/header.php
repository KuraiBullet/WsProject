<?php

$pageTitle = isset($pageTitle) && is_string($pageTitle) ? $pageTitle : 'Brygo';
$user = function_exists('current_user') ? current_user() : null;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?> | Brygo</title>
    <link rel="icon" type="image/svg+xml" href="<?= e(app_url('assets/brygo-mark.svg')) ?>">
    <link rel="stylesheet" href="<?= e(app_url('assets/style.css') . '?v=' . filemtime(dirname(__DIR__) . '/assets/style.css')) ?>">
    <script>
        (() => {
            let savedTheme = null;
            try {
                savedTheme = localStorage.getItem('brygo-theme');
            } catch (error) {
                console.error('Unable to read the saved theme preference.', error);
            }

            if (savedTheme === 'dark') {
                document.documentElement.dataset.theme = 'dark';
            }
        })();
    </script>
</head>
<body>
<?php if ($user !== null): ?>
<div class="app-shell">
    <aside class="sidebar">
        <a class="brand sidebar-brand" href="<?= e(app_url('pages/dashboard.php')) ?>">
            <img class="brand-mark" src="<?= e(app_url('assets/brygo-mark.svg')) ?>" alt="" width="24" height="24">
            <span>Brygo</span>
        </a>
        <p class="sidebar-caption">BARANGAY PORTAL</p>
        <nav class="sidebar-nav" aria-label="Portal navigation">
            <a href="<?= e(app_url('pages/dashboard.php')) ?>">Home</a>
            <?php if (in_array($user['role'], ['staff', 'admin'], true)): ?>
                <span class="sidebar-caption sidebar-section">OFFICIALS</span>
                <a href="<?= e(app_url('pages/requests/index.php?scope=all')) ?>">Document inbox</a>
                <a href="<?= e(app_url('pages/questions/index.php?scope=all')) ?>">Question inbox</a>
                <a href="<?= e(app_url('pages/document-types/index.php')) ?>">Manage documents</a>
                <a href="<?= e(app_url('pages/announcements/create.php')) ?>">Post announcement</a>
            <?php else: ?>
                <a href="<?= e(app_url('pages/requests/create.php')) ?>">Request a document</a>
                <a href="<?= e(app_url('pages/requests/index.php')) ?>">My document requests</a>
                <a href="<?= e(app_url('pages/questions/create.php')) ?>">Ask a question</a>
                <a href="<?= e(app_url('pages/questions/index.php')) ?>">My questions</a>
            <?php endif; ?>
        </nav>
        <div class="sidebar-account">
            <span class="account-name"><?= e($user['full_name']) ?></span>
            <span class="account-role"><?= e(ucfirst($user['role'])) ?></span>
            <form action="<?= e(app_url('pages/logout.php')) ?>" method="post">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <button type="submit" class="sidebar-logout">Log out</button>
            </form>
        </div>
    </aside>
    <div class="app-main">
        <header class="topbar">
            <span><?= e($pageTitle) ?></span>
            <div class="topbar-actions">
                <button class="theme-toggle" id="theme-toggle" type="button" aria-label="Switch to dark mode" aria-pressed="false">
                    <span class="theme-toggle-icons" aria-hidden="true">
                        <svg class="theme-toggle-icon theme-toggle-moon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M20.2 15.1A8.4 8.4 0 0 1 8.9 3.8 8.5 8.5 0 1 0 20.2 15.1Z"></path>
                        </svg>
                        <svg class="theme-toggle-icon theme-toggle-sun" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="12" r="4"></circle>
                            <path d="M12 2v2m0 16v2M4.93 4.93l1.42 1.42m11.3 11.3 1.42 1.42M2 12h2m16 0h2M4.93 19.07l1.42-1.42m11.3-11.3 1.42-1.42"></path>
                        </svg>
                    </span>
                    <span class="theme-toggle-label">Dark mode</span>
                    <span class="theme-toggle-switch" aria-hidden="true"><span></span></span>
                </button>
                <span class="topbar-role"><?= e(ucfirst($user['role'])) ?> account</span>
            </div>
        </header>
        <main class="container">
<?php else: ?>
<header class="site-header">
    <a class="brand" href="<?= e(app_url('pages/login.php')) ?>">
        <img class="brand-mark" src="<?= e(app_url('assets/brygo-mark.svg')) ?>" alt="" width="32" height="32">
        <span>Brygo</span>
    </a>
    <nav class="site-nav" aria-label="Main navigation">
        <a href="<?= e(app_url('pages/login.php')) ?>">Log in</a>
        <a href="<?= e(app_url('pages/register.php')) ?>">Create account</a>
        <button class="theme-toggle" id="theme-toggle" type="button" aria-label="Switch to dark mode" aria-pressed="false">
            <span class="theme-toggle-icons" aria-hidden="true">
                <svg class="theme-toggle-icon theme-toggle-moon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M20.2 15.1A8.4 8.4 0 0 1 8.9 3.8 8.5 8.5 0 1 0 20.2 15.1Z"></path>
                </svg>
                <svg class="theme-toggle-icon theme-toggle-sun" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="12" cy="12" r="4"></circle>
                    <path d="M12 2v2m0 16v2M4.93 4.93l1.42 1.42m11.3 11.3 1.42 1.42M2 12h2m16 0h2M4.93 19.07l1.42-1.42m11.3-11.3 1.42-1.42"></path>
                </svg>
            </span>
            <span class="theme-toggle-label">Dark mode</span>
            <span class="theme-toggle-switch" aria-hidden="true"><span></span></span>
        </button>
    </nav>
</header>
<main class="container">
<?php endif; ?>