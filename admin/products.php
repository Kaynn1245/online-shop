<?php
/* admin/products.php - list, search and delete products */
$admin_title = 'Products'; $admin_active = 'products';
require 'includes/admin_header.php';

// delete a product (POST + CSRF)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete' && csrf_ok()) {
    run('DELETE FROM products WHERE id = ?', 'i', [(int)$_POST['id']]);   // variants are deleted automatically (ON DELETE CASCADE)
    set_flash('success', 'Product deleted.');
    redirect('products.php');
}
$q = trim($_GET['q'] ?? ''); $cat = (int)($_GET['cat'] ?? 0);
$sql = PRODUCT_SELECT . 'WHERE 1=1 '; $types = ''; $params = [];
if ($q !== '') { $sql .= 'AND p.name LIKE ? '; $types .= 's'; $params[] = '%' . $q . '%'; }
if ($cat)      { $sql .= 'AND p.category_id = ? '; $types .= 'i'; $params[] = $cat; }
$rows = fetch_all($sql . 'ORDER BY p.id DESC', $types, $params);
$cats = fetch_all('SELECT id, name FROM categories ORDER BY sort_order');
?>
<div class="filter-bar">
    <form method="get" class="filter-bar" style="margin:0">
        <input type="search" name="q" placeholder="Search products…" value="<?= e($q) ?>">
        <select name="cat" onchange="this.form.submit()"><option value="0">All categories</option>
            <?php foreach ($cats as $c): ?><option value="<?= $c['id'] ?>" <?= $cat == $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?></select>
        <button class="btn btn-ghost btn-sm">Filter</button>
    </form>
    <a class="btn btn-primary btn-sm" href="product_form.php" style="margin-left:auto">Add product</a>
</div>
<div class="panel">
<table class="data">
    <tr><th>Image</th><th>Name</th><th>Category</th><th>Price</th><th>Stock</th><th>Storage options</th><th>Actions</th></tr>
    <?php foreach ($rows as $p): ?>
    <tr>
        <td><?= img_tag($p['image_url'], $p['name'], 'thumb') ?></td>
        <td><strong><?= e($p['name']) ?></strong><br><small class="muted"><?= e($p['product_type']) ?><?= $p['discount_percent'] ? ' · ' . (int)$p['discount_percent'] . '% off' : '' ?></small></td>
        <td><?= e($p['category_name']) ?></td>
        <td><?= $p['has_storage'] ? 'from ' : '' ?><?= money($p['display_price']) ?></td>
        <td><?= (int)$p['display_stock'] ?></td>
        <td><?= $p['has_storage'] ? '<a class="tag blue" href="variants.php?product_id=' . $p['id'] . '">Manage storage</a>' : '<span class="muted">-</span>' ?></td>
        <td><div class="row-actions">
            <a class="btn btn-ghost btn-sm" href="product_form.php?id=<?= $p['id'] ?>">Edit</a>
            <form method="post" onsubmit="return confirm('Delete this product permanently?')">
                <?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= $p['id'] ?>">
                <button class="btn btn-danger btn-sm">Delete</button></form>
        </div></td>
    </tr>
    <?php endforeach; if (!$rows): ?><tr><td colspan="7" class="empty-row">No products found.</td></tr><?php endif; ?>
</table>
</div>
<?php require 'includes/admin_footer.php'; ?>
