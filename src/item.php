<?php
/**
 * Item details + claim form (for others) + claim review (for the poster/admin).
 */
require __DIR__ . '/includes/functions.php';

$id   = (int) ($_GET['id'] ?? 0);
$item = db_one(
    'SELECT i.*, u.full_name AS poster_name, u.email AS poster_email, u.phone AS poster_phone
     FROM items i JOIN users u ON u.user_id = i.user_id WHERE i.item_id = ?',
    [$id]
);

$me       = current_user();
$isOwner  = $me && $item && (int) $item['user_id'] === (int) $me['user_id'];
$canManage = $isOwner || is_admin();

// Archived items are only visible to their owner and admins
if (!$item || ($item['status'] === 'archived' && !$canManage)) {
    http_response_code(404);
    $pageTitle = 'Item not found';
    require __DIR__ . '/includes/header.php';
    echo '<div class="container"><div class="empty-state"><span>🤷</span><h3>Item not found</h3><p>It may have been removed.</p><a class="btn btn-primary" href="items.php">Browse items</a></div></div>';
    require __DIR__ . '/includes/footer.php';
    exit;
}

$isLost   = $item['type'] === 'lost';
$myClaim  = $me && !$isOwner ? db_one('SELECT * FROM claims WHERE item_id = ? AND user_id = ? ORDER BY claim_id DESC LIMIT 1', [$id, $me['user_id']]) : null;
$claims   = $canManage ? db_all(
    "SELECT c.*, u.full_name, u.email FROM claims c JOIN users u ON u.user_id = c.user_id
     WHERE c.item_id = ? ORDER BY FIELD(c.status, 'pending', 'approved', 'rejected'), c.created_at DESC",
    [$id]
) : [];
$claimCount = (int) db_value('SELECT COUNT(*) FROM claims WHERE item_id = ?', [$id]);

