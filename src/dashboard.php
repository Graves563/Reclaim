<?php
/**
 * My Dashboard: my reports, responses waiting for my review, and claims I sent.
 */
require __DIR__ . '/includes/functions.php';
require_login();

$me  = current_user();
$uid = $me['user_id'];

$myItems = db_all(
    "SELECT i.*,
            (SELECT COUNT(*) FROM claims c WHERE c.item_id = i.item_id) AS claim_count,
            (SELECT COUNT(*) FROM claims c WHERE c.item_id = i.item_id AND c.status = 'pending') AS pending_count
     FROM items i WHERE i.user_id = ? ORDER BY FIELD(i.status, 'open', 'resolved', 'archived'), i.created_at DESC",
    [$uid]
);

$toReview = db_all(
    "SELECT c.*, i.title, i.type, u.full_name
     FROM claims c JOIN items i ON i.item_id = c.item_id JOIN users u ON u.user_id = c.user_id
     WHERE i.user_id = ? AND c.status = 'pending' AND i.status = 'open'
     ORDER BY c.created_at DESC",
    [$uid]
);

$myClaims = db_all(
    "SELECT c.*, i.title, i.type, i.status AS item_status, i.category
     FROM claims c JOIN items i ON i.item_id = c.item_id
     WHERE c.user_id = ? ORDER BY c.created_at DESC",
    [$uid]
);

$count = fn (string $status) => count(array_filter($myItems, fn ($i) => $i['status'] === $status));
$tab   = in_array($_GET['tab'] ?? '', ['reports', 'review', 'claims'], true) ? $_GET['tab'] : ($toReview ? 'review' : 'reports');

