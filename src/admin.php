<?php
/**
 * Admin Panel: overview, manage all items, users and contact messages.
 */
require __DIR__ . '/includes/functions.php';
require_admin();

$me  = current_user();
$tab = in_array($_GET['tab'] ?? '', ['overview', 'items', 'users', 'messages'], true) ? $_GET['tab'] : 'overview';

/* ---------- Actions on users and messages (items use item_action.php) ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $id = (int) ($_POST['id'] ?? 0);
    switch ($_POST['action'] ?? '') {
        case 'make_admin':
            db_exec("UPDATE users SET role = 'admin' WHERE user_id = ?", [$id]);
            flash('User promoted to admin.');
            break;
        case 'make_user':
            if ($id === (int) $me['user_id']) { flash("You can't remove your own admin role.", 'error'); break; }
            db_exec("UPDATE users SET role = 'user' WHERE user_id = ?", [$id]);
            flash('Admin role removed.');
            break;
        case 'delete_user':
            if ($id === (int) $me['user_id']) { flash("You can't delete your own account here.", 'error'); break; }
            foreach (db_all('SELECT image FROM items WHERE user_id = ?', [$id]) as $row) delete_upload($row['image']);
            db_exec('DELETE FROM users WHERE user_id = ?', [$id]);
            flash('User and their posts deleted.');
            break;
        case 'read_message':
            db_exec('UPDATE contact_messages SET is_read = 1 WHERE id = ?', [$id]);
            break;
        case 'delete_message':
            db_exec('DELETE FROM contact_messages WHERE id = ?', [$id]);
            flash('Message deleted.');
            break;
    }
    redirect('admin.php?tab=' . $tab);
}

/* ---------- Data for each tab ---------- */
$stats = db_one("
    SELECT COUNT(*) AS total,
           SUM(status = 'open')     AS open_items,
           SUM(status = 'resolved') AS resolved,
           SUM(status = 'archived') AS archived,
           SUM(type = 'lost')       AS lost,
           SUM(type = 'found')      AS found
    FROM items");
$userCount     = (int) db_value('SELECT COUNT(*) FROM users');
$pendingClaims = (int) db_value("SELECT COUNT(*) FROM claims WHERE status = 'pending'");
$unread        = (int) db_value('SELECT COUNT(*) FROM contact_messages WHERE is_read = 0');
$recoveryRate  = $stats['total'] ? round($stats['resolved'] / $stats['total'] * 100) : 0;

$byCategory = db_all("SELECT category, COUNT(*) AS n, SUM(status = 'resolved') AS returned FROM items GROUP BY category ORDER BY n DESC");
$maxCat     = max(array_column($byCategory, 'n') ?: [1]);
$byLocation = db_all("SELECT location, COUNT(*) AS n FROM items GROUP BY location ORDER BY n DESC LIMIT 5");

$itemFilter = in_array($_GET['status'] ?? '', ['open', 'resolved', 'archived'], true) ? $_GET['status'] : '';
$allItems = $tab === 'items' ? db_all(
    'SELECT i.*, u.username, (SELECT COUNT(*) FROM claims c WHERE c.item_id = i.item_id) AS claim_count
     FROM items i JOIN users u ON u.user_id = i.user_id ' . ($itemFilter ? 'WHERE i.status = ? ' : '') . 'ORDER BY i.created_at DESC',
    $itemFilter ? [$itemFilter] : []
) : [];
$users = $tab === 'users' ? db_all(
    'SELECT u.*, (SELECT COUNT(*) FROM items i WHERE i.user_id = u.user_id) AS item_count FROM users u ORDER BY u.created_at DESC'
) : [];
$messages = $tab === 'messages' ? db_all('SELECT * FROM contact_messages ORDER BY is_read ASC, created_at DESC') : [];

function admin_btn(string $action, int $id, string $label, string $class, string $confirm = ''): string
{
    $js = $confirm ? ' onsubmit="return confirm(\'' . e($confirm) . '\')"' : '';
    return '<form method="post" class="inline"' . $js . '>' . csrf_field()
         . '<input type="hidden" name="id" value="' . $id . '"><button name="action" value="' . $action . '" class="btn ' . $class . ' btn-sm">' . $label . '</button></form>';
}

function item_btn(string $action, int $id, string $label, string $class, string $confirm = ''): string
{
    $js = $confirm ? ' onsubmit="return confirm(\'' . e($confirm) . '\')"' : '';
    return '<form method="post" action="item_action.php" class="inline"' . $js . '>' . csrf_field()
         . '<input type="hidden" name="id" value="' . $id . '"><input type="hidden" name="back" value="admin.php?tab=items">'
         . '<button name="action" value="' . $action . '" class="btn ' . $class . ' btn-sm">' . $label . '</button></form>';
}

$pageTitle = 'Admin Panel';
require __DIR__ . '/includes/header.php';
?>
<div class="container">
    <div class="page-head">
        <div>
            <h1>🛡️ Admin Panel</h1>
            <p class="muted">Manage reports, users and messages.</p>
        </div>
        <a class="btn btn-ghost" href="<?= e(getenv('PMA_URL') ?: 'http://localhost:8081') ?>" target="_blank" rel="noopener">Open phpMyAdmin ↗</a>
    </div>

    <div class="tabs">
        <a href="?tab=overview" class="<?= $tab === 'overview' ? 'active' : '' ?>">Overview</a>
        <a href="?tab=items" class="<?= $tab === 'items' ? 'active' : '' ?>">Items (<?= (int) $stats['total'] ?>)</a>
        <a href="?tab=users" class="<?= $tab === 'users' ? 'active' : '' ?>">Users (<?= $userCount ?>)</a>
        <a href="?tab=messages" class="<?= $tab === 'messages' ? 'active' : '' ?>">Messages <?php if ($unread): ?><span class="badge"><?= $unread ?></span><?php endif; ?></a>
    </div>

<?php if ($tab === 'overview'): ?>
    <section class="dash-stats">
        <div class="dash-stat"><span>📦</span><div><strong><?= (int) $stats['total'] ?></strong><small>Total reports</small></div></div>
        <div class="dash-stat"><span>🔓</span><div><strong><?= (int) $stats['open_items'] ?></strong><small>Open cases</small></div></div>
        <div class="dash-stat"><span>✅</span><div><strong><?= $recoveryRate ?>%</strong><small>Recovery rate</small></div></div>
        <div class="dash-stat highlight"><span>⏳</span><div><strong><?= $pendingClaims ?></strong><small>Pending claims</small></div></div>
    </section>
    <div class="grid-2 gap-lg">
        <div class="card">
            <h2>Reports by category</h2>
            <?php foreach ($byCategory as $c): ?>
                <div class="bar-row">
                    <span><?= category_icon($c['category']) ?> <?= e($c['category']) ?></span>
                    <div class="bar"><div style="width: <?= round($c['n'] / $maxCat * 100) ?>%"></div></div>
                    <strong><?= (int) $c['n'] ?></strong>
                </div>
            <?php endforeach; ?>
            <?php if (!$byCategory): ?><p class="muted">No data yet.</p><?php endif; ?>
        </div>
        <div class="card">
            <h2>Hot spots</h2>
            <p class="small muted">Locations with the most reports</p>
            <ol class="rank-list">
                <?php foreach ($byLocation as $l): ?>
                    <li><span>📍 <?= e($l['location']) ?></span><strong><?= (int) $l['n'] ?></strong></li>
                <?php endforeach; ?>
            </ol>
            <h2 class="mt">Lost vs Found</h2>
            <div class="split-bar">
                <?php $lostPct = $stats['total'] ? round($stats['lost'] / $stats['total'] * 100) : 50; ?>
                <div class="split-lost" style="width: <?= $lostPct ?>%">Lost <?= (int) $stats['lost'] ?></div>
                <div class="split-found" style="width: <?= 100 - $lostPct ?>%">Found <?= (int) $stats['found'] ?></div>
            </div>
        </div>
    </div>

<?php elseif ($tab === 'items'): ?>
    <div class="filter-bar compact">
        <?php foreach (['' => 'All', 'open' => 'Open', 'resolved' => 'Returned', 'archived' => 'Archived'] as $k => $label): ?>
            <a href="?tab=items<?= $k ? '&status=' . $k : '' ?>" class="chip <?= $itemFilter === $k ? 'active' : '' ?>"><?= $label ?></a>
        <?php endforeach; ?>
    </div>
    <div class="card table-card">
        <div class="table-wrap">
            <table>
                <thead><tr><th>#</th><th>Item</th><th>Type</th><th>Posted by</th><th>Claims</th><th>Status</th><th>Actions</th></tr></thead>
                <tbody>
                <?php foreach ($allItems as $i): ?>
                    <tr>
                        <td class="muted"><?= (int) $i['item_id'] ?></td>
                        <td><a class="strong" href="item.php?id=<?= (int) $i['item_id'] ?>"><?= e($i['title']) ?></a><br><small class="muted"><?= e($i['category']) ?> · <?= e(time_ago($i['created_at'])) ?></small></td>
                        <td><span class="type-badge static type-<?= e($i['type']) ?>"><?= strtoupper($i['type']) ?></span></td>
                        <td>@<?= e($i['username']) ?></td>
                        <td><?= (int) $i['claim_count'] ?></td>
                        <td><span class="status-pill status-<?= e($i['status']) ?>"><?= ['open' => 'Open', 'resolved' => 'Returned', 'archived' => 'Archived'][$i['status']] ?></span></td>
                        <td class="nowrap">
                            <?= $i['status'] === 'archived' ? item_btn('reopen', (int) $i['item_id'], 'Restore', 'btn-ghost') : item_btn('archive', (int) $i['item_id'], 'Archive', 'btn-ghost') ?>
                            <?= item_btn('delete', (int) $i['item_id'], 'Delete', 'btn-danger', 'Delete this item permanently?') ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$allItems): ?><tr><td colspan="7" class="muted center">No items.</td></tr><?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

