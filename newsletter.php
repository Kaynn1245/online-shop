<?php
/* newsletter.php - saves a newsletter email, then returns to the previous page */
require_once 'includes/functions.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_ok()) {
    $email = trim($_POST['email'] ?? '');
    if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
        run('INSERT IGNORE INTO newsletter_subscribers (email) VALUES (?)', 's', [$email]);
        set_flash('success', 'Thanks for subscribing. Watch your inbox for new deals.');
    } else {
        set_flash('error', 'Please enter a valid email address.');
    }
}
redirect(url('index.php'));
