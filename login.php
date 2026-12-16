<?php
/* login.php - one login form for customers and admins (role decides where they go) */
require_once 'includes/functions.php';
if (is_logged_in()) { redirect(is_admin() ? url('admin/index.php') : url('index.php')); }
if (isset($_GET['out'])) { set_flash('success', 'You have been logged out.'); }

$errors = []; $email = '';
$next = $_GET['next'] ?? ($_POST['next'] ?? '');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $pass  = $_POST['password'] ?? '';
    if (!csrf_ok())                                 { $errors[] = 'Session expired. Please try again.'; }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) { $errors[] = 'Please enter a valid email address.'; }
    if ($pass === '')                               { $errors[] = 'Please enter your password.'; }

    if (!$errors) {
        $u = fetch_one('SELECT id, name, password, role FROM users WHERE email = ?', 's', [$email]);
        // password_verify() compares the typed password with the stored hash
        if ($u && password_verify($pass, $u['password'])) {
            session_regenerate_id(true);       // new session id after login (security)
            $_SESSION['user_id'] = $u['id'];
            $_SESSION['name']    = $u['name'];
            $_SESSION['role']    = $u['role'];
            set_flash('success', 'Welcome back, ' . $u['name'] . '.');
            if ($u['role'] === 'admin') { redirect(url('admin/index.php')); }
            // only redirect to known local pages
            $allowed = ['checkout.php', 'cart.php', 'products.php'];
            redirect(url(in_array($next, $allowed, true) ? $next : 'index.php'));
        }
        $errors[] = 'Email or password is incorrect.';
    }
}
$page_title = 'Login';
require 'includes/header.php';
?>
<div class="container auth-wrap">
    <form method="post" class="form-card auth-card" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="next" value="<?= e($next) ?>">
        <h1>Log in</h1>
        <p class="muted">Customers and admins log in here.</p>
        <?php foreach ($errors as $er): ?><div class="alert alert-error"><?= e($er) ?></div><?php endforeach; ?>
        <label>Email<input type="email" name="email" value="<?= e($email) ?>" required autofocus></label>
        <label>Password<input type="password" name="password" required></label>
        <button class="btn btn-primary btn-block">Log in</button>
        <p class="muted center">New here? <a href="<?= url('register.php') ?>">Create an account</a></p>
    </form>
</div>
<?php require 'includes/footer.php'; ?>