<?php elseif ($tab === 'users'): ?>
    <div class="card table-card">
        <div class="table-wrap">
            <table>
                <thead><tr><th>User</th><th>Email</th><th>Phone</th><th>Reports</th><th>Role</th><th>Joined</th><th>Actions</th></tr></thead>
                <tbody>
                <?php foreach ($users as $u): $self = (int) $u['user_id'] === (int) $me['user_id']; ?>
                    <tr>
                        <td><strong><?= e($u['full_name']) ?></strong><br><small class="muted">@<?= e($u['username']) ?></small></td>
                        <td><?= e($u['email']) ?></td>
                        <td><?= e($u['phone'] ?: '-') ?></td>
                        <td><?= (int) $u['item_count'] ?></td>
                        <td><span class="status-pill <?= $u['role'] === 'admin' ? 'status-open' : 'status-archived' ?>"><?= ucfirst($u['role']) ?></span></td>
                        <td class="nowrap"><?= e(nice_date($u['created_at'])) ?></td>
                        <td class="nowrap">
                            <?php if ($self): ?>
                                <span class="muted small">(you)</span>
                            <?php else: ?>
                                <?= $u['role'] === 'admin' ? admin_btn('make_user', (int) $u['user_id'], 'Remove admin', 'btn-ghost') : admin_btn('make_admin', (int) $u['user_id'], 'Make admin', 'btn-ghost') ?>
                                <?= admin_btn('delete_user', (int) $u['user_id'], 'Delete', 'btn-danger', 'Delete this user AND all their posts and claims?') ?>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

