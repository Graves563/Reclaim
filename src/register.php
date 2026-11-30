<?php
require __DIR__ . '/includes/functions.php';
require __DIR__ . '/includes/auth_layout.php';

if (current_user()) {
    redirect('dashboard.php');
}

$errors = [];
$form = ['full_name' => '', 'username' => '', 'email' => '', 'phone' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    foreach ($form as $k => $_) {
        $form[$k] = trim($_POST[$k] ?? '');
    }
    $password = $_POST['password'] ?? '';
    $confirm  = $_POST['confirm_password'] ?? '';

    if ($form['full_name'] === '')                              $errors[] = 'Full name is required.';
    if (!preg_match('/^[a-zA-Z0-9_.]{3,30}$/', $form['username'])) $errors[] = 'Username must be 3-30 characters (letters, numbers, _ or .).';
    if (!filter_var($form['email'], FILTER_VALIDATE_EMAIL))     $errors[] = 'Enter a valid email address.';
    if (strlen($password) < 8)                                  $errors[] = 'Password must be at least 8 characters.';
    if ($password !== $confirm)                                 $errors[] = 'Passwords do not match.';

    if (!$errors) {
        if (db_value('SELECT COUNT(*) FROM users WHERE email = ?', [$form['email']])) {
            $errors[] = 'That email is already registered. Please log in instead.';
        }
        if (db_value('SELECT COUNT(*) FROM users WHERE username = ?', [$form['username']])) {
            $errors[] = 'That username is taken. Try another one.';
        }
    }

    if (!$errors) {
        db_exec(
            'INSERT INTO users (username, full_name, email, password, phone) VALUES (?, ?, ?, ?, ?)',
            [$form['username'], $form['full_name'], $form['email'], password_hash($password, PASSWORD_DEFAULT), $form['phone'] ?: null]
        );
        login_user(['user_id' => db_last_id()]);
        send_mail($form['email'], 'Welcome to ReClaim!',
            "Hi {$form['full_name']},\n\nYour ReClaim account is ready. You can now report lost or found items and send claims.\n\n" . app_url('dashboard.php') . "\n\n- ReClaim Team");
        flash('Account created! Welcome to ReClaim 🎉');
        redirect('dashboard.php');
    }
}

auth_open('Create your account', 'It\'s free and takes less than a minute.');
?>
<?php foreach ($errors as $err): ?><div class="flash flash-error"><?= e($err) ?></div><?php endforeach; ?>

<form method="post" class="form">
    <?= csrf_field() ?>
    <label for="full_name">Full name</label>
    <input type="text" id="full_name" name="full_name" value="<?= e($form['full_name']) ?>" placeholder="Juan Dela Cruz" required>

    <div class="grid-2">
        <div>
            <label for="username">Username</label>
            <input type="text" id="username" name="username" value="<?= e($form['username']) ?>" placeholder="juan" required>
        </div>
        <div>
            <label for="phone">Phone <span class="muted">(optional)</span></label>
            <input type="text" id="phone" name="phone" value="<?= e($form['phone']) ?>" placeholder="09XX-XXX-XXXX">
        </div>
    </div>

    <label for="email">Email</label>
    <input type="email" id="email" name="email" value="<?= e($form['email']) ?>" placeholder="juan@email.com" required>

    <div class="grid-2">
        <div>
            <label for="password">Password</label>
            <input type="password" id="password" name="password" minlength="8" placeholder="8+ characters" required>
        </div>
        <div>
            <label for="confirm_password">Confirm password</label>
            <input type="password" id="confirm_password" name="confirm_password" required>
        </div>
    </div>

    <button class="btn btn-primary btn-block">Create account</button>
</form>
<p class="center small">Already have an account? <a href="login.php">Log in</a></p>
<?php auth_close(); ?>
