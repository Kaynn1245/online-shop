<?php /* includes/footer.php - bottom of every public page */
require __DIR__ . '/../config/social.php';   // your social links live here
?>
</main>
<footer class="footer">
    <div class="container footer-grid">
        <div>
            <a class="logo" href="<?= url('index.php') ?>">Xi-Mas</a>
            <p class="muted">Premium phones, laptops and accessories, picked by people who actually use them. Fast delivery and honest support.</p>
            <div class="social">
                <?php foreach ($social_links as $key => $s): if (trim($s['url']) === '') { continue; } ?>
                    <a href="<?= e($s['url']) ?>" target="_blank" rel="noopener noreferrer" aria-label="<?= e($s['label']) ?>" title="<?= e($s['label']) ?>"><?= icon($key) ?></a>
                <?php endforeach; ?>
            </div>
        </div>
        <div>
            <h4>Quick Links</h4>
            <a href="<?= url('index.php') ?>">Home</a>
            <a href="<?= url('products.php') ?>">All Products</a>
            <a href="<?= url('about.php') ?>">About Us</a>
            <a href="<?= url('contact.php') ?>">Contact</a>
            <a href="<?= url('cart.php') ?>">Your Cart</a>
        </div>
        <div>
            <h4>Categories</h4>
            <a href="<?= url('products.php#ios') ?>">iOS Products</a>
            <a href="<?= url('products.php#android') ?>">Android Products</a>
            <a href="<?= url('products.php#windows') ?>">Windows Products</a>
            <a href="<?= url('products.php#mac') ?>">Mac Products</a>
        </div>
        <div>
            <h4>Customer Service</h4>
            <a href="<?= url('contact.php') ?>">Help Center</a>
            <a href="<?= url('contact.php') ?>">Shipping &amp; Delivery</a>
            <a href="<?= url('contact.php') ?>">Returns &amp; Warranty</a>
            <a href="<?= url('login.php') ?>">My Account</a>
        </div>
        <div>
            <h4>Contact</h4>
            <p class="muted">Street 271, Chak Angkre Kroam<br>Phnom Penh, Cambodia<br>+855 096 698 2945<br>ilussion132@gmail.com</p>
        </div>
    </div>
    <div class="container footer-bottom">
        <span>&copy; <?= date('Y') ?> Xi-Mas Tech Store. All rights reserved.</span>
        <span class="muted">Best Quality @Made By KonKhmer</span>
    </div>
</footer>
<button class="to-top" id="toTop" aria-label="Back to top" hidden><?= icon('up') ?></button>
<div class="toast" id="toast" role="status"></div>
<script src="<?= url('assets/js/main.js') ?>"></script>
</body>
</html>