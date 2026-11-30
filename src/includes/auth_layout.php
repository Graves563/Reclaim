<?php
/**
 * Two-column layout for login / register / password pages.
 * Usage:  auth_open('Title', 'Subtitle');  ...form...  auth_close();
 */
function auth_open(string $title, string $subtitle): void
{
    global $pageTitle, $bodyClass;
    $pageTitle = $title;
    $bodyClass = 'auth';
    require __DIR__ . '/header.php';
    ?>
    <div class="auth-shell">
        <div class="auth-art">
            <img src="assets/img/hero.svg" alt="">
            <h2>Every lost item has a story.<br>Help write a happy ending.</h2>
            <p>Join ReClaim to report, search and claim items around campus.</p>
        </div>
        <div class="auth-card">
            <h1><?= e($title) ?></h1>
            <p class="muted"><?= e($subtitle) ?></p>
    <?php
}

function auth_close(): void
{
    echo '</div></div>';
    require __DIR__ . '/footer.php';
}
