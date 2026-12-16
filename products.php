<?php
/* products.php - four category sections, search, sorting */
$page_title = 'Products';
$active = 'products';
require_once 'includes/header.php';

$q    = trim($_GET['q'] ?? '');
$sort = $_GET['sort'] ?? '';

// ORDER BY is chosen from a fixed list (never from user text) so it is safe.
$orderBy = "(p.name = 'iPhone Duo') DESC, (p.name LIKE 'iPhone 18%') DESC, p.id ASC";if ($sort === 'low')  { $orderBy = 'display_price * (1 - p.discount_percent/100) ASC'; }
if ($sort === 'high') { $orderBy = 'display_price * (1 - p.discount_percent/100) DESC'; }

$cats = fetch_all('SELECT * FROM categories ORDER BY sort_order');
$sections = []; $all = []; $found = 0;
foreach ($cats as $c) {
    $sql = PRODUCT_SELECT . 'WHERE p.category_id = ? ';
    $types = 'i'; $params = [$c['id']];
    if ($q !== '') {
        $sql .= 'AND (p.name LIKE ? OR p.description LIKE ? OR p.product_type LIKE ?) ';
        $like = '%' . $q . '%'; $types .= 'sss'; array_push($params, $like, $like, $like);
    }
    $sql .= 'ORDER BY ' . $orderBy;
    $rows = fetch_all($sql, $types, $params);
    $sections[$c['id']] = $rows; $all = array_merge($all, $rows); $found += count($rows);
}
$variants = variants_for($all);
?>
<section class="page-head">
    <div class="container">
        <h1>Products</h1>
        <p>Browse phones, laptops, tablets and accessories by platform.</p>
    </div>
</section>

<div class="container">
    <form class="toolbar" method="get" action="">
        <input type="search" name="q" placeholder="Search products…" value="<?= e($q) ?>" aria-label="Search products">
        <select name="sort" aria-label="Sort by price" onchange="this.form.submit()">
            <option value="">Sort: Featured</option>
            <option value="low"  <?= $sort === 'low'  ? 'selected' : '' ?>>Price: Low to High</option>
            <option value="high" <?= $sort === 'high' ? 'selected' : '' ?>>Price: High to Low</option>
        </select>
        <button class="btn btn-primary">Search</button>
        <?php if ($q !== '' || $sort !== ''): ?><a class="btn btn-ghost" href="<?= url('products.php') ?>">Clear</a><?php endif; ?>
    </form>

    <!-- category buttons: scroll to each section -->
    <nav class="cat-tabs" aria-label="Categories">
        <?php foreach ($cats as $c): ?><a href="#<?= e($c['slug']) ?>" data-scroll><?= e($c['name']) ?> <span><?= count($sections[$c['id']]) ?></span></a><?php endforeach; ?>
    </nav>

    <?php if ($found === 0): ?>
        <div class="empty-box">
            <h2>No products found</h2>
            <p>We couldn't find anything for “<?= e($q) ?>”. Try a different word or clear the search.</p>
            <a class="btn btn-primary" href="<?= url('products.php') ?>">Show all products</a>
        </div>
    <?php endif; ?>

    <?php foreach ($cats as $c): $rows = $sections[$c['id']]; if ($found === 0) { break; } ?>
    <section class="prod-section" id="<?= e($c['slug']) ?>">
        <div class="section-head"><h2><?= e($c['name']) ?></h2><small class="muted"><?= count($rows) ?> items</small></div>
        <?php if ($rows): ?>
            <div class="grid">
                <?php foreach ($rows as $p) { echo product_card($p, $variants[$p['id']] ?? []); } ?>
            </div>
        <?php else: ?>
            <div class="empty-box small"><p>No <?= e($c['name']) ?> match your search.</p></div>
        <?php endif; ?>
    </section>
    <?php endforeach; ?>
</div>
<?php require 'includes/footer.php'; ?>
