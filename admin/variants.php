<?php
/* admin/variants.php - manage iPhone storage options: capacity, price and stock for each */
$admin_title = 'iPhone storage options'; $admin_active = 'products';
require 'includes/admin_header.php';

const STORAGES = ['128GB' => 1, '256GB' => 2, '512GB' => 3, '1TB' => 4, '2TB' => 5];   // allowed capacities and their order

$pid = (int)($_GET['product_id'] ?? $_POST['product_id'] ?? 0);
$product = fetch_one('SELECT id, name, has_storage FROM products WHERE id = ?', 'i', [$pid]);
if (!$product) { set_flash('error', 'Product not found.'); redirect('products.php'); }

if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_ok()) {
    $action = $_POST['action'] ?? '';
    $storage = $_POST['storage'] ?? '';
    $price = $_POST['price'] ?? ''; $stock = $_POST['stock'] ?? '';
    try {
        if ($action === 'delete') {
            run('DELETE FROM product_variants WHERE id = ? AND product_id = ?', 'ii', [(int)$_POST['vid'], $pid]);
            set_flash('success', 'Storage option deleted.');
        } elseif (!isset(STORAGES[$storage])) {
            set_flash('error', 'Choose a valid storage capacity.');
        } elseif (!is_numeric($price) || $price < 0 || !ctype_digit((string)$stock)) {
            set_flash('error', 'Price must be 0 or more and stock must be a whole number.');
        } elseif ($action === 'add') {
            run('INSERT INTO product_variants (product_id, storage, price, stock, sort_order) VALUES (?,?,?,?,?)', 'isdii', [$pid, $storage, (float)$price, (int)$stock, STORAGES[$storage]]);
            set_flash('success', $storage . ' option added.');
        } elseif ($action === 'save') {
            run('UPDATE product_variants SET storage = ?, price = ?, stock = ?, sort_order = ? WHERE id = ? AND product_id = ?', 'sdiiii', [$storage, (float)$price, (int)$stock, STORAGES[$storage], (int)$_POST['vid'], $pid]);
            set_flash('success', 'Storage option saved.');
        }
    } catch (mysqli_sql_exception $ex) {
        set_flash('error', ($ex->getCode() == 1062) ? 'That storage capacity already exists for this iPhone.' : 'Database error: ' . $ex->getMessage());
    }
    redirect('variants.php?product_id=' . $pid);
}
$variants = fetch_all('SELECT * FROM product_variants WHERE product_id = ? ORDER BY sort_order', 'i', [$pid]);
$used = array_column($variants, 'storage');
$free = array_diff(array_keys(STORAGES), $used);
?>
<p><a class="link" href="products.php">&larr; Back to products</a></p>
<div class="panel">
    <h2><?= e($product['name']) ?></h2>
    <?php if (!$product['has_storage']): ?><div class="alert alert-error">Storage options are switched off for this product. <a href="product_form.php?id=<?= $pid ?>">Enable them in the product form</a> for customers to see them.</div><?php endif; ?>
    <table class="data">
        <tr><th>Storage</th><th>Price (USD)</th><th>Stock</th><th>Actions</th></tr>
        <?php foreach ($variants as $v): $fid = 'f' . $v['id']; ?>
        <tr>
            <td><form id="<?= $fid ?>" method="post"><?= csrf_field() ?><input type="hidden" name="product_id" value="<?= $pid ?>"><input type="hidden" name="vid" value="<?= $v['id'] ?>"></form>
                <select form="<?= $fid ?>" name="storage" class="v-input"><?php foreach (STORAGES as $s => $o): ?><option <?= $s === $v['storage'] ? 'selected' : '' ?>><?= $s ?></option><?php endforeach; ?></select></td>
            <td><input form="<?= $fid ?>" class="v-input" type="number" step="0.01" min="0" name="price" value="<?= e($v['price']) ?>"></td>
            <td><input form="<?= $fid ?>" class="v-input" type="number" min="0" name="stock" value="<?= (int)$v['stock'] ?>"></td>
            <td><div class="row-actions">
                <button form="<?= $fid ?>" name="action" value="save" class="btn btn-primary btn-sm">Save</button>
                <button form="<?= $fid ?>" name="action" value="delete" class="btn btn-danger btn-sm" onclick="return confirm('Delete this storage option?')">Delete</button>
            </div></td>
        </tr>
        <?php endforeach; if (!$variants): ?><tr><td colspan="4" class="empty-row">No storage options yet. Add the first one below.</td></tr><?php endif; ?>
    </table>
</div>
<?php if ($free): ?>
<div class="panel">
    <h2>Add storage option</h2>
    <form method="post" class="inline-form">
        <?= csrf_field() ?><input type="hidden" name="product_id" value="<?= $pid ?>"><input type="hidden" name="action" value="add">
        <label>Storage<select name="storage"><?php foreach ($free as $s): ?><option><?= $s ?></option><?php endforeach; ?></select></label>
        <label>Price (USD)<input type="number" step="0.01" min="0" name="price" required></label>
        <label>Stock<input type="number" min="0" name="stock" value="0" required></label>
        <button class="btn btn-primary btn-sm">Add option</button>
    </form>
</div>
<?php endif; ?>
<?php require 'includes/admin_footer.php'; ?>
