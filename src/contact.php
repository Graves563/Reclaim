<?php
require __DIR__ . '/includes/functions.php';

$me     = current_user();
$errors = [];
$form   = ['name' => $me['full_name'] ?? '', 'email' => $me['email'] ?? '', 'subject' => '', 'message' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    foreach ($form as $k => $_) {
        $form[$k] = trim($_POST[$k] ?? '');
    }
    if ($form['name'] === '')                              $errors[] = 'Please enter your name.';
    if (!filter_var($form['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'Please enter a valid email.';
    if (mb_strlen($form['message']) < 10)                  $errors[] = 'Your message is too short.';

    if (!$errors) {
        db_exec('INSERT INTO contact_messages (name, email, subject, message) VALUES (?, ?, ?, ?)',
            [mb_substr($form['name'], 0, 100), $form['email'], mb_substr($form['subject'], 0, 150) ?: null, mb_substr($form['message'], 0, 3000)]);
        send_mail(getenv('ADMIN_EMAIL') ?: 'admin@reclaim.local', 'New contact message: ' . ($form['subject'] ?: 'No subject'),
            "From: {$form['name']} <{$form['email']}>\n\n{$form['message']}");
        flash("Thanks, {$form['name']}! Your message was sent. We'll get back to you soon.");
        redirect('contact.php');
    }
}

$pageTitle = 'Contact';
require __DIR__ . '/includes/header.php';
?>
<section class="container page-hero">
    <span class="eyebrow">Contact us</span>
    <h1>Questions? We'd love to hear from you.</h1>
    <p>Want to surrender an item in person, report a problem, or suggest a feature? Send us a message.</p>
</section>

<section class="container section contact-grid">
    <div class="card contact-info">
        <h2>Get in touch</h2>
        <div class="info-item"><span>📍</span><div><strong>Lost &amp; Found Desk</strong><p>Admin Building, Ground Floor<br>OMSU Mamburao Campus, Occidental Mindoro</p></div></div>
        <div class="info-item"><span>🕗</span><div><strong>Office hours</strong><p>Monday to Friday, 8:00 AM to 5:00 PM</p></div></div>
        <div class="info-item"><span>✉️</span><div><strong>Email</strong><p>support@reclaim.local</p></div></div>
        <div class="info-item"><span>💡</span><div><strong>Tip</strong><p>Found something valuable (phone, wallet, ID)? Post it here <em>and</em> surrender it to the desk for safekeeping.</p></div></div>
    </div>

    <div class="card">
        <h2>Send a message</h2>
        <?php foreach ($errors as $err): ?><div class="flash flash-error"><?= e($err) ?></div><?php endforeach; ?>
        <form method="post" class="form">
            <?= csrf_field() ?>
            <div class="grid-2">
                <div>
                    <label for="name">Full name</label>
                    <input type="text" id="name" name="name" value="<?= e($form['name']) ?>" required>
                </div>
                <div>
                    <label for="email">Email</label>
                    <input type="email" id="email" name="email" value="<?= e($form['email']) ?>" required>
                </div>
            </div>
            <label for="subject">Subject</label>
            <input type="text" id="subject" name="subject" value="<?= e($form['subject']) ?>" placeholder="How can we help?">
            <label for="message">Message</label>
            <textarea id="message" name="message" rows="5" required><?= e($form['message']) ?></textarea>
            <button class="btn btn-primary btn-block">Send message</button>
        </form>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