<?php else: ?>
    <?php if (!$messages): ?>
        <div class="empty-state"><span>📭</span><h3>No messages</h3></div>
    <?php endif; ?>
    <?php foreach ($messages as $m): ?>
        <div class="card message <?= $m['is_read'] ? '' : 'unread' ?>">
            <div class="claim-head">
                <div><strong><?= e($m['subject'] ?: '(no subject)') ?></strong><br><small class="muted">From <?= e($m['name']) ?> &lt;<?= e($m['email']) ?>&gt; · <?= e(time_ago($m['created_at'])) ?></small></div>
                <div class="nowrap">
                    <?php if (!$m['is_read']): ?><?= admin_btn('read_message', (int) $m['id'], 'Mark as read', 'btn-ghost') ?><?php endif; ?>
                    <a class="btn btn-ghost btn-sm" href="mailto:<?= e($m['email']) ?>?subject=<?= e(rawurlencode('Re: ' . ($m['subject'] ?: 'Your message to ReClaim'))) ?>">Reply</a>
                    <?= admin_btn('delete_message', (int) $m['id'], 'Delete', 'btn-danger', 'Delete this message?') ?>
                </div>
            </div>
            <p><?= nl2br(e($m['message'])) ?></p>
        </div>
    <?php endforeach; ?>
<?php endif; ?>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
