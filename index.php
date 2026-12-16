<?php
/* index.php - Home page */
$page_title = 'Home';
require_once 'includes/header.php';

// Hero slides: change the text or image links here.
$slides = [
    ['img' => 'https://images.openai.com/static-rsc-4/L07kHowFhx9mVEHY2maPpHkWQR7DvZ6vYgHkBOs1XV_fin7wRo6BrMD61JsSehXRiHUuu05TJCdnJ8YqZZ4Uy3Eu3Eg_VH0MwgFEtOakBG_HhYGmLLuc7Tq6PDRhb8HuINWQoLB_VHOfoGsIjv4_XEEsoH3rO379MW9QTY8Hl-d5O-uMPa_IXp9bJF3dYqpR?purpose=fullsize',
     'title' => 'iPhone Duo.<br>Pick your storage.', 'text' => 'From 256GB to 2TB. Choose the capacity that fits how you shoot, store and create.', 'link' => 'products.php#ios'],
    ['img' => 'https://images.unsplash.com/photo-1517336714731-489689fd1ca8?auto=format&fit=crop&w=1600&q=80',
     'title' => 'MacBook power,<br>all day long.', 'text' => 'Thin, silent and fast. Explore MacBook Air and MacBook Pro with Apple silicon.', 'link' => 'products.php#mac'],

];

$featured  = fetch_all(PRODUCT_SELECT . 'WHERE p.is_featured = 1 ORDER BY p.id DESC LIMIT 8');
$latest    = fetch_all(PRODUCT_SELECT . 'ORDER BY p.id DESC LIMIT 10');
$best      = fetch_all(PRODUCT_SELECT . 'WHERE p.is_best_seller = 1 ORDER BY p.rating DESC LIMIT 4');
$offers    = fetch_all(PRODUCT_SELECT . 'WHERE p.discount_percent > 0 ORDER BY p.discount_percent DESC LIMIT 4');
$cats      = fetch_all('SELECT c.*, (SELECT COUNT(*) FROM products p WHERE p.category_id = c.id) AS total FROM categories c ORDER BY sort_order');
$variants  = variants_for(array_merge($featured, $latest, $best, $offers));
$catIcons  = ['ios' => 'phone', 'android' => 'phone', 'windows' => 'laptop', 'mac' => 'laptop'];
?>

<!-- HERO CAROUSEL -->
<section class="hero carousel" id="heroCarousel" data-autoplay="5500">
    <div class="hero-track">
        <?php foreach ($slides as $i => $s): ?>
        <div class="hero-slide<?= $i === 0 ? ' active' : '' ?>" style="--bg:url('<?= e($s['img']) ?>')">
            <div class="container hero-content">
                <h1><?= $s['title'] ?></h1>
                <p><?= e($s['text']) ?></p>
                <a href="<?= url($s['link']) ?>" class="btn btn-light">Shop Now</a>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <button class="car-btn prev" aria-label="Previous slide"><?= icon('left') ?></button>
    <button class="car-btn next" aria-label="Next slide"><?= icon('right') ?></button>
    <div class="hero-dots"><?php foreach ($slides as $i => $s): ?><button class="dot<?= $i === 0 ? ' active' : '' ?>" aria-label="Slide <?= $i + 1 ?>"></button><?php endforeach; ?></div>
</section>

<!-- FEATURED CATEGORIES -->
<section class="section">
    <div class="container">
        <div class="section-head"><h2>Shop by category</h2></div>
        <div class="cat-grid">
            <?php foreach ($cats as $c): ?>
            <a class="cat-card" href="<?= url('products.php#' . $c['slug']) ?>">
                <?= icon($catIcons[$c['slug']] ?? 'phone') ?>
                <h3><?= e($c['name']) ?></h3>
                <p><?= e($c['description']) ?></p>
                <small><?= (int)$c['total'] ?> products</small>
            </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- FEATURED PRODUCTS -->
<section class="section section-alt">
    <div class="container">
        <div class="section-head"><h2>Featured products</h2><a href="<?= url('products.php') ?>" class="link">View all</a></div>
        <div class="grid">
            <?php foreach ($featured as $p) { echo product_card($p, $variants[$p['id']] ?? []); } ?>
        </div>
    </div>
</section>

<!-- MIDDLE CAROUSEL: latest products -->
<section class="section">
    <div class="container">
        <div class="section-head">
            <h2>New arrivals</h2>
            <div class="slider-arrows">
                <button class="car-btn small slider-prev" aria-label="Scroll left"><?= icon('left') ?></button>
                <button class="car-btn small slider-next" aria-label="Scroll right"><?= icon('right') ?></button>
            </div>
        </div>
        <div class="slider" id="productSlider">
            <?php foreach ($latest as $p): ?>
                <div class="slide-item"><?= product_card($p, $variants[$p['id']] ?? []) ?></div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- BEST SELLERS -->
<section class="section section-alt">
    <div class="container">
        <div class="section-head"><h2>Best sellers</h2></div>
        <div class="grid grid-4">
            <?php foreach ($best as $p) { echo product_card($p, $variants[$p['id']] ?? []); } ?>
        </div>
    </div>
</section>

<!-- SPECIAL OFFERS -->
<section class="section">
    <div class="container">
        <div class="offer-banner">
            <div><h2>Special offers</h2><p>Limited-time savings on popular devices. Discounts are already applied at checkout.</p></div>
            <a class="btn btn-light" href="<?= url('products.php') ?>">Browse deals</a>
        </div>
        <div class="grid grid-4">
            <?php foreach ($offers as $p) { echo product_card($p, $variants[$p['id']] ?? []); } ?>
        </div>
    </div>
</section>

<!-- WHY CHOOSE US -->
<section class="section section-alt">
    <div class="container">
        <div class="section-head"><h2>Why choose Xi-Mas</h2></div>
        <div class="why-grid">
            <div><?= icon('shield') ?><h3>100% genuine products</h3><p>Every device is brand new, sealed and covered by the full manufacturer warranty.</p></div>
            <div><?= icon('truck') ?><h3>Fast delivery</h3><p>Orders ship within 24 hours, with free delivery on orders over $100.</p></div>
            <div><?= icon('returns') ?><h3>14-day returns</h3><p>Changed your mind? Return unopened items within 14 days for a full refund.</p></div>
            <div><?= icon('support') ?><h3>Real human support</h3><p>Talk to a person who knows the product, seven days a week.</p></div>
        </div>
    </div>
</section>

<!-- NEWSLETTER -->
<section class="section">
    <div class="container">
        <div class="newsletter">
            <div><h2>Get new deals first</h2><p>One email a week with new arrivals and price drops. Unsubscribe any time.</p></div>
            <form action="<?= url('newsletter.php') ?>" method="post">
                <?= csrf_field() ?>
                <input type="email" name="email" placeholder="you@example.com" required aria-label="Email address">
                <button class="btn btn-primary">Subscribe</button>
            </form>
        </div>
    </div>
</section>

<?php require 'includes/footer.php'; ?>
