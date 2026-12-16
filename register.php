<?php
/* register.php - customer registration (admins can also use it to create customer accounts) */
require_once 'includes/functions.php';
if (is_logged_in() && !is_admin()) { redirect(url('index.php')); }

$errors = []; $name = $email = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name  = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $pass  = $_POST['password'] ?? '';
    $pass2 = $_POST['password2'] ?? '';

    if (!csrf_ok())                                 { $errors[] = 'Session expired. Please try again.'; }
    if (strlen($name) < 2 || strlen($name) > 100)   { $errors[] = 'Name must be 2 to 100 characters.'; }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) { $errors[] = 'Please enter a valid email address.'; }
    if (strlen($pass) < 6)                          { $errors[] = 'Password must be at least 6 characters.'; }
    if ($pass !== $pass2)                           { $errors[] = 'Passwords do not match.'; }
    if (!$errors && fetch_one('SELECT id FROM users WHERE email = ?', 's', [$email])) { $errors[] = 'That email is already registered. Try logging in.'; }

    if (!$errors) {
        // password_hash() turns the password into a safe hash; we never store the real password.
        $hash = password_hash($pass, PASSWORD_DEFAULT);
        run('INSERT INTO users (name, email, password, role) VALUES (?,?,?,?)', 'ssss', [$name, $email, $hash, 'customer']);
        if (is_admin()) {
            set_flash('success', 'Customer account created for ' . $email . '.');
            redirect(url('register.php'));
        }
        set_flash('success', 'Account created. You can log in now.');
        redirect(url('login.php'));
    }
}
$page_title = 'Register';
require 'includes/header.php';
?>
<div class="container auth-wrap">
    <form method="post" class="form-card auth-card" novalidate>
        <?= csrf_field() ?>
        <h1>Create account</h1>
        <p class="muted"><?= is_admin() ? 'Admin: this creates a new customer account.' : 'Join Xi-Mas to track orders and check out faster.' ?></p>
        <?php foreach ($errors as $er): ?><div class="alert alert-error"><?= e($er) ?></div><?php endforeach; ?>
        <label>Full name<input type="text" name="name" value="<?= e($name) ?>" required></label>
        <label>Email<input type="email" name="email" value="<?= e($email) ?>" required></label>
        <label>Password<input type="password" name="password" minlength="6" required></label>
        <label>Confirm password<input type="password" name="password2" minlength="6" required></label>
        <button class="btn btn-primary btn-block">Register</button>
        <?php if (!is_logged_in()): ?><p class="muted center">Already have an account? <a href="<?= url('login.php') ?>">Log in</a></p><?php endif; ?>
    </form>
</div>
<?php require 'includes/footer.php'; ?>
