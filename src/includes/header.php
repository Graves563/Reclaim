<?php
/**
 * Top navigation. Set $pageTitle before including.
 * Optional: $bodyClass (e.g. 'auth' for login/register pages).
 */
$pageTitle = $pageTitle ?? 'ReClaim';
$bodyClass = $bodyClass ?? '';
$me        = current_user();
$current   = basename($_SERVER['SCRIPT_NAME']);

$pendingForMe = 0;
if ($me) {
    $pendingForMe = (int) db_value(
        "SELECT COUNT(*) FROM claims c JOIN items i ON i.item_id = c.item_id
         WHERE i.user_id = ? AND c.status = 'pending' AND i.status = 'open'",
        [$me['user_id']]
    );
}

$links = [
    'index.php'   => 'Home',
    'items.php'   => 'Browse Items',
    'report.php'  => 'Report Item',
    'about.php'   => 'About',
    'contact.php' => 'Contact',
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?> | ReClaim Lost &amp; Found</title>
    <link rel="icon" href="assets/img/logo.svg">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Coiny&family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="<?= e($bodyClass) ?>">

<header class="site-header">
    <div class="nav-wrap">
        <a href="index.php" class="logo">
            <img src="assets/img/logo.svg" alt="" width="36" height="36">
            <span>ReClaim</span>
        </a>

        <button class="nav-toggle" aria-label="Open menu" onclick="document.body.classList.toggle('nav-open')">☰</button>

        <nav class="main-nav">
            <?php foreach ($links as $file => $label): ?>
                <a href="<?= $file ?>" class="<?= $current === $file ? 'active' : '' ?>"><?= $label ?></a>
            <?php endforeach; ?>

            <?php if ($me): ?>
                <div class="user-menu">
                    <button class="user-btn" onclick="this.parentElement.classList.toggle('open')">
                        <span class="avatar"><?= e(strtoupper(substr($me['full_name'], 0, 1))) ?></span>
                        <?= e($me['username']) ?>
                        <?php if ($pendingForMe): ?><span class="dot-badge"><?= $pendingForMe ?></span><?php endif; ?>
                        ▾
                    </button>
                    <div class="dropdown">
                        <a href="dashboard.php">📋 My Dashboard <?php if ($pendingForMe): ?><span class="badge"><?= $pendingForMe ?></span><?php endif; ?></a>
                        <a href="profile.php">👤 Profile</a>
                        <?php if (is_admin()): ?><a href="admin.php">🛡️ Admin Panel</a><?php endif; ?>
                        <form method="post" action="logout.php"><?= csrf_field() ?><button>🚪 Log out</button></form>
                    </div>
                </div>
            <?php else: ?>
                <a href="login.php" class="btn btn-outline btn-sm">Login</a>
                <a href="register.php" class="btn btn-primary btn-sm">Sign up</a>
            <?php endif; ?>
        </nav>
    </div>
</header>

<main class="<?= $bodyClass === 'auth' ? 'auth-main' : 'page' ?>">
<?php if ($bodyClass !== 'home'): ?>
    <div class="container">
        <?php foreach (get_flashes() as $f): ?>
            <div class="flash flash-<?= e($f['type']) ?>"><?= e($f['message']) ?></div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
