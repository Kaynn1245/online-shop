<?php
/* contact.php - contact form saved into the contact_messages table */
$page_title = 'Contact'; $active = 'contact';
require_once 'includes/functions.php';

$errors = []; $sent = false;
$f = ['name' => '', 'email' => '', 'subject' => '', 'message' => ''];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($f as $k => $v) { $f[$k] = trim($_POST[$k] ?? ''); }
    if (!csrf_ok())                                  { $errors[] = 'Session expired. Please try again.'; }
    if (strlen($f['name']) < 2)                      { $errors[] = 'Please enter your name.'; }
    if (!filter_var($f['email'], FILTER_VALIDATE_EMAIL)) { $errors[] = 'Please enter a valid email address.'; }
    if (strlen($f['subject']) < 3)                   { $errors[] = 'Please enter a subject (at least 3 characters).'; }
    if (strlen($f['message']) < 10)                  { $errors[] = 'Your message should be at least 10 characters.'; }
    if (strlen($f['message']) > 2000)                { $errors[] = 'Your message is too long (max 2000 characters).'; }
    if (!$errors) {
        run('INSERT INTO contact_messages (name, email, subject, message) VALUES (?,?,?,?)', 'ssss', array_values($f));
        $sent = true; $f = ['name' => '', 'email' => '', 'subject' => '', 'message' => ''];
    }
}
require 'includes/header.php';
?>
<section class="page-head"><div class="container"><h1>Contact us</h1><p>Questions about an order or a product? We reply within one business day.</p></div></section>
<div class="container contact-layout">
    <form method="post" class="form-card" novalidate>
        <?= csrf_field() ?>
        <?php if ($sent): ?><div class="alert alert-success">Message sent. Thank you, we'll be in touch soon.</div><?php endif; ?>
        <?php foreach ($errors as $er): ?><div class="alert alert-error"><?= e($er) ?></div><?php endforeach; ?>
        <div class="two-col">
            <label>Name<input type="text" name="name" value="<?= e($f['name']) ?>" required></label>
            <label>Email<input type="email" name="email" value="<?= e($f['email']) ?>" required></label>
        </div>
        <label>Subject<input type="text" name="subject" value="<?= e($f['subject']) ?>" required></label>
        <label>Message<textarea name="message" rows="6" required><?= e($f['message']) ?></textarea></label>
        <button class="btn btn-primary">Send message</button>
    </form>
    <aside class="callout">
        <h3>Store information</h3>
        <p><strong>Address</strong><br>Street 271, Chak Angkre Kroam<br>Phnom Penh, Cambodia</p>
        <p><strong>Phone</strong><br>+855 096 698 2945</p>
        <p><strong>Email</strong><br>ilussion132@gmail.com</p>
        <p><strong>Opening hours</strong><br>Mon to Sat: 9:00 to 19:00<br>Sunday: 10:00 to 17:00</p>
    </aside>
</div>
<?php require 'includes/footer.php'; ?>
