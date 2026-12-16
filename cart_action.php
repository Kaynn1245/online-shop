<?php
/*
 * cart_action.php - handles add / update / remove for the shopping cart.
 * Works with normal form posts AND with JavaScript (AJAX) for the live cart badge.
 * Each cart line is product + storage + COLOR, so the same phone in two colors = two lines.
 */
require_once 'includes/functions.php';

$ajax = ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'fetch';

// Send the answer: JSON for AJAX, redirect for normal forms.
function respond($ok, $msg, $ajax, $back) {
    if ($ajax) {
        header('Content-Type: application/json');
        echo json_encode(['ok' => $ok, 'message' => $msg, 'count' => cart_count()]);
        exit;
    }
    set_flash($ok ? 'success' : 'error', $msg);
    redirect($back);
}

// cart line key: product-variant-color (color part is empty for products without colors)
function line_key($product_id, $variant_id, $color) {
    return $product_id . '-' . $variant_id . ($color !== '' ? '-' . substr(md5($color), 0, 8) : '');
}

// how many of this product/storage are in the cart in OTHER color lines (stock is shared between colors)
function other_lines_qty($product_id, $variant_id, $exceptKey) {
    $sum = 0;
    foreach ($_SESSION['cart'] as $k => $line) {
        if ((string)$k !== (string)$exceptKey && (int)$line['product_id'] === (int)$product_id && (int)$line['variant_id'] === (int)$variant_id) {
            $sum += (int)$line['qty'];
        }
    }
    return $sum;
}

$back = url('cart.php');
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_ok()) { respond(false, 'Invalid request. Please try again.', $ajax, $back); }

// only allow going back to a page on this site
if (!empty($_POST['back']) && strpos($_POST['back'], '/') === 0 && strpos($_POST['back'], '//') !== 0) { $back = $_POST['back']; }

$action     = $_POST['action'] ?? '';
$product_id = (int)($_POST['product_id'] ?? 0);
$variant_id = (int)($_POST['variant_id'] ?? 0);
$color      = trim((string)($_POST['color'] ?? ''));
$key        = line_key($product_id, $variant_id, $color);
$_SESSION['cart'] = $_SESSION['cart'] ?? [];

/* ---------- ADD ---------- */
if ($action === 'add') {
    $qty = max(1, min(10, (int)($_POST['qty'] ?? 1)));
    $p = fetch_one('SELECT id, name, price, stock, has_storage, discount_percent FROM products WHERE id = ?', 'i', [$product_id]);
    if (!$p) { respond(false, 'Product not found.', $ajax, $back); }

    // iPhones need a valid storage option; other products never use one
    if ($p['has_storage']) {
        $v = fetch_one('SELECT * FROM product_variants WHERE id = ? AND product_id = ?', 'ii', [$variant_id, $p['id']]);
        if (!$v) { respond(false, 'Please choose a storage option first.', $ajax, $back); }
        $stock = $v['stock']; $price = $v['price']; $storage = $v['storage'];
    } else {
        $variant_id = 0;
        $stock = $p['stock']; $price = $p['price']; $storage = null;
    }

    // products that have colors need a valid color; others never use one
    $colorRows = fetch_all('SELECT name FROM product_colors WHERE product_id = ?', 'i', [$p['id']]);
    if ($colorRows) {
        $valid = false;
        foreach ($colorRows as $cr) { if ($cr['name'] === $color) { $valid = true; break; } }
        if (!$valid) { respond(false, 'Please choose a color first.', $ajax, $back); }
    } else {
        $color = '';
    }
    $key = line_key($p['id'], $variant_id, $color);

    // check stock (including what is already in the cart, in any color)
    $already = $_SESSION['cart'][$key]['qty'] ?? 0;
    $inCart  = $already + other_lines_qty($p['id'], $variant_id, $key);
    if ($stock < 1) { respond(false, 'Sorry, this item is out of stock.', $ajax, $back); }
    if ($inCart + $qty > $stock) { respond(false, 'Only ' . $stock . ' available. You already have ' . $inCart . ' in your cart.', $ajax, $back); }

    $_SESSION['cart'][$key] = [
        'product_id' => $p['id'], 'variant_id' => $variant_id, 'storage' => $storage,
        'color' => $color !== '' ? $color : null,
        'price' => final_price($price, $p['discount_percent']), 'qty' => $already + $qty,
    ];
    $extra = array_filter([$storage, $color !== '' ? $color : null]);
    respond(true, $p['name'] . ($extra ? ' (' . implode(', ', $extra) . ')' : '') . ' added to cart.', $ajax, $back);
}

/* ---------- REMOVE / INC / DEC ---------- */
// find the line by its exact cart key (sent from cart.php)
$lineKey = (string)($_POST['key'] ?? '');
if ($lineKey === '') { $lineKey = $key; } // fallback to the old behaviour

if (isset($_SESSION['cart'][$lineKey])) {
    // take product/variant from the saved line, not from the form
    $line       = $_SESSION['cart'][$lineKey];
    $product_id = (int)$line['product_id'];
    $variant_id = (int)$line['variant_id'];

    if ($action === 'remove') {
        unset($_SESSION['cart'][$lineKey]);
        respond(true, 'Item removed from cart.', $ajax, $back);
    }

    if ($action === 'inc' || $action === 'dec') {
        $qty = (int)$line['qty'] + ($action === 'inc' ? 1 : -1);

        if ($variant_id) { $r = fetch_one('SELECT stock FROM product_variants WHERE id = ?', 'i', [$variant_id]); }
        else             { $r = fetch_one('SELECT stock FROM products WHERE id = ?', 'i', [$product_id]); }
        $stock = $r ? (int)$r['stock'] : 0;

        if ($qty < 1) {
            unset($_SESSION['cart'][$lineKey]);
            respond(true, 'Item removed from cart.', $ajax, $back);
        }
        if ($qty + other_lines_qty($product_id, $variant_id, $lineKey) > $stock) {
            respond(false, 'Only ' . $stock . ' in stock.', $ajax, $back);
        }
        $_SESSION['cart'][$lineKey]['qty'] = $qty;
        respond(true, 'Cart updated.', $ajax, $back);
    }
}
respond(false, 'Nothing to update.', $ajax, $back);