$pageTitle = $item['title'];
require __DIR__ . '/includes/header.php';
?>
<div class="container">
    <a href="items.php?type=<?= e($item['type']) ?>" class="back-link">← Back to <?= $isLost ? 'lost' : 'found' ?> items</a>

    <div class="detail-grid">
        <div class="detail-media">
            <?php if ($item['image']): ?>
                <img src="uploads/<?= e($item['image']) ?>" alt="<?= e($item['title']) ?>">
            <?php else: ?>
                <div class="media-placeholder"><span><?= category_icon($item['category']) ?></span><small>No photo provided</small></div>
            <?php endif; ?>
        </div>

        <div class="detail-info card">
            <div class="badges">
                <span class="type-badge static type-<?= e($item['type']) ?>"><?= $isLost ? 'LOST' : 'FOUND' ?></span>
                <span class="status-pill status-<?= e($item['status']) ?>">
                    <?= ['open' => 'Open', 'resolved' => '✓ Returned to owner', 'archived' => 'Archived'][$item['status']] ?>
                </span>
            </div>
            <h1><?= e($item['title']) ?></h1>

            <dl class="facts">
                <div><dt>Category</dt><dd><?= category_icon($item['category']) ?> <?= e($item['category']) ?></dd></div>
                <div><dt><?= $isLost ? 'Last seen at' : 'Found at' ?></dt><dd>📍 <?= e($item['location']) ?></dd></div>
                <div><dt><?= $isLost ? 'Date lost' : 'Date found' ?></dt><dd>📅 <?= e(nice_date($item['date_occurred'])) ?></dd></div>
                <div><dt>Posted by</dt><dd>👤 <?= e($item['poster_name']) ?> · <?= e(time_ago($item['created_at'])) ?></dd></div>
            </dl>

            <h3>Description</h3>
            <p class="description"><?= nl2br(e($item['description'])) ?></p>
            <p class="small muted"><?= $claimCount ?> response<?= $claimCount === 1 ? '' : 's' ?> so far</p>

            <?php if ($canManage): ?>
                <div class="owner-actions">
                    <a class="btn btn-ghost btn-sm" href="report.php?id=<?= $id ?>">✏️ Edit</a>
                    <?php if ($item['status'] === 'open'): ?>
                        <?= action_button($id, 'resolve', '✅ Mark as returned', 'btn-success') ?>
                        <?= action_button($id, 'archive', '📦 Archive', 'btn-ghost') ?>
                    <?php else: ?>
                        <?= action_button($id, 'reopen', '↩️ Reopen', 'btn-ghost') ?>
                    <?php endif; ?>
                    <?= action_button($id, 'delete', '🗑️ Delete', 'btn-danger', 'Delete this item permanently? This cannot be undone.') ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <?php /* ---------- Section for OTHER users: send a claim ---------- */ ?>
    <?php if (!$isOwner): ?>
        <section class="card claim-box">
            <?php if ($item['status'] !== 'open'): ?>
                <h2>This case is closed</h2>
                <p class="muted">This item has already been returned to its owner. 🎉</p>

            <?php elseif (!$me): ?>
                <h2><?= $isLost ? 'Did you find this item?' : 'Is this yours?' ?></h2>
                <p class="muted">Log in to send a <?= $isLost ? 'message to the owner' : 'claim with proof of ownership' ?>.</p>
                <a class="btn btn-primary" href="login.php?next=<?= e(urlencode('item.php?id=' . $id)) ?>">Log in to respond</a>

            <?php elseif ($myClaim && $myClaim['status'] !== 'rejected'): ?>
                <h2>Your <?= $isLost ? 'response' : 'claim' ?></h2>
                <div class="claim my-claim">
                    <span class="claim-status claim-<?= e($myClaim['status']) ?>"><?= ucfirst($myClaim['status']) ?></span>
                    <p><?= nl2br(e($myClaim['message'])) ?></p>
                    <small class="muted">Sent <?= e(time_ago($myClaim['created_at'])) ?></small>
                </div>
                <?php if ($myClaim['status'] === 'approved'): ?>
                    <div class="flash flash-success">
                        🎉 Approved! Contact <strong><?= e($item['poster_name']) ?></strong> to arrange the hand-over:
                        <?= e($item['poster_email']) ?><?= $item['poster_phone'] ? ' · ' . e($item['poster_phone']) : '' ?>
                    </div>
                <?php else: ?>
                    <p class="small muted">The poster will review your <?= $isLost ? 'message' : 'claim' ?>. You'll get an email once they respond.</p>
                    <form method="post" action="claim_action.php" onsubmit="return confirm('Cancel your claim?')">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="cancel">
                        <input type="hidden" name="claim_id" value="<?= (int) $myClaim['claim_id'] ?>">
                        <button class="btn btn-ghost btn-sm">Cancel my <?= $isLost ? 'response' : 'claim' ?></button>
                    </form>
                <?php endif; ?>

            <?php else: ?>
                <h2><?= $isLost ? '🙌 I found this item' : '✋ This item is mine' ?></h2>
                <?php if ($myClaim): ?><div class="flash flash-warning">Your previous claim was not approved. You can send a new one with more details.</div><?php endif; ?>
                <p class="muted">
                    <?= $isLost
                        ? 'Tell the owner where you found it and where it is now.'
                        : 'Describe something only the owner would know: marks, contents, wallpaper, serial number…' ?>
                </p>
                <form method="post" action="claim_action.php" class="form">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="create">
                    <input type="hidden" name="item_id" value="<?= $id ?>">
                    <label for="message"><?= $isLost ? 'Details' : 'Proof of ownership' ?></label>
                    <textarea id="message" name="message" rows="4" required minlength="15" maxlength="1000"></textarea>
                    <label for="contact">How can they contact you?</label>
                    <input type="text" id="contact" name="contact" value="<?= e($me['phone'] ?: $me['email']) ?>" required maxlength="120">
                    <button class="btn btn-primary"><?= $isLost ? 'Send to owner' : 'Submit claim' ?></button>
                </form>
            <?php endif; ?>
        </section>
    <?php endif; ?>

    <?php /* ---------- Section for the POSTER / ADMIN: review claims ---------- */ ?>
    <?php if ($canManage): ?>
        <section class="card">
            <h2><?= $isLost ? 'Responses from finders' : 'Ownership claims' ?> (<?= count($claims) ?>)</h2>
            <?php if (!$claims): ?>
                <p class="muted">No responses yet. We'll email you when someone responds.</p>
            <?php endif; ?>
            <?php foreach ($claims as $c): ?>
                <div class="claim">
                    <div class="claim-head">
                        <strong><?= e($c['full_name']) ?></strong>
                        <span class="claim-status claim-<?= e($c['status']) ?>"><?= ucfirst($c['status']) ?></span>
                    </div>
                    <p><?= nl2br(e($c['message'])) ?></p>
                    <small class="muted">📞 <?= e($c['contact']) ?> · ✉️ <?= e($c['email']) ?> · <?= e(time_ago($c['created_at'])) ?></small>
                    <?php if ($c['status'] === 'pending' && $item['status'] === 'open'): ?>
                        <div class="claim-actions">
                            <form method="post" action="claim_action.php">
                                <?= csrf_field() ?>
                                <input type="hidden" name="claim_id" value="<?= (int) $c['claim_id'] ?>">
                                <button name="action" value="approve" class="btn btn-success btn-sm"
                                        onclick="return confirm('Approve this claim? The item will be marked as returned and other pending claims will be declined.')">✅ Approve</button>
                                <button name="action" value="reject" class="btn btn-ghost btn-sm">✖ Decline</button>
                            </form>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </section>
    <?php endif; ?>
</div>
<?php
/** Small POST button for item actions (resolve / archive / reopen / delete). */
function action_button(int $id, string $action, string $label, string $class, string $confirm = ''): string
{
    $onsubmit = $confirm ? ' onsubmit="return confirm(\'' . e($confirm) . '\')"' : '';
    return '<form method="post" action="item_action.php"' . $onsubmit . '>' . csrf_field()
         . '<input type="hidden" name="id" value="' . $id . '"><input type="hidden" name="action" value="' . e($action) . '">'
         . '<button class="btn ' . $class . ' btn-sm">' . $label . '</button></form>';
}
require __DIR__ . '/includes/footer.php';
