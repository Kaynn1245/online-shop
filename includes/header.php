<?php
/* includes/header.php - top of every public page (navbar). Set $page_title and $active before including. */
require_once __DIR__ . '/functions.php';
$page_title = $page_title ?? 'Home';
$active     = $active ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($page_title) ?> | Xi-Mas Tech Store</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= url('assets/css/style.css') ?>">
</head>
<body>
<header class="navbar">
    <div class="container nav-inner">
        <a class="logo" href="<?= url('index.php') ?>">Xi-Mas</a>

        <button class="nav-toggle" id="navToggle" aria-label="Menu"><?= icon('menu') ?></button>

        <nav class="nav-links" id="navLinks">
            <div class="nav-left">
                <a href="<?= url('products.php') ?>" class="<?= $active === 'products' ? 'active' : '' ?>">Products</a>
                <a href="<?= url('about.php') ?>" class="<?= $active === 'about' ? 'active' : '' ?>">About</a>
                <a href="<?= url('contact.php') ?>" class="<?= $active === 'contact' ? 'active' : '' ?>">Contact</a>
            </div>
            <div class="nav-right">
                <button class="nav-icon" id="searchToggle" aria-label="Search products"><?= icon('search') ?><span class="label-m">Search Products</span></button>
                <a class="nav-icon cart-link" href="<?= url('cart.php') ?>" aria-label="Cart"><?= icon('cart') ?><span class="label-m">Cart</span>
                    <span class="cart-badge" id="cartBadge"<?= cart_count() ? '' : ' hidden' ?>><?= cart_count() ?></span></a>

                <?php if (is_admin()): ?>
                    <a href="<?= url('admin/index.php') ?>" class="active-admin">Admin Dashboard</a>
                    <a href="<?= url('logout.php') ?>">Logout</a>
                    <a href="<?= url('register.php') ?>">Register</a>
                <?php elseif (is_logged_in()): ?>
                    <a href="<?= url('logout.php') ?>">Logout</a>
                <?php else: ?>
                    <a href="<?= url('register.php') ?>">Register</a>
                    <a href="<?= url('login.php') ?>" class="btn btn-primary btn-sm">Login</a>
                <?php endif; ?>
            </div>
        </nav>
    </div>
    <form class="search-bar" id="searchBar" action="<?= url('products.php') ?>" method="get">
        <div class="container">
            <input type="search" name="q" placeholder="Search iPhone, MacBook, headphones…" aria-label="Search products" value="<?= e($_GET['q'] ?? '') ?>">
            <button class="btn btn-primary btn-sm">Search</button>
        </div>
    </form>
</header>
<main>
<?php show_flash(); ?>
