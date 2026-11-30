<?php
/**
 * Home page (public).
 */
require __DIR__ . '/includes/functions.php';

$stats = db_one("
    SELECT SUM(type = 'lost'  AND status = 'open') AS lost_open,
           SUM(type = 'found' AND status = 'open') AS found_open,
           SUM(status = 'resolved')                AS returned
    FROM items");
$userCount = (int) db_value('SELECT COUNT(*) FROM users');

$recentLost  = db_all("SELECT * FROM items WHERE type = 'lost'  AND status = 'open' ORDER BY created_at DESC LIMIT 4");
$recentFound = db_all("SELECT * FROM items WHERE type = 'found' AND status = 'open' ORDER BY created_at DESC LIMIT 4");

$pageTitle = 'Home';
$bodyClass = 'home';
require __DIR__ . '/includes/header.php';
?>
<section class="hero">
    <div class="container hero-grid">
        <div class="hero-text">
            <?php foreach (get_flashes() as $f): ?>
                <div class="flash flash-<?= e($f['type']) ?>"><?= e($f['message']) ?></div>
            <?php endforeach; ?>
            <span class="eyebrow">Campus Lost &amp; Found</span>
            <h1>Lost something? <span>Let's ReClaim it.</span></h1>
            <p>Report lost items, post the things you found, and help classmates get their belongings back, all in one place.</p>

            <form class="hero-search" action="items.php" method="get">
                <input type="search" name="q" placeholder="Search e.g. wallet, ID, umbrella…" aria-label="Search items">
                <button class="btn btn-primary">Search</button>
            </form>

            <div class="hero-actions">
                <a href="report.php?type=lost" class="btn btn-lost">😟 I lost something</a>
                <a href="report.php?type=found" class="btn btn-found">🙌 I found something</a>
            </div>
        </div>
        <div class="hero-art">
            <img src="assets/img/hero.svg" alt="Lost and found puzzle pieces illustration">
        </div>
    </div>
</section>

<section class="container stats-band">
    <div class="stat-box"><strong><?= (int) $stats['lost_open'] ?></strong><span>Items reported lost</span></div>
    <div class="stat-box"><strong><?= (int) $stats['found_open'] ?></strong><span>Found items waiting</span></div>
    <div class="stat-box"><strong><?= (int) $stats['returned'] ?></strong><span>Returned to owners</span></div>
    <div class="stat-box"><strong><?= $userCount ?></strong><span>Community members</span></div>
</section>

<section class="container section">
    <h2 class="section-title">How ReClaim works</h2>
    <div class="steps">
        <div class="step"><span class="step-num">1</span><h3>Report</h3><p>Post a lost or found item with a description, location, date and photo.</p></div>
        <div class="step"><span class="step-num">2</span><h3>Match</h3><p>Browse and search listings. If you spot your item, send a claim with proof that it's yours.</p></div>
        <div class="step"><span class="step-num">3</span><h3>Reunite</h3><p>The poster reviews the claim, approves it, and you arrange the pick-up. Item marked as returned!</p></div>
    </div>
</section>

<section class="container section">
    <div class="section-head">
        <h2 class="section-title">Recently found</h2>
        <a href="items.php?type=found">See all found items →</a>
    </div>
    <?php if ($recentFound): ?>
        <div class="item-grid">
            <?php foreach ($recentFound as $item) { require __DIR__ . '/includes/item_card.php'; } ?>
        </div>
    <?php else: ?>
        <p class="empty">No found items posted yet.</p>
    <?php endif; ?>
</section>

<section class="container section">
    <div class="section-head">
        <h2 class="section-title">Recently lost</h2>
        <a href="items.php?type=lost">See all lost items →</a>
    </div>
    <?php if ($recentLost): ?>
        <div class="item-grid">
            <?php foreach ($recentLost as $item) { require __DIR__ . '/includes/item_card.php'; } ?>
        </div>
    <?php else: ?>
        <p class="empty">No lost items reported. 🎉</p>
    <?php endif; ?>
</section>

<section class="container section">
    <div class="cta">
        <div>
            <h2>Found something on campus?</h2>
            <p>It only takes a minute to post it. Someone out there is looking for it.</p>
        </div>
        <a href="report.php?type=found" class="btn btn-light">Post a found item</a>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
