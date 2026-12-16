<?php
/* admin/index.php - dashboard with totals */
$admin_title = 'Dashboard'; $admin_active = 'dashboard';
require 'includes/admin_header.php';

$totalProducts  = fetch_one('SELECT COUNT(*) AS n FROM products')['n'];
$totalCustomers = fetch_one("SELECT COUNT(*) AS n FROM users WHERE role = 'customer'")['n'];
$totalOrders    = fetch_one('SELECT COUNT(*) AS n FROM orders')['n'];
$totalSales     = fetch_one("SELECT COALESCE(SUM(total),0) AS n FROM orders WHERE status <> 'Cancelled'")['n'];
$recent = fetch_all('SELECT id, customer_name, total, status, created_at FROM orders ORDER BY id DESC LIMIT 6');
// low stock: normal products, and individual iPhone storage options
$low = fetch_all("SELECT p.id, p.name, NULL AS storage, p.stock FROM products p WHERE p.has_storage = 0 AND p.stock <= 5
                  UNION ALL SELECT p.id, p.name, v.storage, v.stock FROM product_variants v JOIN products p ON p.id = v.product_id WHERE p.has_storage = 1 AND v.stock <= 2
                  ORDER BY stock ASC LIMIT 8");
?>
<div class="stats">
    <div class="stat"><small>Total Products</small><strong><?= (int)$totalProducts ?></strong></div>
    <div class="stat"><small>Total Customers</small><strong><?= (int)$totalCustomers ?></strong></div>
    <div class="stat"><small>Total Orders</small><strong><?= (int)$totalOrders ?></strong></div>
    <div class="stat"><small>Total Sales</small><strong><?= money($totalSales) ?></strong></div>
</div>
<div class="panel-grid">
    <div class="panel">
        <h2>Recent orders</h2>
        <table class="data"><tr><th>#</th><th>Customer</th><th>Total</th><th>Status</th></tr>
        <?php foreach ($recent as $o): ?>
            <tr><td><a class="link" href="orders.php?id=<?= $o['id'] ?>">#<?= $o['id'] ?></a></td><td><?= e($o['customer_name']) ?></td><td><?= money($o['total']) ?></td><td><span class="tag <?= e($o['status']) ?>"><?= e($o['status']) ?></span></td></tr>
        <?php endforeach; if (!$recent): ?><tr><td colspan="4" class="empty-row">No orders yet.</td></tr><?php endif; ?></table>
    </div>
    <div class="panel">
        <h2>Low stock</h2>
        <table class="data"><tr><th>Product</th><th>Stock</th><th></th></tr>
        <?php foreach ($low as $l): ?>
            <tr><td><?= e($l['name']) ?><?= $l['storage'] ? ' <span class="tag blue">' . e($l['storage']) . '</span>' : '' ?></td><td><?= (int)$l['stock'] ?></td>
            <td><a class="link" href="<?= $l['storage'] ? 'variants.php?product_id=' : 'product_form.php?id=' ?><?= $l['id'] ?>">Update</a></td></tr>
        <?php endforeach; if (!$low): ?><tr><td colspan="3" class="empty-row">Everything is well stocked.</td></tr><?php endif; ?></table>
    </div>
</div>
<div class="panel"><h2>Quick actions</h2>
    <div class="row-actions"><a class="btn btn-primary btn-sm" href="product_form.php">Add product</a><a class="btn btn-ghost btn-sm" href="categories.php">Manage categories</a><a class="btn btn-ghost btn-sm" href="orders.php">Manage orders</a><a class="btn btn-ghost btn-sm" href="customers.php">Manage customers</a></div>
</div>
<?php require 'includes/admin_footer.php'; ?>
