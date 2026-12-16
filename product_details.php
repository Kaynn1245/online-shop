<?php
/* product_details.php - one product with specs, colors and (for iPhones) storage selection */
require_once 'includes/functions.php';
$id = (int)($_GET['id'] ?? 0);
$p = fetch_one(PRODUCT_SELECT . 'WHERE p.id = ?', 'i', [$id]);
if (!$p) { http_response_code(404); $page_title = 'Not found'; require 'includes/header.php';
    echo '<div class="container"><div class="empty-box"><h2>Product not found</h2><p>This product may have been removed.</p><a class="btn btn-primary" href="' . url('products.php') . '">Back to products</a></div></div>';
    require 'includes/footer.php'; exit; }

$page_title = $p['name']; $active = 'products';
$variants = $p['has_storage'] ? (variants_for([$p])[$p['id']] ?? []) : [];
$has = !empty($variants);
$sel = null;
if ($has) { foreach ($variants as $v) { if ($v['stock'] > 0) { $sel = $v; break; } } if (!$sel) { $sel = $variants[0]; } }
$disc  = (int)$p['discount_percent'];
$base  = $has ? $sel['price'] : $p['price'];
$stock = $has ? $sel['stock'] : $p['stock'];

// colors for this product (first one is selected by default)
$colors = fetch_all('SELECT name, hex, image_url FROM product_colors WHERE product_id = ? ORDER BY sort_order, id', 'i', [$p['id']]);
$hasColors = !empty($colors);
$selColor = $hasColors ? $colors[0] : null;

// specs are stored as lines like "Chip: A18 Pro"
$specs = [];
foreach (preg_split('/\r\n|\r|\n/', (string)$p['specs']) as $line) {
    if (strpos($line, ':') !== false) { list($k, $val) = explode(':', $line, 2); $specs[trim($k)] = trim($val); }
}
$related = fetch_all(PRODUCT_SELECT . 'WHERE p.category_id = ? AND p.id <> ? ORDER BY p.is_featured DESC, p.id DESC LIMIT 4', 'ii', [$p['category_id'], $p['id']]);
$relVar = variants_for($related);
require 'includes/header.php';
?>
<style>
.color-picker { display: flex; flex-wrap: wrap; gap: 12px; margin: 4px 0 18px; }
.color-btn { width: 36px; height: 36px; border-radius: 50%; border: 1px solid rgba(0,0,0,.25); cursor: pointer; padding: 0;
    box-shadow: inset 0 0 0 2px #fff; transition: transform .15s, outline-color .15s; outline: 2px solid transparent; outline-offset: 2px; }
.color-btn:hover { transform: scale(1.08); }
.color-btn.active { outline-color: #0b5fff; }
.color-name { font-weight: 400; color: #555; margin-left: 6px; }
</style>
<div class="container">
    <p class="breadcrumb"><a href="<?= url('products.php') ?>">Products</a> / <a href="<?= url('products.php#' . $p['category_slug']) ?>"><?= e($p['category_name']) ?></a> / <?= e($p['name']) ?></p>

    <div class="detail product-card" data-discount="<?= $disc ?>">
        <div class="detail-img"><?= img_tag($p['image_url'], $p['name']) ?></div>
        <div class="detail-info">
            <span class="card-cat"><?= e($p['category_name']) ?></span>
            <h1><?= e($p['name']) ?></h1>
            <div class="rating"><?= stars($p['rating']) ?> <small><?= e($p['rating']) ?> / 5</small></div>
            <div class="price-row big">
                <span class="price"><?= money(final_price($base, $disc)) ?></span>
                <?php if ($disc > 0): ?><span class="old-price"><?= money($base) ?></span><span class="badge-inline">Save <?= $disc ?>%</span><?php endif; ?>
            </div>
            <p class="desc"><?= nl2br(e($p['description'])) ?></p>

            <form method="post" action="<?= url('cart_action.php') ?>" class="ajax-cart">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="add">
                <input type="hidden" name="product_id" value="<?= $p['id'] ?>">
                <input type="hidden" name="variant_id" class="variant-input" value="<?= $has ? $sel['id'] : 0 ?>">
                <input type="hidden" name="color" class="color-input" value="<?= $hasColors ? e($selColor['name']) : '' ?>">
                <input type="hidden" name="back" value="<?= e($_SERVER['REQUEST_URI']) ?>">

                <?php if ($has): ?>
                <h4 class="label">Storage</h4>
                <div class="storage-picker large">
                    <?php foreach ($variants as $v): ?>
                    <button type="button" class="storage-btn<?= $v['id'] == $sel['id'] ? ' active' : '' ?><?= $v['stock'] < 1 ? ' soldout' : '' ?>"
                        data-variant="<?= $v['id'] ?>" data-price="<?= $v['price'] ?>" data-stock="<?= $v['stock'] ?>">
                        <strong><?= e($v['storage']) ?></strong><small><?= money(final_price($v['price'], $disc)) ?></small></button>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>

                <?php if ($hasColors): ?>
                <h4 class="label">Color<span class="color-name"><?= e($selColor['name']) ?></span></h4>
                <div class="color-picker">
                    <?php foreach ($colors as $i => $c): ?>
                    <button type="button" class="color-btn<?= $i === 0 ? ' active' : '' ?>"
                        style="background: <?= e($c['hex']) ?>"
                        title="<?= e($c['name']) ?>" aria-label="<?= e($c['name']) ?>"
                        data-color="<?= e($c['name']) ?>" data-image="<?= e((string)$c['image_url']) ?>"></button>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>

                <div class="stock <?= $stock > 0 ? ($stock <= 5 ? 'low' : 'in') : 'out' ?>">
                    <?= $stock > 0 ? ($stock <= 5 ? 'Only ' . (int)$stock . ' left' : 'In stock (' . (int)$stock . ')') : 'Out of stock' ?>
                </div>
                <div class="buy-row">
                    <input type="number" name="qty" value="1" min="1" max="10" aria-label="Quantity" class="qty-input">
                    <button class="btn btn-primary add-btn" <?= $stock < 1 ? 'disabled' : '' ?>>Add to Cart</button>
                </div>
            </form>

            <?php if ($specs): ?>
            <h4 class="label">Specifications</h4>
            <table class="spec-table"><?php foreach ($specs as $k => $val): ?><tr><th><?= e($k) ?></th><td><?= e($val) ?></td></tr><?php endforeach; ?></table>
            <?php endif; ?>
        </div>
    </div>

    <?php if ($related): ?>
    <section class="section"><div class="section-head"><h2>You may also like</h2></div>
        <div class="grid grid-4"><?php foreach ($related as $r) { echo product_card($r, $relVar[$r['id']] ?? []); } ?></div>
    </section>
    <?php endif; ?>
</div>

<?php if ($hasColors): ?>
<script>
(function () {
    var buttons = document.querySelectorAll('.color-btn');
    var input   = document.querySelector('.color-input');
    var label   = document.querySelector('.color-name');
    var img     = document.querySelector('.detail-img img');
    buttons.forEach(function (btn) {
        btn.addEventListener('click', function () {
            buttons.forEach(function (b) { b.classList.remove('active'); });
            btn.classList.add('active');
            input.value = btn.dataset.color;
            if (label) { label.textContent = btn.dataset.color; }
            if (img && btn.dataset.image) { img.src = btn.dataset.image; }
        });
    });
})();
</script>
<?php endif; ?>
<?php require 'includes/footer.php'; ?>