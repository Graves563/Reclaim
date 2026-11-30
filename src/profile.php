<?php
require __DIR__ . '/includes/functions.php';
require_login();

$me = current_user();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    if (($_POST['action'] ?? '') === 'profile') {
        $fullName = trim($_POST['full_name'] ?? '');
        $phone    = trim($_POST['phone'] ?? '');
        if ($fullName === '') {
            flash('Full name cannot be empty.', 'error');
        } else {
            db_exec('UPDATE users SET full_name = ?, phone = ? WHERE user_id = ?', [$fullName, $phone ?: null, $me['user_id']]);
            flash('Profile updated.');
        }
    }

    if (($_POST['action'] ?? '') === 'password') {
        $hash = db_value('SELECT password FROM users WHERE user_id = ?', [$me['user_id']]);
        $new  = $_POST['new_password'] ?? '';
        if (!password_verify($_POST['current_password'] ?? '', $hash)) {
            flash('Your current password is incorrect.', 'error');
        } elseif (strlen($new) < 8) {
            flash('New password must be at least 8 characters.', 'error');
        } elseif ($new !== ($_POST['confirm_password'] ?? '')) {
            flash('New passwords do not match.', 'error');
        } else {
            db_exec('UPDATE users SET password = ? WHERE user_id = ?', [password_hash($new, PASSWORD_DEFAULT), $me['user_id']]);
            flash('Password changed.');
        }
    }
    redirect('profile.php');
}

$memberSince = db_value('SELECT created_at FROM users WHERE user_id = ?', [$me['user_id']]);
$pageTitle = 'My Profile';
require __DIR__ . '/includes/header.php';
?>
<div class="container narrow">
    <div class="profile-head card">
        <span class="avatar avatar-lg"><?= e(strtoupper(substr($me['full_name'], 0, 1))) ?></span>
        <div>
            <h1><?= e($me['full_name']) ?></h1>
            <p class="muted">@<?= e($me['username']) ?> · <?= e($me['email']) ?> · Member since <?= e(nice_date($memberSince)) ?>
                <?php if (is_admin()): ?> · <span class="status-pill status-open">Admin</span><?php endif; ?></p>
        </div>
    </div>

    <div class="card">
        <h2>Profile details</h2>
        <form method="post" class="form">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="profile">
            <div class="grid-2">
                <div>
                    <label for="full_name">Full name</label>
                    <input type="text" id="full_name" name="full_name" value="<?= e($me['full_name']) ?>" required>
                </div>
                <div>
                    <label for="phone">Phone</label>
                    <input type="text" id="phone" name="phone" value="<?= e($me['phone']) ?>" placeholder="09XX-XXX-XXXX">
                </div>
            </div>
            <p class="small muted">Your phone/email is shared only with people whose claims you approve (or who approve yours).</p>
            <button class="btn btn-primary">Save profile</button>
        </form>
    </div>

    <div class="card">
        <h2>Change password</h2>
        <form method="post" class="form">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="password">
            <label for="current_password">Current password</label>
            <input type="password" id="current_password" name="current_password" required>
            <div class="grid-2">
                <div>
                    <label for="new_password">New password</label>
                    <input type="password" id="new_password" name="new_password" minlength="8" required>
                </div>
                <div>
                    <label for="confirm_password">Confirm new password</label>
                    <input type="password" id="confirm_password" name="confirm_password" required>
                </div>
            </div>
            <button class="btn btn-primary">Change password</button>
        </form>
    </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
