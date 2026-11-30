<?php
/**
 * Claim actions (POST only):
 *   create  - send a claim / "I found it" response
 *   approve - poster/admin accepts a claim → item becomes "resolved"
 *   reject  - poster/admin declines a claim
 *   cancel  - claimant withdraws a pending claim
 */
require __DIR__ . '/includes/functions.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('dashboard.php');
}
verify_csrf();

$me     = current_user();
$action = $_POST['action'] ?? '';

/* ---------- create ---------- */
if ($action === 'create') {
    $itemId  = (int) ($_POST['item_id'] ?? 0);
    $message = trim($_POST['message'] ?? '');
    $contact = trim($_POST['contact'] ?? '');
    $item    = db_one('SELECT i.*, u.email AS owner_email, u.full_name AS owner_name FROM items i JOIN users u ON u.user_id = i.user_id WHERE item_id = ?', [$itemId]);

    if (!$item || $item['status'] !== 'open') {
        flash('This item is no longer accepting claims.', 'error');
        redirect('items.php');
    }
    if ((int) $item['user_id'] === (int) $me['user_id']) {
        flash("You can't claim your own post.", 'error');
        redirect('item.php?id=' . $itemId);
    }
    if (mb_strlen($message) < 15 || $contact === '') {
        flash('Please write at least 15 characters of details and how to contact you.', 'error');
        redirect('item.php?id=' . $itemId);
    }
    if (db_value("SELECT COUNT(*) FROM claims WHERE item_id = ? AND user_id = ? AND status IN ('pending','approved')", [$itemId, $me['user_id']])) {
        flash('You already have an active claim on this item.', 'warning');
        redirect('item.php?id=' . $itemId);
    }

    db_exec('INSERT INTO claims (item_id, user_id, message, contact) VALUES (?, ?, ?, ?)',
        [$itemId, $me['user_id'], mb_substr($message, 0, 1000), mb_substr($contact, 0, 120)]);

    $what = $item['type'] === 'found' ? 'claims to be the owner of' : 'says they found';
    send_mail($item['owner_email'], "New response on \"{$item['title']}\"",
        "Hi {$item['owner_name']},\n\n{$me['full_name']} {$what} your posted item \"{$item['title']}\".\n\n"
        . "Their message:\n\"{$message}\"\n\nReview it here: " . app_url('item.php?id=' . $itemId) . "\n\n- ReClaim");

    flash($item['type'] === 'found'
        ? 'Claim submitted! The finder will review it and you\'ll get an email.'
        : 'Thanks for helping! The owner has been notified.');
    redirect('item.php?id=' . $itemId);
}

/* ---------- approve / reject / cancel need an existing claim ---------- */
$claim = db_one(
    'SELECT c.*, i.user_id AS owner_id, i.title, i.type, i.status AS item_status,
            cu.email AS claimant_email, cu.full_name AS claimant_name,
            ou.full_name AS owner_name, ou.email AS owner_email, ou.phone AS owner_phone
     FROM claims c
     JOIN items i  ON i.item_id = c.item_id
     JOIN users cu ON cu.user_id = c.user_id
     JOIN users ou ON ou.user_id = i.user_id
     WHERE c.claim_id = ?',
    [(int) ($_POST['claim_id'] ?? 0)]
);
if (!$claim) {
    flash('Claim not found.', 'error');
    redirect('dashboard.php');
}
$back = 'item.php?id=' . $claim['item_id'];
$canReview = (int) $claim['owner_id'] === (int) $me['user_id'] || is_admin();

if ($action === 'cancel') {
    if ((int) $claim['user_id'] !== (int) $me['user_id'] || $claim['status'] !== 'pending') {
        flash('You can only cancel your own pending claim.', 'error');
    } else {
        db_exec('DELETE FROM claims WHERE claim_id = ?', [$claim['claim_id']]);
        flash('Your claim was cancelled.');
    }
    redirect($back);
}

if (!$canReview || $claim['status'] !== 'pending' || $claim['item_status'] !== 'open') {
    flash('This claim can no longer be changed.', 'error');
    redirect($back);
}

if ($action === 'approve') {
    // All 3 changes succeed together or not at all (TRANSACTION)
    global $conn;
    $conn->begin_transaction();
    try {
        db_exec("UPDATE claims SET status = 'approved' WHERE claim_id = ?", [$claim['claim_id']]);
        db_exec("UPDATE claims SET status = 'rejected' WHERE item_id = ? AND claim_id <> ? AND status = 'pending'", [$claim['item_id'], $claim['claim_id']]);
        db_exec("UPDATE items SET status = 'resolved' WHERE item_id = ?", [$claim['item_id']]);
        $conn->commit();
    } catch (Throwable $e) {
        $conn->rollback();
        throw $e;
    }

    send_mail($claim['claimant_email'], "Your claim for \"{$claim['title']}\" was approved 🎉",
        "Hi {$claim['claimant_name']},\n\nGood news! {$claim['owner_name']} approved your response about \"{$claim['title']}\".\n\n"
        . "Contact them to arrange the hand-over:\nEmail: {$claim['owner_email']}\n"
        . ($claim['owner_phone'] ? "Phone: {$claim['owner_phone']}\n" : '')
        . "\n" . app_url($back) . "\n\n- ReClaim");
    flash('Claim approved and the item is marked as returned. 🎉');
}

if ($action === 'reject') {
    db_exec("UPDATE claims SET status = 'rejected' WHERE claim_id = ?", [$claim['claim_id']]);
    send_mail($claim['claimant_email'], "Update on \"{$claim['title']}\"",
        "Hi {$claim['claimant_name']},\n\nYour response about \"{$claim['title']}\" was not approved by the poster. "
        . "If you believe it's yours, you can send a new claim with more details:\n" . app_url($back) . "\n\n- ReClaim");
    flash('Claim declined.');
}

redirect($back);
