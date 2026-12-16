<?php
/* admin/includes/admin_header.php - protects every admin page and draws the sidebar */
require_once __DIR__ . '/../../includes/functions.php';
require_admin();                       // normal customers are sent away
ob_start();                            // lets pages redirect after the header HTML has been created
$admin_title  = $admin_title  ?? 'Dashboard';
$admin_active = $admin_active ?? '';
$nav = [
    'dashboard'  => ['index.php',      'Dashboard'],
    'products'   => ['products.php',   'Products'],
    'categories' => ['categories.php', 'Categories'],
    'orders'     => ['orders.php',     'Orders'],
    'customers'  => ['customers.php',  'Customers'],
    'messages'   => ['messages.php',   'Messages'],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($admin_title) ?> | Xi-Mas Admin</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= url('assets/css/style.css') ?>">
    <link rel="stylesheet" href="<?= url('assets/css/admin.css') ?>">
</head>
<body class="admin-body">
<aside class="sidebar" id="sidebar">
    <a class="logo" href="<?= url('admin/index.php') ?>">Xi-Mas Admin</a>
    <nav>
        <?php foreach ($nav as $key => $n): ?>
            <a href="<?= url('admin/' . $n[0]) ?>" class="<?= $admin_active === $key ? 'on' : '' ?>"><?= e($n[1]) ?></a>
        <?php endforeach; ?>
    </nav>
    <div class="side-bottom">
        <a href="<?= url('index.php') ?>">View store</a>
        <a href="<?= url('logout.php') ?>">Logout</a>
        <small>Signed in as <?= e($_SESSION['name'] ?? 'Admin') ?></small>
    </div>
</aside>
<div class="admin-main">
    <div class="admin-top">
        <button class="side-toggle" onclick="document.getElementById('sidebar').classList.toggle('open')" aria-label="Menu">☰</button>
        <h1><?= e($admin_title) ?></h1>
    </div>
    <div class="admin-content">
    <?php
    if (!empty($_SESSION['flash'])) { $f = $_SESSION['flash']; unset($_SESSION['flash']); echo '<div class="alert alert-' . e($f['type']) . '">' . e($f['msg']) . '</div>'; }
    ?>
