<?php
/**
 * Forgot password: emails a one-time reset link (valid 30 minutes).
 * In Docker the email is caught by Mailpit → open http://localhost:8025
 */
require __DIR__ . '/includes/functions.php';
require __DIR__ . '/includes/auth_layout.php';

$sent = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $email = trim($_POST['email'] ?? '');
    $user  = db_one('SELECT user_id, full_name, email FROM users WHERE email = ?', [$email]);

    if ($user) {
        $token = bin2hex(random_bytes(32));                       // secret sent by email
        db_exec('UPDATE password_resets SET used = 1 WHERE user_id = ? AND used = 0', [$user['user_id']]);
        db_exec(
            'INSERT INTO password_resets (user_id, token_hash, expires_at) VALUES (?, ?, ?)',
            [$user['user_id'], hash('sha256', $token), date('Y-m-d H:i:s', time() + 1800)]
        );
        send_mail($user['email'], 'Reset your ReClaim password',
            "Hi {$user['full_name']},\n\nSomeone (hopefully you) asked to reset your ReClaim password.\n"
            . "Click the link below within 30 minutes to choose a new password:\n\n"
            . app_url('reset_password.php?token=' . $token)
            . "\n\nIf you didn't request this, you can ignore this email.\n\n- ReClaim Team");
    }
    // Same message whether or not the email exists (so attackers can't check which emails are registered)
    $sent = true;
}

auth_open('Forgot password', 'Enter your email and we\'ll send you a reset link.');
?>
<?php if ($sent): ?>
    <div class="flash flash-success">If that email is registered, a reset link has been sent. Check your inbox.</div>
    <p class="small muted">Running in Docker? Open <a href="http://localhost:8025" target="_blank" rel="noopener">Mailpit (localhost:8025)</a> to see the email.</p>
<?php endif; ?>

<form method="post" class="form">
    <?= csrf_field() ?>
    <label for="email">Email address</label>
    <input type="email" id="email" name="email" placeholder="Enter your registered email" required>
    <button class="btn btn-primary btn-block">Send reset link</button>
</form>
<p class="center small"><a href="login.php">← Back to login</a></p>
<?php auth_close(); ?>
