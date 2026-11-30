<?php
require __DIR__ . '/includes/functions.php';
require __DIR__ . '/includes/auth_layout.php';

if (current_user()) {
    redirect('dashboard.php');
}

// Only allow redirects back to our own pages (prevents open redirect)
$next = safe_local_url($_GET['next'] ?? $_POST['next'] ?? '', 'dashboard.php');

$error = '';
$login = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $login    = trim($_POST['login'] ?? '');
    $password = $_POST['password'] ?? '';

    // Users can log in with either their email OR username
    $user = db_one('SELECT user_id, password FROM users WHERE email = ? OR username = ?', [$login, $login]);

    if ($user && password_verify($password, $user['password'])) {
        login_user($user);
        flash('Welcome back! 👋');
        redirect($next);
    }
    $error = 'Incorrect email/username or password.';
}

auth_open('Welcome back', 'Log in to manage your reports and claims.');
?>
<?php if ($error): ?><div class="flash flash-error"><?= e($error) ?></div><?php endif; ?>

<form method="post" class="form">
    <?= csrf_field() ?>
    <input type="hidden" name="next" value="<?= e($next) ?>">

    <label for="login">Email or username</label>
    <input type="text" id="login" name="login" value="<?= e($login) ?>" placeholder="juan@email.com" required autofocus>

    <label for="password">Password</label>
    <input type="password" id="password" name="password" placeholder="••••••••" required>

    <div class="form-row-between">
        <span></span>
        <a href="forgot_password.php" class="small">Forgot password?</a>
    </div>

    <button class="btn btn-primary btn-block">Log in</button>
</form>

<p class="center small">Don't have an account? <a href="register.php">Sign up</a></p>
<div class="demo-box">
    <strong>Demo accounts</strong>
    <span>Admin: <code>admin@reclaim.local</code> / <code>admin123</code></span>
    <span>Student: <code>juan@reclaim.local</code> / <code>password123</code></span>
</div>
<?php auth_close(); ?>
