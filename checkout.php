<?php
/* checkout.php - simple checkout (cash on delivery). Creates the order and reduces stock. */
require_once 'includes/functions.php';

if (!is_logged_in()) {
    set_flash('error', 'Please log in to check out.');
    redirect(url('login.php?next=checkout.php'));
}
$items = cart_items();
if (!$items) { set_flash('error', 'Your cart is empty.'); redirect(url('cart.php')); }
$total = cart_total($items);

$errors = [];
$user = fetch_one('SELECT name, email FROM users WHERE id = ?', 'i', [$_SESSION['user_id']]);
$f = ['name' => $user['name'], 'email' => $user['email'], 'phone' => '', 'address' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_ok()) { $errors[] = 'Session expired. Please try again.'; }
    foreach ($f as $k => $v) { $f[$k] = trim($_POST[$k] ?? ''); }
    if (strlen($f['name']) < 2)                         { $errors[] = 'Please enter your full name.'; }
    if (!filter_var($f['email'], FILTER_VALIDATE_EMAIL)) { $errors[] = 'Please enter a valid email.'; }
    if (!preg_match('/^[0-9+\-\s()]{7,20}$/', $f['phone'])) { $errors[] = 'Please enter a valid phone number.'; }
    if (strlen($f['address']) < 8)                      { $errors[] = 'Please enter your full delivery address.'; }

    if (!$errors) {
        global $conn;
        try {
            $conn->begin_transaction();       // all-or-nothing: if anything fails, nothing is saved
            // 1) reserve stock for every item
            foreach ($items as $it) {
                if ($it['variant_id']) { $s = run('UPDATE product_variants SET stock = stock - ? WHERE id = ? AND stock >= ?', 'iii', [$it['qty'], $it['variant_id'], $it['qty']]); }
                else                   { $s = run('UPDATE products SET stock = stock - ? WHERE id = ? AND stock >= ?', 'iii', [$it['qty'], $it['product_id'], $it['qty']]); }
                if ($s->affected_rows < 1) { throw new Exception('Not enough stock for ' . $it['name'] . ($it['storage'] ? ' (' . $it['storage'] . ')' : '') . '.'); }
            }
            // 2) create the order
            run('INSERT INTO orders (user_id, customer_name, email, phone, address, total) VALUES (?,?,?,?,?,?)',
                'issssd', [$_SESSION['user_id'], $f['name'], $f['email'], $f['phone'], $f['address'], $total]);
            $order_id = $conn->insert_id;
            // 3) save each item (with the selected storage, color and price)
            foreach ($items as $it) {
                $itColor = (string)($it['color'] ?? '');
                run('INSERT INTO order_items (order_id, product_id, variant_id, product_name, storage, color, price, quantity) VALUES (?,?,?,?,?,?,?,?)',
                    'iiisssdi', [$order_id, $it['product_id'], $it['variant_id'] ?: null, $it['name'], $it['storage'], $itColor !== '' ? $itColor : null, $it['price'], $it['qty']]);
            }
            $conn->commit();
            $_SESSION['cart'] = [];
            redirect(url('order_success.php?id=' . $order_id));
        } catch (Exception $ex) {
            $conn->rollback();
            $errors[] = $ex->getMessage() . ' Please update your cart.';
        }
    }
}
$page_title = 'Checkout';
require 'includes/header.php';
?>
<section class="page-head"><div class="container"><h1>Checkout</h1></div></section>
<div class="container cart-layout">
    <form method="post" class="form-card" novalidate>
        <?= csrf_field() ?>
        <h3>Delivery details</h3>
        <?php foreach ($errors as $er): ?><div class="alert alert-error"><?= e($er) ?></div><?php endforeach; ?>
        <label>Full name<input type="text" name="name" value="<?= e($f['name']) ?>" required></label>
        <div class="two-col">
            <label>Email<input type="email" name="email" value="<?= e($f['email']) ?>" required></label>
            <label>Phone<input type="tel" name="phone" value="<?= e($f['phone']) ?>" required></label>
        </div>
        <label>Delivery address<textarea name="address" rows="3" required><?= e($f['address']) ?></textarea></label>
        <div class="pay-box"><strong>Payment:</strong> Cash on delivery. You pay when your order arrives.</div>
        <button class="btn btn-primary btn-block">Place order</button>
    </form>
    <aside class="summary">
        <h3>Your order</h3>
        <?php foreach ($items as $it): $itColor = (string)($it['color'] ?? ''); ?>
        <div class="mini-row">
            <div><strong><?= e($it['name']) ?></strong><?php if ($it['storage']): ?><br><span class="chip"><?= e($it['storage']) ?></span><?php endif; ?><?php if ($itColor !== ''): ?> <span class="chip"><?= e($itColor) ?></span><?php endif; ?><br><small class="muted">Qty <?= (int)$it['qty'] ?></small></div>
            <span><?= money($it['line_total']) ?></span>
        </div>
        <?php endforeach; ?>
        <div class="sum-row"><span>Shipping</span><span>Free</span></div>
        <div class="sum-row total"><span>Total</span><span><?= money($total) ?></span></div>
        <a class="btn btn-ghost btn-block" href="<?= url('cart.php') ?>">Edit cart</a>
    </aside>
</div>
<?php require 'includes/footer.php'; ?>