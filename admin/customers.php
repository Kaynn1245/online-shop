<?php
/* admin/customers.php - list and delete customer accounts */
$admin_title = 'Customers'; $admin_active = 'customers';
require 'includes/admin_header.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_ok()) {
    // role = 'customer' in the query means an admin account can never be deleted here
    run("DELETE FROM users WHERE id = ? AND role = 'customer'", 'i', [(int)$_POST['id']]);
    set_flash('success', 'Customer deleted. Their past orders are kept.');
    redirect('customers.php');
}
$rows = fetch_all("SELECT u.*, COUNT(o.id) AS orders, COALESCE(SUM(CASE WHEN o.status <> 'Cancelled' THEN o.total END),0) AS spent
                   FROM users u LEFT JOIN orders o ON o.user_id = u.id WHERE u.role = 'customer' GROUP BY u.id ORDER BY u.id DESC");
?>
<div class="panel"><table class="data"><tr><th>Name</th><th>Email</th><th>Joined</th><th>Orders</th><th>Spent</th><th></th></tr>
<?php foreach ($rows as $u): ?>
<tr><td><?= e($u['name']) ?></td><td><?= e($u['email']) ?></td><td><?= e(substr($u['created_at'], 0, 10)) ?></td><td><?= (int)$u['orders'] ?></td><td><?= money($u['spent']) ?></td>
<td><form method="post" onsubmit="return confirm('Delete this customer?')"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $u['id'] ?>"><button class="btn btn-danger btn-sm">Delete</button></form></td></tr>
<?php endforeach; if (!$rows): ?><tr><td colspan="6" class="empty-row">No customers yet.</td></tr><?php endif; ?></table></div>
<?php require 'includes/admin_footer.php'; ?>
