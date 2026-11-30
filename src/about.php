<?php
require __DIR__ . '/includes/functions.php';

$returned = (int) db_value("SELECT COUNT(*) FROM items WHERE status = 'resolved'");
$total    = (int) db_value("SELECT COUNT(*) FROM items WHERE status <> 'archived'");

$pageTitle = 'About';
require __DIR__ . '/includes/header.php';
?>
<section class="container page-hero">
    <span class="eyebrow">About ReClaim</span>
    <h1>We help lost things find their way home.</h1>
    <p>ReClaim is a web-based lost and found system for our campus. Instead of scattered Facebook posts and handwritten notes at the guard house, everything is in one searchable place.</p>
</section>

<section class="container section about-grid">
    <div class="card">
        <h2>🎯 Our mission</h2>
        <p>To make it quick and simple for students, faculty and staff to report lost belongings, surrender found items, and safely return them to their rightful owners.</p>
        <button class="btn btn-ghost btn-sm" onclick="toggleMore(this)">Read more</button>
        <div id="more-text" class="more-text" hidden>
            <p>Every day, IDs, phones, umbrellas and calculators get left behind in classrooms, the library and the canteen. Most of them never make it back, not because no one found them, but because the finder and the owner never connect.</p>
            <p>ReClaim connects them. Finders post what they found; owners post what they lost. Ownership is verified through claims with proof (details only the real owner would know), so items go to the right person.</p>
        </div>
    </div>
    <div class="card">
        <h2>📊 So far</h2>
        <div class="about-stats">
            <div><strong><?= $total ?></strong><span>items reported</span></div>
            <div><strong><?= $returned ?></strong><span>returned to owners</span></div>
        </div>
        <h3>Why it works</h3>
        <ul class="check-list">
            <li>Searchable by keyword, category and location</li>
            <li>Claims require proof of ownership</li>
            <li>Email notifications for every response</li>
            <li>Contact details shared only after approval</li>
        </ul>
    </div>
</section>

<section class="container section">
    <h2 class="section-title">The team</h2>
    <p class="muted center">BSIT students, Platform Technologies, Occidental Mindoro State University</p>
    <div class="team-grid">
        <?php foreach ([
            ['Member Name', 'Project Lead / Backend'],
            ['Member Name', 'Frontend & Registration'],
            ['Member Name', 'Forgot Password & Security'],
            ['Member Name', 'Contact Page & Docker'],
        ] as [$name, $role]): ?>
            <div class="team-card">
                <span class="avatar avatar-lg"><?= e(substr($name, 0, 1)) ?></span>
                <strong><?= e($name) ?></strong>
                <small><?= e($role) ?></small>
            </div>
        <?php endforeach; ?>
    </div>
</section>

<script>
function toggleMore(btn) {
    const more = document.getElementById('more-text');
    more.hidden = !more.hidden;
    btn.textContent = more.hidden ? 'Read more' : 'Read less';
}
</script>
<?php require __DIR__ . '/includes/footer.php'; ?>
