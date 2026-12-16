<?php
/* cart.php - shopping cart page */
$page_title = 'Your Cart';
require_once 'includes/header.php';
$items = cart_items();
$total = cart_total($items);
?>
<section class="page-head"><div class="container"><h1>Your cart</h1></div></section>
<div class="container">
<?php if (!$items): ?>
    <div class="empty-box">
        <div class="empty-icon"><?= icon('cart') ?></div>
        <h2>Your cart is empty</h2>
        <p>Add a phone, laptop or accessory and it will show up here.</p>
        <a class="btn btn-primary" href="<?= url('products.php') ?>">Start shopping</a>
    </div>
<?php else: ?>
    <div class="cart-layout">
        <div class="cart-list">
            <?php foreach ($items as $it):
                $itColor = (string)($it['color'] ?? '');
                $itKey   = (string)($it['key'] ?? '');
            ?>
            <div class="cart-row">
                <a class="cart-img" href="<?= url('product_details.php?id=' . $it['product_id']) ?>"><?= img_tag($it['image_url'], $it['name']) ?></a>
                <div class="cart-info">
                    <h3><a href="<?= url('product_details.php?id=' . $it['product_id']) ?>"><?= e($it['name']) ?></a></h3>
                    <?php if ($it['storage']): ?><span class="chip">Storage: <?= e($it['storage']) ?></span><?php endif; ?>
                    <?php if ($itColor !== ''): ?><span class="chip">Color: <?= e($itColor) ?></span><?php endif; ?>
                    <div class="muted"><?= money($it['price']) ?> each</div>
                    <?php if ($it['qty'] > $it['stock']): ?><div class="stock out">Only <?= (int)$it['stock'] ?> in stock now. Please lower the quantity.</div><?php endif; ?>
                </div>
                <div class="qty-box">
                    <?php foreach (['dec' => '−', 'inc' => '+'] as $act => $sym): ?>
                    <form method="post" action="<?= url('cart_action.php') ?>">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="<?= $act ?>">
                        <input type="hidden" name="key" value="<?= e($itKey) ?>">
                        <input type="hidden" name="product_id" value="<?= $it['product_id'] ?>">
                        <input type="hidden" name="variant_id" value="<?= (int)$it['variant_id'] ?>">
                        <input type="hidden" name="color" value="<?= e($itColor) ?>">
                        <button aria-label="<?= $act === 'inc' ? 'Increase' : 'Decrease' ?> quantity"><?= $sym ?></button>
                    </form>
                    <?php if ($act === 'dec'): ?><span><?= (int)$it['qty'] ?></span><?php endif; ?>
                    <?php endforeach; ?>
                </div>
                <div class="line-total"><?= money($it['line_total']) ?></div>
                <form method="post" action="<?= url('cart_action.php') ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="remove">
                    <input type="hidden" name="key" value="<?= e($itKey) ?>">
                    <input type="hidden" name="product_id" value="<?= $it['product_id'] ?>">
                    <input type="hidden" name="variant_id" value="<?= (int)$it['variant_id'] ?>">
                    <input type="hidden" name="color" value="<?= e($itColor) ?>">
                    <button class="remove" aria-label="Remove item">Remove</button>
                </form>
            </div>
            <?php endforeach; ?>
        </div>
        <aside class="summary">
            <h3>Order summary</h3>
            <div class="sum-row"><span>Subtotal</span><span><?= money($total) ?></span></div>
            <div class="sum-row"><span>Shipping</span><span>Free</span></div>
            <div class="sum-row total"><span>Total</span><span><?= money($total) ?></span></div>
            <a class="btn btn-primary btn-block" href="<?= url('checkout.php') ?>">Proceed to checkout</a>
            <a class="btn btn-ghost btn-block" href="<?= url('products.php') ?>">Continue shopping</a>
        </aside>
    </div>
<?php endif; ?>
</div>
<?php require 'includes/footer.php'; ?>