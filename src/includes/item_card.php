<?php /** One item card. Expects $item (row from the items table). */ ?>
<a class="item-card" href="item.php?id=<?= (int) $item['item_id'] ?>">
    <div class="item-thumb">
        <?php if ($item['image']): ?>
            <img src="uploads/<?= e($item['image']) ?>" alt="<?= e($item['title']) ?>" loading="lazy">
        <?php else: ?>
            <span class="thumb-icon"><?= category_icon($item['category']) ?></span>
        <?php endif; ?>
        <span class="type-badge type-<?= e($item['type']) ?>"><?= $item['type'] === 'lost' ? 'LOST' : 'FOUND' ?></span>
        <?php if ($item['status'] === 'resolved'): ?><span class="resolved-ribbon">✓ Returned</span><?php endif; ?>
    </div>
    <div class="item-body">
        <span class="item-cat"><?= e($item['category']) ?></span>
        <h3><?= e($item['title']) ?></h3>
        <p class="item-meta">📍 <?= e($item['location']) ?></p>
        <p class="item-meta">📅 <?= e(nice_date($item['date_occurred'])) ?></p>
    </div>
</a>
