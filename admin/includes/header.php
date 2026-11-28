<?php
// admin/includes/header.php — khung giao diện quản trị (sidebar + topbar). Trang gọi đặt $pageTitle, $activeNav.
require_once __DIR__ . '/bootstrap.php';
$pageTitle = $pageTitle ?? 'Quản trị';
$activeNav = $activeNav ?? '';
$me = currentUser();
$nav = [
    'dashboard'  => ['index.php',      '📊', 'Trang chủ quản trị'],
    'categories' => ['categories.php', '🗂️', 'Loại sản phẩm'],
    'products'   => ['products.php',   '✈️', 'Sản phẩm (chuyến bay)'],
    'orders'     => ['orders.php',     '🧾', 'Đơn hàng'],
    'users'      => ['users.php',      '👥', 'Người dùng'],
];
$flash = flash();
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= h($pageTitle) ?> — SkyGo Admin</title>
    <link rel="stylesheet" href="assets/admin.css">
</head>
<body>
<aside class="sidebar" id="sidebar">
    <a href="index.php" class="brand"><span>✈</span> SkyGo <small>Admin</small></a>
    <nav>
        <?php foreach ($nav as $key => [$href, $icon, $label]): ?>
            <a href="<?= $href ?>" class="<?= $activeNav === $key ? 'active' : '' ?>"><span class="ic"><?= $icon ?></span><?= h($label) ?></a>
        <?php endforeach; ?>
    </nav>
    <a href="../index.php" class="to-site" target="_blank">↗ Xem site bán vé</a>
</aside>
<div class="main">
    <header class="topbar">
        <button class="burger" type="button" id="burger" aria-label="Mở menu">☰</button>
        <h1><?= h($pageTitle) ?></h1>
        <div class="who">
            <span class="avatar"><?= h(mb_strtoupper(mb_substr($me['full_name'], 0, 1))) ?></span>
            <span class="name"><?= h($me['full_name']) ?></span>
            <a href="logout.php" class="btn btn-outline btn-sm">Đăng xuất</a>
        </div>
    </header>
    <main class="content">
    <?php if ($flash): ?><div class="alert <?= $flash['type'] === 'ok' ? 'ok' : 'err' ?>"><?= h($flash['msg']) ?></div><?php endif; ?>
