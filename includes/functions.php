<?php
/*
 * includes/functions.php  -  helper functions used by every page
 */
require_once __DIR__ . '/../config/db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();          // sessions store login info and the shopping cart
}

/* ---------- small helpers ---------- */

// Escape text before printing it in HTML (prevents XSS attacks).
function e($text) { return htmlspecialchars((string)$text, ENT_QUOTES, 'UTF-8'); }

// Build a link: url('products.php') -> /tech-store/products.php
function url($path = '') { return BASE_URL . '/' . ltrim($path, '/'); }

function redirect($path) { header('Location: ' . $path); exit; }

function money($n) { return '$' . number_format((float)$n, 2); }

// Price after discount percentage.
function final_price($price, $discount) { return round($price * (1 - $discount / 100), 2); }

/* ---------- database shortcuts (prepared statements) ---------- */

// Run a query with ? placeholders. $types e.g. 'si' = string, integer.
function run($sql, $types = '', $params = []) {
    global $conn;
    $stmt = $conn->prepare($sql);
    if ($types !== '') { $stmt->bind_param($types, ...$params); }
    $stmt->execute();
    return $stmt;
}
function fetch_all($sql, $types = '', $params = []) {
    return run($sql, $types, $params)->get_result()->fetch_all(MYSQLI_ASSOC);
}
function fetch_one($sql, $types = '', $params = []) {
    $rows = fetch_all($sql, $types, $params);
    return $rows ? $rows[0] : null;
}

/* ---------- flash messages (shown once after a redirect) ---------- */
function set_flash($type, $msg) { $_SESSION['flash'] = ['type' => $type, 'msg' => $msg]; }
function show_flash() {
    if (!empty($_SESSION['flash'])) {
        $f = $_SESSION['flash']; unset($_SESSION['flash']);
        echo '<div class="container"><div class="alert alert-' . e($f['type']) . '">' . e($f['msg']) . '</div></div>';
    }
}

/* ---------- CSRF protection for forms ---------- */
function csrf_token() {
    if (empty($_SESSION['csrf'])) { $_SESSION['csrf'] = bin2hex(random_bytes(16)); }
    return $_SESSION['csrf'];
}
function csrf_field() { return '<input type="hidden" name="csrf" value="' . csrf_token() . '">'; }
function csrf_ok() {
    return isset($_POST['csrf'], $_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $_POST['csrf']);
}

/* ---------- authentication ---------- */
function is_logged_in() { return !empty($_SESSION['user_id']); }
function is_admin()     { return is_logged_in() && ($_SESSION['role'] ?? '') === 'admin'; }

// Call at the top of admin pages: only admins may continue.
function require_admin() {
    if (!is_admin()) {
        set_flash('error', 'Admin access only. Please log in with an admin account.');
        redirect(url('login.php'));
    }
}

/* ---------- shopping cart (stored in $_SESSION['cart']) ---------- */
// Each cart line: key "productId-variantId" => [product_id, variant_id, storage, price, qty]

function cart_count() {
    $n = 0;
    foreach ($_SESSION['cart'] ?? [] as $line) { $n += $line['qty']; }
    return $n;
}

// Load cart lines with fresh product data (name, image, real price, stock) from MySQL.
function cart_items() {
    $items = [];
    foreach ($_SESSION['cart'] ?? [] as $key => $line) {
        $p = fetch_one('SELECT id, name, image_url, price, stock, discount_percent FROM products WHERE id = ?', 'i', [$line['product_id']]);
        if (!$p) { unset($_SESSION['cart'][$key]); continue; }
        $price = $p['price']; $stock = $p['stock']; $storage = null;
        if ($line['variant_id']) {
            $v = fetch_one('SELECT storage, price, stock FROM product_variants WHERE id = ? AND product_id = ?', 'ii', [$line['variant_id'], $p['id']]);
            if (!$v) { unset($_SESSION['cart'][$key]); continue; }
            $price = $v['price']; $stock = $v['stock']; $storage = $v['storage'];
        }
        $unit = final_price($price, $p['discount_percent']);
        $_SESSION['cart'][$key]['price'] = $unit;           // keep the saved price up to date
        $items[] = [
            'key' => $key, 'product_id' => $p['id'], 'variant_id' => $line['variant_id'],
            'name' => $p['name'], 'image_url' => $p['image_url'], 'storage' => $storage,
            'price' => $unit, 'qty' => $line['qty'], 'stock' => $stock,
            'line_total' => $unit * $line['qty'],
        ];
    }
    return $items;
}
function cart_total($items) { $t = 0; foreach ($items as $i) { $t += $i['line_total']; } return $t; }

