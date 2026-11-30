<?php
require __DIR__ . '/includes/functions.php';
require __DIR__ . '/includes/auth_layout.php';

$token = $_GET['token'] ?? $_POST['token'] ?? '';
$reset = $token !== '' ? db_one(
    'SELECT * FROM password_resets WHERE token_hash = ? AND used = 0 AND expires_at > ?',
    [hash('sha256', $token), date('Y-m-d H:i:s')]
) : null;

$errors = [];

if ($reset && $_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $password = $_POST['password'] ?? '';
    if (strlen($password) < 8)                          $errors[] = 'Password must be at least 8 characters.';
    if ($password !== ($_POST['confirm_password'] ?? '')) $errors[] = 'Passwords do not match.';

    if (!$errors) {
        db_exec('UPDATE users SET password = ? WHERE user_id = ?', [password_hash($password, PASSWORD_DEFAULT), $reset['user_id']]);
        db_exec('UPDATE password_resets SET used = 1 WHERE id = ?', [$reset['id']]);
        flash('Password updated. You can now log in with your new password.');
        redirect('login.php');
    }
}

auth_open('Choose a new password', 'Make it at least 8 characters.');

if (!$reset): ?>
    <div class="flash flash-error">This reset link is invalid or has expired.</div>
    <a href="forgot_password.php" class="btn btn-primary btn-block">Request a new link</a>
<?php else: ?>
    <?php foreach ($errors as $err): ?><div class="flash flash-error"><?= e($err) ?></div><?php endforeach; ?>
    <form method="post" class="form">
        <?= csrf_field() ?>
        <input type="hidden" name="token" value="<?= e($token) ?>">
        <label for="password">New password</label>
        <input type="password" id="password" name="password" minlength="8" required>
        <label for="confirm_password">Confirm new password</label>
        <input type="password" id="confirm_password" name="confirm_password" required>
        <button class="btn btn-primary btn-block">Update password</button>
    </form>
<?php endif;
auth_close();
