<?php
// includes/header.php — đầu trang dùng chung. Biến $pageTitle, $activeNav do trang gọi đặt.
require_once __DIR__ . '/../config.php';
$pageTitle = $pageTitle ?? 'SkyGo — Đặt vé máy bay';
$activeNav = $activeNav ?? '';
$user = currentUser();
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= h($pageTitle) ?></title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<header class="site-header">
    <div class="container nav-bar">
        <a href="index.php" class="logo"><span class="mark">✈</span> SkyGo</a>
        <nav class="nav-links">
            <a href="index.php" class="<?= $activeNav === 'home' ? 'active' : '' ?>">Trang chủ</a>
            <a href="category.php" class="<?= $activeNav === 'category' ? 'active' : '' ?>">Điểm đến</a>
            <a href="products.php" class="<?= $activeNav === 'products' ? 'active' : '' ?>">Chuyến bay</a>
        </nav>
        <div class="nav-actions">
            <a href="cart.php" class="cart-link">🛒 Giỏ hàng <span class="cart-badge"><?= cartCount() ?></span></a>
            <?php if ($user): ?>
                <span class="user-chip">
                    <span class="user-avatar"><?= h(mb_strtoupper(mb_substr($user['full_name'], 0, 1))) ?></span>
                    <?= h($user['full_name']) ?>
                </span>
                <?php if (isAdmin()): ?><a href="admin/index.php" class="btn btn-ghost btn-sm">Quản trị</a><?php endif; ?>
                <a href="logout.php" class="btn btn-ghost btn-sm">Đăng xuất</a>
            <?php else: ?>
                <a href="login.php" class="btn btn-ghost btn-sm">Đăng nhập</a>
                <a href="register.php" class="btn btn-primary btn-sm">Đăng ký</a>
            <?php endif; ?>
        </div>
    </div>
</header>