/* ---------- products ---------- */

// SQL snippet: price/stock shown on cards. iPhones with storage options use the variants.
const PRODUCT_SELECT = "SELECT p.*, c.name AS category_name, c.slug AS category_slug,
    IF(p.has_storage = 1, (SELECT MIN(price) FROM product_variants v WHERE v.product_id = p.id), p.price) AS display_price,
    IF(p.has_storage = 1, (SELECT COALESCE(SUM(stock),0) FROM product_variants v WHERE v.product_id = p.id), p.stock) AS display_stock
    FROM products p JOIN categories c ON c.id = p.category_id ";

// Get all storage options for a list of products: [product_id => [variants]]
function variants_for($products) {
    $ids = [];
    foreach ($products as $p) { if ($p['has_storage']) { $ids[] = (int)$p['id']; } }
    $out = [];
    if ($ids) {
        $rows = fetch_all('SELECT * FROM product_variants WHERE product_id IN (' . implode(',', $ids) . ') ORDER BY product_id, sort_order');
        foreach ($rows as $r) { $out[$r['product_id']][] = $r; }
    }
    return $out;
}

function stars($rating) {
    $full = (int)round($rating);
    return '<span class="stars" title="' . e($rating) . ' / 5">' . str_repeat('★', $full) . '<span class="off">' . str_repeat('★', 5 - $full) . '</span></span>';
}

// Show product images from the URL saved in the database; fall back to a placeholder if the URL is broken.
function img_tag($url, $alt, $class = '') {
    $fallback = url('assets/images/placeholder.svg');
    $src = trim($url) !== '' ? $url : $fallback;
    return '<img class="' . e($class) . '" src="' . e($src) . '" alt="' . e($alt) . '" loading="lazy" onerror="this.onerror=null;this.src=\'' . $fallback . '\'">';
}

// Draw one product card (used on home page and products page).
function product_card($p, $variants = []) {
    $has = $p['has_storage'] && $variants;
    $disc = (int)$p['discount_percent'];
    // default selection: first variant that is in stock
    $sel = null;
    if ($has) { foreach ($variants as $v) { if ($v['stock'] > 0) { $sel = $v; break; } } if (!$sel) { $sel = $variants[0]; } }
    $base  = $has ? $sel['price'] : $p['price'];
    $stock = $has ? $sel['stock'] : $p['stock'];
    $now   = final_price($base, $disc);
    ob_start(); ?>
    <article class="card product-card" data-discount="<?= $disc ?>">
        <a class="card-img" href="<?= url('product_details.php?id=' . $p['id']) ?>">
            <?= img_tag($p['image_url'], $p['name']) ?>
            <?php if ($disc > 0): ?><span class="badge-discount">-<?= $disc ?>%</span><?php endif; ?>
        </a>
        <div class="card-body">
            <span class="card-cat"><?= e($p['category_name']) ?></span>
            <h3><a href="<?= url('product_details.php?id=' . $p['id']) ?>"><?= e($p['name']) ?></a></h3>
            <div class="rating"><?= stars($p['rating']) ?> <small><?= e($p['rating']) ?></small></div>

            <?php if ($has): ?>
            <div class="storage-picker" role="radiogroup" aria-label="Storage">
                <?php foreach ($variants as $v): ?>
                    <button type="button" class="storage-btn<?= $v['id'] == $sel['id'] ? ' active' : '' ?><?= $v['stock'] < 1 ? ' soldout' : '' ?>"
                        data-variant="<?= $v['id'] ?>" data-price="<?= $v['price'] ?>" data-stock="<?= $v['stock'] ?>"><?= e($v['storage']) ?></button>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>

            <div class="price-row">
                <span class="price"><?= money($now) ?></span>
                <?php if ($disc > 0): ?><span class="old-price"><?= money($base) ?></span><?php endif; ?>
            </div>
            <div class="stock <?= $stock > 0 ? ($stock <= 5 ? 'low' : 'in') : 'out' ?>">
                <?= $stock > 0 ? ($stock <= 5 ? 'Only ' . (int)$stock . ' left' : 'In stock (' . (int)$stock . ')') : 'Out of stock' ?>
            </div>
            <div class="card-actions">
                <a class="btn btn-ghost btn-sm" href="<?= url('product_details.php?id=' . $p['id']) ?>">View Details</a>
                <form method="post" action="<?= url('cart_action.php') ?>" class="ajax-cart">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="add">
                    <input type="hidden" name="product_id" value="<?= $p['id'] ?>">
                    <input type="hidden" name="variant_id" class="variant-input" value="<?= $has ? $sel['id'] : 0 ?>">
                    <input type="hidden" name="back" value="<?= e($_SERVER['REQUEST_URI']) ?>">
                    <button class="btn btn-primary btn-sm add-btn" <?= $stock < 1 ? 'disabled' : '' ?>>Add to Cart</button>
                </form>
            </div>
        </div>
    </article>
    <?php return ob_get_clean();
}

