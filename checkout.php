<?php
/* checkout.php - supports Cash on Delivery and ABA PayWay */
require_once 'includes/functions.php';
require_once 'includes/aba_config.php';

if (!is_logged_in()) {
    set_flash('error', 'Please log in to check out.');
    redirect(url('login.php?next=checkout.php'));
}
$items = cart_items();
if (!$items) { set_flash('error', 'Your cart is empty.'); redirect(url('cart.php')); }
$total = cart_total($items);

$errors = [];
$user = fetch_one('SELECT name, email FROM users WHERE id = ?', 'i', [$_SESSION['user_id']]);
$f = [
    'name'           => $user['name'],
    'email'          => $user['email'],
    'phone'          => '',
    'address'        => '',
    'payment_method' => 'cod',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_ok()) { $errors[] = 'Session expired. Please try again.'; }
    foreach ($f as $k => $v) { $f[$k] = trim($_POST[$k] ?? $v); }
    if (!in_array($f['payment_method'], ['cod', 'aba'], true)) { $f['payment_method'] = 'cod'; }

    if (strlen($f['name']) < 2)                            { $errors[] = 'Please enter your full name.'; }
    if (!filter_var($f['email'], FILTER_VALIDATE_EMAIL))    { $errors[] = 'Please enter a valid email.'; }
    if (!preg_match('/^[0-9+\-\s()]{7,20}$/', $f['phone'])) { $errors[] = 'Please enter a valid phone number.'; }
    if (strlen($f['address']) < 8)                         { $errors[] = 'Please enter your full delivery address.'; }

    if (!$errors) {
        global $conn;
        try {
            $conn->begin_transaction();

            // 1) Reserve stock for every item
            foreach ($items as $it) {
                if ($it['variant_id']) {
                    $s = run('UPDATE product_variants SET stock = stock - ? WHERE id = ? AND stock >= ?', 'iii', [$it['qty'], $it['variant_id'], $it['qty']]);
                } else {
                    $s = run('UPDATE products SET stock = stock - ? WHERE id = ? AND stock >= ?', 'iii', [$it['qty'], $it['product_id'], $it['qty']]);
                }
                if ($s->affected_rows < 1) {
                    throw new Exception('Not enough stock for ' . $it['name'] . ($it['storage'] ? ' (' . $it['storage'] . ')' : '') . '.');
                }
            }

            // 2) Create the order with payment_method & tran_id
            $tran_id = 'ORD' . time() . rand(100, 999);
            run(
                'INSERT INTO orders (user_id, customer_name, email, phone, address, total, payment_method, payment_status, tran_id) VALUES (?,?,?,?,?,?,?,?,?)',
                'issssdsss',
                [$_SESSION['user_id'], $f['name'], $f['email'], $f['phone'], $f['address'], $total, $f['payment_method'], 'pending', $tran_id]
            );
            $order_id = $conn->insert_id;

            // 3) Save each order item
            foreach ($items as $it) {
                $itColor = (string)($it['color'] ?? '');
                run(
                    'INSERT INTO order_items (order_id, product_id, variant_id, product_name, storage, color, price, quantity) VALUES (?,?,?,?,?,?,?,?)',
                    'iiisssdi',
                    [$order_id, $it['product_id'], $it['variant_id'] ?: null, $it['name'], $it['storage'], $itColor !== '' ? $itColor : null, $it['price'], $it['qty']]
                );
            }

            $conn->commit();
            $_SESSION['cart'] = [];

            // 4) Route based on payment method
            if ($f['payment_method'] === 'aba') {
                redirect(url('aba_checkout.php?order_id=' . $order_id));
            }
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

        <h3>Payment method</h3>
        <div class="pay-options" style="display:grid; gap:10px; margin-bottom:16px;">
            <label class="pay-box" style="display:flex; align-items:center; gap:10px; cursor:pointer;">
                <input type="radio" name="payment_method" value="cod" <?= $f['payment_method'] === 'cod' ? 'checked' : '' ?>>
                <div>
                    <strong>Cash on Delivery</strong><br>
                    <small class="muted">Pay with cash when your order arrives.</small>
                </div>
            </label>

            <label class="pay-box" style="display:flex; align-items:center; gap:10px; cursor:pointer;">
                <input type="radio" name="payment_method" value="aba" <?= $f['payment_method'] === 'aba' ? 'checked' : '' ?>>
                <div>
                    <strong>ABA PayWay (KHQR / Card)</strong><br>
                    <small class="muted">Pay instantly with ABA Mobile KHQR or Visa/Mastercard.</small>
                </div>
            </label>
        </div>

        <button class="btn btn-primary btn-block">Place order</button>
    </form>

    <aside class="summary">
        <h3>Your order</h3>
        <?php foreach ($items as $it): $itColor = (string)($it['color'] ?? ''); ?>
        <div class="mini-row">
            <div>
                <strong><?= e($it['name']) ?></strong>
                <?php if ($it['storage']): ?><br><span class="chip"><?= e($it['storage']) ?></span><?php endif; ?>
                <?php if ($itColor !== ''): ?> <span class="chip"><?= e($itColor) ?></span><?php endif; ?>
                <br><small class="muted">Qty <?= (int)$it['qty'] ?></small>
            </div>
            <span><?= money($it['line_total']) ?></span>
        </div>
        <?php endforeach; ?>
        <div class="sum-row"><span>Shipping</span><span>Free</span></div>
        <div class="sum-row total"><span>Total</span><span><?= money($total) ?></span></div>
        <a class="btn btn-ghost btn-block" href="<?= url('cart.php') ?>">Edit cart</a>
    </aside>
</div>
<?php require 'includes/footer.php'; ?>