$pageTitle = 'My Dashboard';
require __DIR__ . '/includes/header.php';
?>
<div class="container">
    <div class="page-head">
        <div>
            <h1>Hi, <?= e(explode(' ', $me['full_name'])[0]) ?> 👋</h1>
            <p class="muted">Here's what's happening with your reports and claims.</p>
        </div>
        <div class="head-actions">
            <a href="report.php?type=lost" class="btn btn-lost">😟 Report lost</a>
            <a href="report.php?type=found" class="btn btn-found">🙌 Report found</a>
        </div>
    </div>

    <section class="dash-stats">
        <div class="dash-stat"><span>📝</span><div><strong><?= count($myItems) ?></strong><small>My reports</small></div></div>
        <div class="dash-stat"><span>🔓</span><div><strong><?= $count('open') ?></strong><small>Still open</small></div></div>
        <div class="dash-stat"><span>✅</span><div><strong><?= $count('resolved') ?></strong><small>Returned</small></div></div>
        <div class="dash-stat highlight"><span>📬</span><div><strong><?= count($toReview) ?></strong><small>Waiting for your review</small></div></div>
    </section>

    <div class="tabs">
        <a href="?tab=reports" class="<?= $tab === 'reports' ? 'active' : '' ?>">My reports (<?= count($myItems) ?>)</a>
        <a href="?tab=review" class="<?= $tab === 'review' ? 'active' : '' ?>">To review <?php if ($toReview): ?><span class="badge"><?= count($toReview) ?></span><?php endif; ?></a>
        <a href="?tab=claims" class="<?= $tab === 'claims' ? 'active' : '' ?>">My claims (<?= count($myClaims) ?>)</a>
    </div>

    <?php if ($tab === 'reports'): ?>
        <?php if (!$myItems): ?>
            <div class="empty-state"><span>📝</span><h3>You haven't reported anything yet</h3><p>Lost or found something? Post it now.</p><a href="report.php" class="btn btn-primary">Report an item</a></div>
        <?php else: ?>
            <div class="card table-card">
                <div class="table-wrap">
                    <table>
                        <thead><tr><th>Item</th><th>Type</th><th>Date</th><th>Responses</th><th>Status</th><th></th></tr></thead>
                        <tbody>
                        <?php foreach ($myItems as $i): ?>
                            <tr>
                                <td><a href="item.php?id=<?= (int) $i['item_id'] ?>" class="strong"><?= category_icon($i['category']) ?> <?= e($i['title']) ?></a><br><small class="muted">📍 <?= e($i['location']) ?></small></td>
                                <td><span class="type-badge static type-<?= e($i['type']) ?>"><?= strtoupper($i['type']) ?></span></td>
                                <td class="nowrap"><?= e(nice_date($i['date_occurred'])) ?></td>
                                <td><?= (int) $i['claim_count'] ?><?php if ($i['pending_count']): ?> <span class="badge"><?= (int) $i['pending_count'] ?> new</span><?php endif; ?></td>
                                <td><span class="status-pill status-<?= e($i['status']) ?>"><?= ['open' => 'Open', 'resolved' => 'Returned', 'archived' => 'Archived'][$i['status']] ?></span></td>
                                <td class="nowrap"><a href="item.php?id=<?= (int) $i['item_id'] ?>" class="btn btn-ghost btn-sm">View</a> <a href="report.php?id=<?= (int) $i['item_id'] ?>" class="btn btn-ghost btn-sm">Edit</a></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php endif; ?>

    <?php elseif ($tab === 'review'): ?>
        <?php if (!$toReview): ?>
            <div class="empty-state"><span>📭</span><h3>Nothing to review</h3><p>When someone claims your found item or says they found your lost item, it will appear here.</p></div>
        <?php else: ?>
            <?php foreach ($toReview as $c): ?>
                <div class="card claim review-card">
                    <div class="claim-head">
                        <div>
                            <strong><?= e($c['full_name']) ?></strong>
                            <?= $c['type'] === 'found' ? 'claims to own' : 'says they found' ?>
                            <a href="item.php?id=<?= (int) $c['item_id'] ?>"><?= e($c['title']) ?></a>
                        </div>
                        <small class="muted"><?= e(time_ago($c['created_at'])) ?></small>
                    </div>
                    <p><?= nl2br(e($c['message'])) ?></p>
                    <small class="muted">📞 <?= e($c['contact']) ?></small>
                    <div class="claim-actions">
                        <form method="post" action="claim_action.php">
                            <?= csrf_field() ?>
                            <input type="hidden" name="claim_id" value="<?= (int) $c['claim_id'] ?>">
                            <button name="action" value="approve" class="btn btn-success btn-sm" onclick="return confirm('Approve this claim? The item will be marked as returned.')">✅ Approve</button>
                            <button name="action" value="reject" class="btn btn-ghost btn-sm">✖ Decline</button>
                            <a href="item.php?id=<?= (int) $c['item_id'] ?>" class="btn btn-ghost btn-sm">Open item</a>
                        </form>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>

    <?php else: ?>
        <?php if (!$myClaims): ?>
            <div class="empty-state"><span>🔍</span><h3>No claims yet</h3><p>Browse found items to see if someone picked up your belongings.</p><a href="items.php?type=found" class="btn btn-primary">Browse found items</a></div>
        <?php else: ?>
            <div class="card table-card">
                <div class="table-wrap">
                    <table>
                        <thead><tr><th>Item</th><th>Your message</th><th>Sent</th><th>Status</th></tr></thead>
                        <tbody>
                        <?php foreach ($myClaims as $c): ?>
                            <tr>
                                <td><a href="item.php?id=<?= (int) $c['item_id'] ?>" class="strong"><?= category_icon($c['category']) ?> <?= e($c['title']) ?></a><br><small class="muted"><?= $c['type'] === 'found' ? 'Ownership claim' : 'Found-it response' ?></small></td>
                                <td class="clip"><?= e(mb_strimwidth($c['message'], 0, 90, '…')) ?></td>
                                <td class="nowrap"><?= e(time_ago($c['created_at'])) ?></td>
                                <td><span class="claim-status claim-<?= e($c['status']) ?>"><?= ucfirst($c['status']) ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
