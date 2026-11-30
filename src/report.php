<?php
/**
 * Report a lost/found item (report.php?type=lost) or edit one (report.php?id=5).
 */
require __DIR__ . '/includes/functions.php';
require_login();

$me     = current_user();
$editId = (int) ($_GET['id'] ?? 0);
$errors = [];
$item   = [
    'type' => in_array($_GET['type'] ?? '', ['lost', 'found'], true) ? $_GET['type'] : 'lost',
    'title' => '', 'category' => '', 'description' => '', 'location' => '',
    'date_occurred' => date('Y-m-d'), 'image' => null,
];

if ($editId) {
    $item = db_one('SELECT * FROM items WHERE item_id = ?', [$editId]);
    if (!$item || ((int) $item['user_id'] !== (int) $me['user_id'] && !is_admin())) {
        flash('Item not found.', 'error');
        redirect('dashboard.php');
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    foreach (['type', 'title', 'category', 'description', 'location', 'date_occurred'] as $f) {
        $item[$f] = trim($_POST[$f] ?? '');
    }

    if (!in_array($item['type'], ['lost', 'found'], true))   $errors[] = 'Choose whether the item was lost or found.';
    if ($item['title'] === '' || mb_strlen($item['title']) > 120) $errors[] = 'Item name is required (max 120 characters).';
    if (!array_key_exists($item['category'], CATEGORIES))   $errors[] = 'Choose a category.';
    if (mb_strlen($item['description']) < 10)               $errors[] = 'Please describe the item (at least 10 characters).';
    if ($item['location'] === '')                           $errors[] = 'Location is required.';
    $d = DateTime::createFromFormat('Y-m-d', $item['date_occurred']);
    if (!$d || $d->format('Y-m-d') !== $item['date_occurred'] || $item['date_occurred'] > date('Y-m-d')) {
        $errors[] = 'Enter a valid date (not in the future).';
    }

    $newImage = null;
    if (!$errors) {
        try {
            $newImage = save_upload($_FILES['image'] ?? []);
        } catch (RuntimeException $ex) {
            $errors[] = $ex->getMessage();
        }
    }

    if (!$errors) {
        $removeImage = !empty($_POST['remove_image']);
        $image = $newImage ?? ($removeImage ? null : ($item['image'] ?? null));
        if (($newImage || $removeImage) && !empty($item['image'])) {
            delete_upload($item['image']);
        }

        $values = [$item['type'], $item['title'], $item['category'], $item['description'],
                   mb_substr($item['location'], 0, 120), $item['date_occurred'], $image];

        if ($editId) {
            db_exec('UPDATE items SET type = ?, title = ?, category = ?, description = ?, location = ?, date_occurred = ?, image = ? WHERE item_id = ?',
                [...$values, $editId]);
            flash('Changes saved.');
            redirect('item.php?id=' . $editId);
        }

        db_exec('INSERT INTO items (type, title, category, description, location, date_occurred, image, user_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
            [...$values, $me['user_id']]);
        $newId = db_last_id();
        flash($item['type'] === 'lost'
            ? 'Your lost item report is posted. We\'ll email you when someone responds.'
            : 'Thank you! Your found item is posted so the owner can claim it.');
        redirect('item.php?id=' . $newId);
    }
}

$pageTitle = $editId ? 'Edit Report' : 'Report an Item';
require __DIR__ . '/includes/header.php';
?>
<div class="container narrow">
    <a href="<?= $editId ? 'item.php?id=' . $editId : 'items.php' ?>" class="back-link">← Back</a>
    <div class="card">
        <h1><?= $editId ? 'Edit report' : 'Report an item' ?></h1>
        <p class="muted">The more details you give, the easier it is to match the item with its owner.</p>

        <?php foreach ($errors as $err): ?><div class="flash flash-error"><?= e($err) ?></div><?php endforeach; ?>

        <form method="post" enctype="multipart/form-data" class="form">
            <?= csrf_field() ?>

            <div class="type-choice">
                <input type="radio" name="type" id="t-lost" value="lost" <?= $item['type'] === 'lost' ? 'checked' : '' ?>>
                <label for="t-lost"><span>😟</span><strong>I lost something</strong><small>Ask the community for help</small></label>
                <input type="radio" name="type" id="t-found" value="found" <?= $item['type'] === 'found' ? 'checked' : '' ?>>
                <label for="t-found"><span>🙌</span><strong>I found something</strong><small>Help it get back to its owner</small></label>
            </div>

            <label for="title">Item name *</label>
            <input type="text" id="title" name="title" value="<?= e($item['title']) ?>" maxlength="120" placeholder="e.g. Black Samsung phone" required>

            <div class="grid-2">
                <div>
                    <label for="category">Category *</label>
                    <select id="category" name="category" required>
                        <option value="">Select a category</option>
                        <?php foreach (CATEGORIES as $cat => $icon): ?>
                            <option value="<?= e($cat) ?>" <?= $cat === $item['category'] ? 'selected' : '' ?>><?= $icon ?> <?= e($cat) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label for="date_occurred">Date lost / found *</label>
                    <input type="date" id="date_occurred" name="date_occurred" value="<?= e($item['date_occurred']) ?>" max="<?= date('Y-m-d') ?>" required>
                </div>
            </div>

            <label for="location">Location *</label>
            <input type="text" id="location" name="location" list="locations" value="<?= e($item['location']) ?>" maxlength="120" placeholder="Where was it lost or found?" required>
            <datalist id="locations">
                <?php foreach (LOCATIONS as $loc): ?><option value="<?= e($loc) ?>"><?php endforeach; ?>
            </datalist>

            <label for="description">Description *</label>
            <textarea id="description" name="description" rows="5" placeholder="Color, brand, size, distinguishing marks… (Tip for found items: keep one secret detail so you can verify the real owner.)" required><?= e($item['description']) ?></textarea>

            <label for="image">Photo <span class="muted">(optional, JPG/PNG/WEBP, max 3 MB)</span></label>
            <?php if (!empty($item['image'])): ?>
                <div class="current-image">
                    <img src="uploads/<?= e($item['image']) ?>" alt="">
                    <label class="check"><input type="checkbox" name="remove_image" value="1"> Remove current photo</label>
                </div>
            <?php endif; ?>
            <input type="file" id="image" name="image" accept="image/jpeg,image/png,image/webp,image/gif" onchange="previewImage(this)">
            <img id="preview" class="image-preview" alt="" hidden>

            <button class="btn btn-primary btn-block"><?= $editId ? 'Save changes' : 'Post report' ?></button>
        </form>
    </div>
</div>
<script>
function previewImage(input) {
    const img = document.getElementById('preview');
    if (input.files && input.files[0]) {
        img.src = URL.createObjectURL(input.files[0]);
        img.hidden = false;
    }
}
</script>
<?php require __DIR__ . '/includes/footer.php'; ?>
