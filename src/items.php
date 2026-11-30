<?php
/**
 * Browse / search lost and found items (public).
 */
require __DIR__ . '/includes/functions.php';

$q        = trim($_GET['q'] ?? '');
$type     = in_array($_GET['type'] ?? '', ['lost', 'found'], true) ? $_GET['type'] : '';
$category = array_key_exists($_GET['category'] ?? '', CATEGORIES) ? $_GET['category'] : '';
$status   = ($_GET['status'] ?? 'open') === 'all' ? 'all' : (($_GET['status'] ?? '') === 'resolved' ? 'resolved' : 'open');
$sort     = ($_GET['sort'] ?? '') === 'oldest' ? 'oldest' : 'newest';
$page     = max(1, (int) ($_GET['page'] ?? 1));
$perPage  = 12;

// Build the WHERE clause from the filters (values go in $params → prepared statement)
$where  = [];
$params = [];
$where[] = $status === 'all' ? "status IN ('open','resolved')" : 'status = ?';
if ($status !== 'all') $params[] = $status;
if ($type)     { $where[] = 'type = ?';     $params[] = $type; }
if ($category) { $where[] = 'category = ?'; $params[] = $category; }
if ($q !== '') {
    $where[] = '(title LIKE ? OR description LIKE ? OR location LIKE ?)';
    array_push($params, "%$q%", "%$q%", "%$q%");
}
$whereSql = 'WHERE ' . implode(' AND ', $where);

$total = (int) db_value("SELECT COUNT(*) FROM items $whereSql", $params);
$pages = max(1, (int) ceil($total / $perPage));
$page  = min($page, $pages);
$order = $sort === 'oldest' ? 'created_at ASC' : 'created_at DESC';
$items = db_all("SELECT * FROM items $whereSql ORDER BY $order LIMIT $perPage OFFSET " . (($page - 1) * $perPage), $params);

/** Keep current filters when building links */
function filter_url(array $changes): string
{
    $query = array_merge($_GET, $changes);
    return 'items.php?' . http_build_query(array_filter($query, fn ($v) => $v !== '' && $v !== null));
}

$pageTitle = 'Browse Items';
require __DIR__ . '/includes/header.php';
?>
<div class="container">
    <div class="page-head">
        <div>
            <h1>Browse Items</h1>
            <p class="muted"><?= $total ?> item<?= $total === 1 ? '' : 's' ?> found</p>
        </div>
        <a href="report.php" class="btn btn-primary">+ Report an item</a>
    </div>

    <div class="tabs">
        <a href="<?= e(filter_url(['type' => '', 'page' => ''])) ?>" class="<?= $type === '' ? 'active' : '' ?>">All</a>
        <a href="<?= e(filter_url(['type' => 'lost', 'page' => ''])) ?>" class="<?= $type === 'lost' ? 'active' : '' ?>">😟 Lost</a>
        <a href="<?= e(filter_url(['type' => 'found', 'page' => ''])) ?>" class="<?= $type === 'found' ? 'active' : '' ?>">🙌 Found</a>
    </div>

    <form class="filter-bar" method="get">
        <?php if ($type): ?><input type="hidden" name="type" value="<?= e($type) ?>"><?php endif; ?>
        <input type="search" name="q" value="<?= e($q) ?>" placeholder="Search title, description or location…">
        <select name="category">
            <option value="">All categories</option>
            <?php foreach (CATEGORIES as $cat => $icon): ?>
                <option value="<?= e($cat) ?>" <?= $cat === $category ? 'selected' : '' ?>><?= $icon ?> <?= e($cat) ?></option>
            <?php endforeach; ?>
        </select>
        <select name="status">
            <option value="open" <?= $status === 'open' ? 'selected' : '' ?>>Still open</option>
            <option value="resolved" <?= $status === 'resolved' ? 'selected' : '' ?>>Returned</option>
            <option value="all" <?= $status === 'all' ? 'selected' : '' ?>>All statuses</option>
        </select>
        <select name="sort">
            <option value="newest">Newest first</option>
            <option value="oldest" <?= $sort === 'oldest' ? 'selected' : '' ?>>Oldest first</option>
        </select>
        <button class="btn btn-dark">Filter</button>
        <?php if ($q || $category || $status !== 'open'): ?><a class="btn btn-ghost" href="items.php<?= $type ? '?type=' . $type : '' ?>">Clear</a><?php endif; ?>
    </form>

    <?php if (!$items): ?>
        <div class="empty-state">
            <span>🔍</span>
            <h3>No items match your search</h3>
            <p>Try different keywords, or be the first to report it.</p>
            <a href="report.php" class="btn btn-primary">Report an item</a>
        </div>
    <?php else: ?>
        <div class="item-grid">
            <?php foreach ($items as $item) { require __DIR__ . '/includes/item_card.php'; } ?>
        </div>

        <?php if ($pages > 1): ?>
            <nav class="pagination">
                <?php for ($p = 1; $p <= $pages; $p++): ?>
                    <a href="<?= e(filter_url(['page' => $p])) ?>" class="<?= $p === $page ? 'active' : '' ?>"><?= $p ?></a>
                <?php endfor; ?>
            </nav>
        <?php endif; ?>
    <?php endif; ?>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
