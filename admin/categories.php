<?php
// admin/categories.php — QUẢN LÝ LOẠI SẢN PHẨM: Xem + Tìm kiếm (+ lối vào Thêm/Sửa/Xoá)
$pageTitle = 'Quản lý loại sản phẩm'; $activeNav = 'categories';
require_once 'includes/header.php';

$m = new AdminCategory($pdo);
$kw = trim($_GET['q'] ?? '');
$page = pageNum();
$total = $m->count($kw);
$rows = $m->search($kw, PER_PAGE, ($page - 1) * PER_PAGE);
?>
<div class="page-head">
    <div class="sub">Loại sản phẩm = điểm đến / sân bay. Tổng: <b><?= $total ?></b></div>
    <a class="btn btn-primary" href="category-form.php">+ Thêm loại sản phẩm</a>
</div>
<form class="toolbar" method="get">
    <input type="search" name="q" value="<?= h($kw) ?>" placeholder="Tìm theo mã, tên sân bay hoặc thành phố…">
    <button class="btn btn-dark" type="submit">Tìm kiếm</button>
    <?php if ($kw !== ''): ?><a class="btn btn-outline" href="categories.php">Xoá lọc</a><?php endif; ?>
</form>
<div class="table-wrap">
<?php if (!$rows): ?><div class="empty">Không tìm thấy loại sản phẩm nào.</div><?php else: ?>
<table>
    <tr><th>ID</th><th>Mã</th><th>Tên sân bay</th><th>Thành phố</th><th class="num">Chuyến đến</th><th class="num">Chuyến đi</th><th></th></tr>
    <?php foreach ($rows as $r): ?>
    <tr>
        <td class="muted"><?= $r['airport_id'] ?></td>
        <td><span class="code"><?= h($r['code']) ?></span></td>
        <td><?= h($r['name']) ?></td>
        <td><?= h($r['city']) ?></td>
        <td class="num"><?= $r['to_flights'] ?></td>
        <td class="num"><?= $r['from_flights'] ?></td>
        <td class="actions">
            <a class="btn btn-outline btn-sm" href="category-form.php?id=<?= $r['airport_id'] ?>">Sửa</a>
            <?= deleteForm('category-delete.php', (int) $r['airport_id'], 'Xoá loại sản phẩm "' . $r['city'] . ' (' . $r['code'] . ')"?') ?>
        </td>
    </tr>
    <?php endforeach; ?>
</table>
<?php endif; ?>
</div>
<?php renderPager($total, $page, 'categories.php'); ?>
<?php require_once 'includes/footer.php'; ?>
