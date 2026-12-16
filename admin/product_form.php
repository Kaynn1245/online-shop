<?php
/* admin/product_form.php - add or edit a product (paste an Image URL here) */
$admin_title = 'Product'; $admin_active = 'products';
require 'includes/admin_header.php';

const TYPES = ['phone' => 'Phone', 'tablet' => 'Tablet', 'laptop' => 'Laptop / Computer', 'headphones' => 'Headphones', 'smartwatch' => 'Smartwatch', 'keyboard' => 'Keyboard', 'mouse' => 'Mouse', 'accessory' => 'Other accessory'];
const STORAGES = ['128GB', '256GB', '512GB', '1TB', '2TB'];

$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$p = ['name' => '', 'category_id' => 1, 'product_type' => 'phone', 'description' => '', 'price' => '', 'stock' => 0, 'image_url' => '', 'specs' => '',
      'has_storage' => 0, 'discount_percent' => 0, 'rating' => '4.5', 'is_featured' => 0, 'is_best_seller' => 0];
if ($id) {
    $row = fetch_one('SELECT * FROM products WHERE id = ?', 'i', [$id]);
    if (!$row) { set_flash('error', 'Product not found.'); redirect('products.php'); }
    $p = $row;
}
$cats = fetch_all('SELECT * FROM categories ORDER BY sort_order');
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $p['name']        = trim($_POST['name'] ?? '');
    $p['category_id'] = (int)($_POST['category_id'] ?? 0);
    $p['product_type']= $_POST['product_type'] ?? 'accessory';
    $p['description'] = trim($_POST['description'] ?? '');
    $p['price']       = $_POST['price'] ?? '';
    $p['stock']       = $_POST['stock'] ?? 0;
    $p['image_url']   = trim($_POST['image_url'] ?? '');
    $p['specs']       = trim($_POST['specs'] ?? '');
    $p['has_storage'] = isset($_POST['has_storage']) ? 1 : 0;
    $p['discount_percent'] = $_POST['discount_percent'] ?? 0;
    $p['rating']      = $_POST['rating'] ?? 4.5;
    $p['is_featured'] = isset($_POST['is_featured']) ? 1 : 0;
    $p['is_best_seller'] = isset($_POST['is_best_seller']) ? 1 : 0;

    $catRow = fetch_one('SELECT slug FROM categories WHERE id = ?', 'i', [$p['category_id']]);
    if (!csrf_ok())                               { $errors[] = 'Session expired. Please try again.'; }
    if (strlen($p['name']) < 2)                   { $errors[] = 'Product name is required (at least 2 characters).'; }
    if (!$catRow)                                 { $errors[] = 'Please choose a category.'; }
    if (!isset(TYPES[$p['product_type']]))        { $errors[] = 'Please choose a product type.'; }
    if (!is_numeric($p['price']) || $p['price'] < 0) { $errors[] = 'Price must be a number, 0 or more.'; }
    if (!ctype_digit((string)$p['stock']))        { $errors[] = 'Stock must be a whole number, 0 or more.'; }
    if (!is_numeric($p['discount_percent']) || $p['discount_percent'] < 0 || $p['discount_percent'] > 90) { $errors[] = 'Discount must be between 0 and 90.'; }
    if (!is_numeric($p['rating']) || $p['rating'] < 0 || $p['rating'] > 5) { $errors[] = 'Rating must be between 0 and 5.'; }
    if ($p['image_url'] !== '' && !preg_match('#^https?://#i', $p['image_url'])) { $errors[] = 'Image URL must start with http:// or https://'; }
    // storage options are only for iPhones (iOS category + phone type)
    if ($p['has_storage'] && !($catRow && $catRow['slug'] === 'ios' && $p['product_type'] === 'phone')) {
        $errors[] = 'Storage options are only for iPhones: choose the iOS category and the Phone type.';
    }

    if (!$errors) {
        $vals = [$p['category_id'], $p['name'], $p['description'], (float)$p['price'], (int)$p['stock'], $p['image_url'], $p['product_type'], $p['specs'],
                 $p['has_storage'], (int)$p['discount_percent'], (float)$p['rating'], $p['is_featured'], $p['is_best_seller']];
        $t = 'issdisssiidii';
        if ($id) {
            run('UPDATE products SET category_id=?, name=?, description=?, price=?, stock=?, image_url=?, product_type=?, specs=?, has_storage=?, discount_percent=?, rating=?, is_featured=?, is_best_seller=? WHERE id=?', $t . 'i', array_merge($vals, [$id]));
        } else {
            global $conn;
            run('INSERT INTO products (category_id, name, description, price, stock, image_url, product_type, specs, has_storage, discount_percent, rating, is_featured, is_best_seller) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)', $t, $vals);
            $id = $conn->insert_id; $isNew = true;
        }
        // an iPhone needs storage options: create the 5 standard ones (stock 0) the first time
        if ($p['has_storage'] && !fetch_one('SELECT id FROM product_variants WHERE product_id = ?', 'i', [$id])) {
            foreach (STORAGES as $i => $s) {
                run('INSERT INTO product_variants (product_id, storage, price, stock, sort_order) VALUES (?,?,?,?,?)', 'isdii', [$id, $s, (float)$p['price'], 0, $i + 1]);
            }
            set_flash('success', 'Product saved. Now set the price and stock for each storage option.');
            redirect('variants.php?product_id=' . $id);
        }
        set_flash('success', 'Product saved.');
        redirect($p['has_storage'] ? 'variants.php?product_id=' . $id : 'products.php');
    }
}
$admin_title = $id ? 'Edit product' : 'Add product';
?>
<form method="post" class="panel admin-form" novalidate>
    <?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>">
    <?php foreach ($errors as $er): ?><div class="alert alert-error full"><?= e($er) ?></div><?php endforeach; ?>

    <label class="full">Product name<input type="text" name="name" value="<?= e($p['name']) ?>" required></label>
    <label>Category<select name="category_id"><?php foreach ($cats as $c): ?><option value="<?= $c['id'] ?>" <?= $p['category_id'] == $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?></select></label>
    <label>Product type<select name="product_type"><?php foreach (TYPES as $k => $v): ?><option value="<?= $k ?>" <?= $p['product_type'] === $k ? 'selected' : '' ?>><?= e($v) ?></option><?php endforeach; ?></select></label>
    <label>Price (USD)<input type="number" step="0.01" min="0" name="price" value="<?= e($p['price']) ?>" required>
        <span class="hint">For iPhones with storage options this is the base price; each storage option has its own price.</span></label>
    <label>Stock<input type="number" min="0" name="stock" value="<?= e($p['stock']) ?>">
        <span class="hint">Ignored for iPhones with storage options (stock is set per storage).</span></label>
    <label class="full">Image URL
        <input type="url" name="image_url" id="imageUrl" value="<?= e($p['image_url']) ?>" placeholder="https://example.com/iphone16.jpg">
        <span class="hint">Paste a link to the product image. It shows on the website straight away, no file upload needed.</span>
        <img id="imgPreview" class="img-preview" alt="Image preview" src="<?= e($p['image_url'] ?: url('assets/images/placeholder.svg')) ?>" onerror="this.onerror=null;this.src='<?= url('assets/images/placeholder.svg') ?>'"></label>
    <label class="full">Description<textarea name="description" rows="4"><?= e($p['description']) ?></textarea></label>
    <label class="full">Specifications<textarea name="specs" rows="5" placeholder="Chip: A18 Pro&#10;Display: 6.3-inch OLED&#10;Battery: 24 hours"><?= e($p['specs']) ?></textarea>
        <span class="hint">One per line in the format <code>Label: value</code>. Manage Android, Windows and Mac specs here.</span></label>
    <label>Discount (%)<input type="number" min="0" max="90" name="discount_percent" value="<?= e($p['discount_percent']) ?>"></label>
    <label>Rating (0 to 5)<input type="number" step="0.1" min="0" max="5" name="rating" value="<?= e($p['rating']) ?>"></label>
    <label class="check full"><input type="checkbox" name="has_storage" <?= $p['has_storage'] ? 'checked' : '' ?>> This is an iPhone with storage options (128GB to 2TB, each with its own price and stock)</label>
    <label class="check"><input type="checkbox" name="is_featured" <?= $p['is_featured'] ? 'checked' : '' ?>> Show in Featured products</label>
    <label class="check"><input type="checkbox" name="is_best_seller" <?= $p['is_best_seller'] ? 'checked' : '' ?>> Show in Best sellers</label>
    <div class="full row-actions">
        <button class="btn btn-primary">Save product</button>
        <a class="btn btn-ghost" href="products.php">Cancel</a>
        <?php if ($id && $p['has_storage']): ?><a class="btn btn-ghost" href="variants.php?product_id=<?= $id ?>">Manage storage options</a><?php endif; ?>
    </div>
</form>
<script>
// live image preview while you type the URL
var u = document.getElementById('imageUrl'), im = document.getElementById('imgPreview');
u.addEventListener('input', function () { if (u.value.trim()) im.src = u.value.trim(); });
</script>
<?php require 'includes/admin_footer.php'; ?>
