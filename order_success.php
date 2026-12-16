<?php
/* order_success.php - confirmation page shown after checkout */
require_once 'includes/functions.php';
if (!is_logged_in()) { redirect(url('login.php')); }
$id = (int)($_GET['id'] ?? 0);
$order = fetch_one('SELECT * FROM orders WHERE id = ? AND user_id = ?', 'ii', [$id, $_SESSION['user_id']]);
if (!$order) { redirect(url('index.php')); }
$items = fetch_all('SELECT * FROM order_items WHERE order_id = ?', 'i', [$id]);
$page_title = 'Order placed';
require 'includes/header.php';
?>
<div class="container">
    <div class="empty-box success">
        <h2>Thank you, your order is placed</h2>
        <p>Order <strong>#<?= (int)$order['id'] ?></strong> will be delivered to <?= e($order['address']) ?>. We'll call <?= e($order['phone']) ?> to confirm.</p>
        <table class="spec-table narrow">
            <?php foreach ($items as $it): ?>
            <tr><th><?= e($it['product_name']) ?><?= $it['storage'] ? ' · ' . e($it['storage']) : '' ?> × <?= (int)$it['quantity'] ?></th><td><?= money($it['price'] * $it['quantity']) ?></td></tr>
            <?php endforeach; ?>
            <tr><th>Total</th><td><strong><?= money($order['total']) ?></strong></td></tr>
        </table>
        <a class="btn btn-primary" href="<?= url('products.php') ?>">Continue shopping</a>
    </div>
</div>
<?php require 'includes/footer.php'; ?>
