<?php
/* about.php */
$page_title = 'About'; $active = 'about';
require_once 'includes/header.php';
?>
<section class="page-head"><div class="container"><h1>About Xi-Mas</h1><p>A small team that loves good technology.</p></div></section>
<div class="container">
    <section class="section two-col-text">
        <div>
            <h2>Our story</h2>
            <p>Xi-Mas started as a repair counter and grew into a full technology store. We sell phones, laptops, tablets and accessories from the brands our own friends and families trust, and we only stock what we would use ourselves.</p>
            <p>Every product is genuine, brand new and backed by its manufacturer warranty. If something goes wrong, you talk to a person who can fix it.</p>
        </div>
        <div class="callout">
            <h3>Our mission</h3>
            <p>Make buying technology clear and fair: honest specs, transparent prices and support that continues after the sale.</p>
        </div>
    </section>
    <section class="section">
        <div class="section-head"><h2>Why choose us</h2></div>
        <div class="why-grid">
            <div><?= icon('shield') ?><h3>Genuine products</h3><p>Sealed, authentic devices with full warranty.</p></div>
            <div><?= icon('truck') ?><h3>Fast delivery</h3><p>Shipped within 24 hours of your order.</p></div>
            <div><?= icon('returns') ?><h3>Easy returns</h3><p>14 days to return unopened items.</p></div>
            <div><?= icon('support') ?><h3>Expert help</h3><p>Advice from people who know the products.</p></div>
        </div>
    </section>
</div>
<?php require 'includes/footer.php'; ?>
