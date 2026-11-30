<?php
/**
 * Item actions by the poster or an admin (POST only):
 * resolve (mark as returned) · reopen · archive · delete
 */
require __DIR__ . '/includes/functions.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('dashboard.php');
}
verify_csrf();

$id   = (int) ($_POST['id'] ?? 0);
$item = db_one('SELECT * FROM items WHERE item_id = ?', [$id]);

if (!$item || ((int) $item['user_id'] !== (int) current_user()['user_id'] && !is_admin())) {
    flash('Item not found or you are not allowed to change it.', 'error');
    redirect('dashboard.php');
}

switch ($_POST['action'] ?? '') {
    case 'resolve':
        db_exec("UPDATE items SET status = 'resolved' WHERE item_id = ?", [$id]);
        flash('Marked as returned. Thanks for using ReClaim! 🎉');
        break;
    case 'reopen':
        db_exec("UPDATE items SET status = 'open' WHERE item_id = ?", [$id]);
        flash('Item reopened.');
        break;
    case 'archive':
        db_exec("UPDATE items SET status = 'archived' WHERE item_id = ?", [$id]);
        flash('Item archived. It is now hidden from the public list.');
        break;
    case 'delete':
        db_exec('DELETE FROM items WHERE item_id = ?', [$id]);   // claims are deleted automatically (ON DELETE CASCADE)
        delete_upload($item['image']);
        flash('Item deleted.');
        redirect(safe_local_url($_POST['back'] ?? '', 'dashboard.php'));
}

redirect(safe_local_url($_POST['back'] ?? '', 'item.php?id=' . $id));