/* ---------- inline SVG icons ---------- */
function icon($name) {
    $p = [
        'cart' => '<circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/>',
        'search' => '<circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>',
        'left' => '<polyline points="15 18 9 12 15 6"/>', 'right' => '<polyline points="9 18 15 12 9 6"/>',
        'up' => '<line x1="12" y1="19" x2="12" y2="5"/><polyline points="5 12 12 5 19 12"/>',
        'truck' => '<rect x="1" y="3" width="15" height="13"/><polygon points="16 8 20 8 23 11 23 16 16 16 16 8"/><circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/>',
        'shield' => '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>',
        'support' => '<path d="M3 18v-6a9 9 0 0 1 18 0v6"/><path d="M21 19a2 2 0 0 1-2 2h-1a2 2 0 0 1-2-2v-3a2 2 0 0 1 2-2h3zM3 19a2 2 0 0 0 2 2h1a2 2 0 0 0 2-2v-3a2 2 0 0 0-2-2H3z"/>',
        'returns' => '<polyline points="23 4 23 10 17 10"/><path d="M20.49 15a9 9 0 1 1-2.12-9.36L23 10"/>',
        'menu' => '<line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="18" x2="21" y2="18"/>',
        'phone' => '<rect x="5" y="2" width="14" height="20" rx="2"/><line x1="12" y1="18" x2="12.01" y2="18"/>',
        'laptop' => '<rect x="3" y="4" width="18" height="12" rx="2"/><line x1="2" y1="20" x2="22" y2="20"/>',
        'telegram' => '<line x1="22" y1="2" x2="11" y2="13"/><polygon points="22 2 15 22 11 13 2 9 22 2"/>',
        'whatsapp' => '<path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"/><path d="M9 8.5c0 3.5 3 6.5 6.5 6.5l1-1.5-2-1-1 .8c-1-.4-2-1.4-2.4-2.4l.8-1-1-2L9 8.5z"/>',
        'facebook' => '<path d="M18 2h-3a5 5 0 0 0-5 5v3H7v4h3v8h4v-8h3l1-4h-4V7a1 1 0 0 1 1-1h3z"/>',
        'instagram' => '<rect x="2" y="2" width="20" height="20" rx="5" ry="5"/><path d="M16 11.37A4 4 0 1 1 12.63 8 4 4 0 0 1 16 11.37z"/><line x1="17.5" y1="6.5" x2="17.51" y2="6.5"/>',
        'twitter' => '<path d="M23 3a10.9 10.9 0 0 1-3.14 1.53 4.48 4.48 0 0 0-7.86 3v1A10.66 10.66 0 0 1 3 4s-4 9 5 13a11.64 11.64 0 0 1-7 2c9 5 20 0 20-11.5a4.5 4.5 0 0 0-.08-.83A7.72 7.72 0 0 0 23 3z"/>',
        'youtube' => '<path d="M22.54 6.42a2.78 2.78 0 0 0-1.94-2C18.88 4 12 4 12 4s-6.88 0-8.6.46a2.78 2.78 0 0 0-1.94 2A29 29 0 0 0 1 11.75a29 29 0 0 0 .46 5.33A2.78 2.78 0 0 0 3.4 19c1.72.46 8.6.46 8.6.46s6.88 0 8.6-.46a2.78 2.78 0 0 0 1.94-2 29 29 0 0 0 .46-5.25 29 29 0 0 0-.46-5.33z"/><polygon points="9.75 15.02 15.5 11.75 9.75 8.48 9.75 15.02"/>',
    ];
    return '<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . ($p[$name] ?? '') . '</svg>';
}