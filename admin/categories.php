<?php
/* admin/categories.php - add, rename and delete categories */
$admin_title = 'Categories'; $admin_active = 'categories';
require 'includes/admin_header.php';

function make_slug($t) { return trim(preg_replace('/[^a-z0-9]+/', '-', strtolower($t)), '-'); }

if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_ok()) {
    $action = $_POST['action'] ?? '';
    $name = trim($_POST['name'] ?? ''); $desc = trim($_POST['description'] ?? ''); $id = (int)($_POST['id'] ?? 0);
    try {
        if ($action === 'delete') {
            $n = fetch_one('SELECT COUNT(*) AS n FROM products WHERE category_id = ?', 'i', [$id])['n'];
            if ($n > 0) { set_flash('error', 'This category still has ' . $n . ' products. Move or delete them first.'); }
            else { run('DELETE FROM categories WHERE id = ?', 'i', [$id]); set_flash('success', 'Category deleted.'); }
        } elseif (strlen($name) < 2 || make_slug($name) === '') {
            set_flash('error', 'Category name is required.');
        } elseif ($action === 'add') {
            $max = fetch_one('SELECT COALESCE(MAX(sort_order),0) AS m FROM categories')['m'];
            run('INSERT INTO categories (name, slug, description, sort_order) VALUES (?,?,?,?)', 'sssi', [$name, make_slug($name), $desc, $max + 1]);
            set_flash('success', 'Category added.');
        } elseif ($action === 'save') {
            // the slug is NOT changed on rename so existing links (products.php#ios) keep working
            run('UPDATE categories SET name = ?, description = ? WHERE id = ?', 'ssi', [$name, $desc, $id]);
            set_flash('success', 'Category saved.');
        }
    } catch (mysqli_sql_exception $ex) {
        set_flash('error', $ex->getCode() == 1062 ? 'A category with that name already exists.' : 'Database error.');
    }
    redirect('categories.php');
}
$cats = fetch_all('SELECT c.*, (SELECT COUNT(*) FROM products p WHERE p.category_id = c.id) AS total FROM categories c ORDER BY sort_order');
?>
<div class="panel">
    <table class="data"><tr><th>Name</th><th>Description</th><th>Products</th><th>Actions</th></tr>
    <?php foreach ($cats as $c): $fid = 'c' . $c['id']; ?>
    <tr>
        <td><form id="<?= $fid ?>" method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $c['id'] ?>"></form>
            <input form="<?= $fid ?>" class="v-input" style="width:180px" type="text" name="name" value="<?= e($c['name']) ?>"></td>
        <td><input form="<?= $fid ?>" class="v-input" style="width:280px" type="text" name="description" value="<?= e($c['description']) ?>"></td>
        <td><?= (int)$c['total'] ?></td>
        <td><div class="row-actions">
            <button form="<?= $fid ?>" name="action" value="save" class="btn btn-primary btn-sm">Save</button>
            <button form="<?= $fid ?>" name="action" value="delete" class="btn btn-danger btn-sm" onclick="return confirm('Delete this category?')">Delete</button>
        </div></td>
    </tr>
    <?php endforeach; ?></table>
</div>
<div class="panel"><h2>Add category</h2>
    <form method="post" class="inline-form"><?= csrf_field() ?><input type="hidden" name="action" value="add">
        <label>Name<input type="text" name="name" required style="width:200px"></label>
        <label>Description<input type="text" name="description" style="width:300px"></label>
        <button class="btn btn-primary btn-sm">Add category</button></form>
</div>
<?php require 'includes/admin_footer.php'; ?>
