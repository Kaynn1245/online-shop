<?php
/* admin/orders.php - list orders, view one, change its status */
$admin_title = 'Orders'; $admin_active = 'orders';
require 'includes/admin_header.php';
$statuses = ['Pending', 'Processing', 'Shipped', 'Delivered', 'Cancelled'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_ok()) {
    $oid = (int)$_POST['id']; $new = $_POST['status'] ?? '';
    $o = fetch_one('SELECT status FROM orders WHERE id = ?', 'i', [$oid]);
    if (!$o || !in_array($new, $statuses, true)) { set_flash('error', 'Invalid order or status.'); }
    elseif ($o['status'] === 'Cancelled') { set_flash('error', 'A cancelled order cannot be changed.'); }
    else {
        if ($new === 'Cancelled') {   // put the items back into stock
            foreach (fetch_all('SELECT * FROM order_items WHERE order_id = ?', 'i', [$oid]) as $it) {
                if ($it['variant_id']) { run('UPDATE product_variants SET stock = stock + ? WHERE id = ?', 'ii', [$it['quantity'], $it['variant_id']]); }
                elseif ($it['product_id']) { run('UPDATE products SET stock = stock + ? WHERE id = ?', 'ii', [$it['quantity'], $it['product_id']]); }
            }
        }
        run('UPDATE orders SET status = ? WHERE id = ?', 'si', [$new, $oid]);
        set_flash('success', 'Order #' . $oid . ' is now ' . $new . ($new === 'Cancelled' ? ' and its items were returned to stock.' : '.'));
    }
    redirect('orders.php?id=' . $oid);
}

$id = (int)($_GET['id'] ?? 0);
if ($id) {
    $o = fetch_one('SELECT * FROM orders WHERE id = ?', 'i', [$id]);
    if ($o):
        $items = fetch_all('SELECT * FROM order_items WHERE order_id = ?', 'i', [$id]); ?>
        <p><a class="link" href="orders.php">&larr; All orders</a></p>
        <div class="panel-grid">
            <div class="panel"><h2>Order #<?= $o['id'] ?> <span class="tag <?= e($o['status']) ?>"><?= e($o['status']) ?></span></h2>
                <p><strong><?= e($o['customer_name']) ?></strong><br><?= e($o['email']) ?><br><?= e($o['phone']) ?></p>
                <p><?= nl2br(e($o['address'])) ?></p><p class="muted">Placed <?= e($o['created_at']) ?></p>
                <form method="post" class="inline-form"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $o['id'] ?>">
                    <label>Status<select name="status"><?php foreach ($statuses as $s): ?><option <?= $s === $o['status'] ? 'selected' : '' ?>><?= $s ?></option><?php endforeach; ?></select></label>
                    <button class="btn btn-primary btn-sm">Update status</button></form>
            </div>
            <div class="panel"><h2>Items</h2>
                <table class="data"><tr><th>Product</th><th>Storage</th><th>Price</th><th>Qty</th><th>Total</th></tr>
                <?php foreach ($items as $it): ?><tr><td><?= e($it['product_name']) ?></td><td><?= e($it['storage'] ?: '-') ?></td><td><?= money($it['price']) ?></td><td><?= (int)$it['quantity'] ?></td><td><?= money($it['price'] * $it['quantity']) ?></td></tr><?php endforeach; ?>
                <tr><td colspan="4"><strong>Total</strong></td><td><strong><?= money($o['total']) ?></strong></td></tr></table>
            </div>
        </div>
        <?php require 'includes/admin_footer.php'; exit;
    endif;
}
$f = $_GET['status'] ?? '';
$rows = in_array($f, $statuses, true) ? fetch_all('SELECT * FROM orders WHERE status = ? ORDER BY id DESC', 's', [$f]) : fetch_all('SELECT * FROM orders ORDER BY id DESC');
?>
<form method="get" class="filter-bar"><select name="status" onchange="this.form.submit()"><option value="">All statuses</option>
    <?php foreach ($statuses as $s): ?><option <?= $f === $s ? 'selected' : '' ?>><?= $s ?></option><?php endforeach; ?></select></form>
<div class="panel"><table class="data"><tr><th>Order</th><th>Customer</th><th>Date</th><th>Total</th><th>Status</th><th></th></tr>
<?php foreach ($rows as $o): ?>
<tr><td>#<?= $o['id'] ?></td><td><?= e($o['customer_name']) ?><br><small class="muted"><?= e($o['email']) ?></small></td><td><?= e(substr($o['created_at'], 0, 16)) ?></td><td><?= money($o['total']) ?></td>
<td><span class="tag <?= e($o['status']) ?>"><?= e($o['status']) ?></span></td><td><a class="btn btn-ghost btn-sm" href="orders.php?id=<?= $o['id'] ?>">View</a></td></tr>
<?php endforeach; if (!$rows): ?><tr><td colspan="6" class="empty-row">No orders found.</td></tr><?php endif; ?></table></div>
<?php require 'includes/admin_footer.php'; ?>
