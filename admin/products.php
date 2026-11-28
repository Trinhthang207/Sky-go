<?php
// admin/products.php — QUẢN LÝ SẢN PHẨM (chuyến bay): Xem + Tìm kiếm + lọc theo loại / hãng
$pageTitle = 'Quản lý sản phẩm (chuyến bay)'; $activeNav = 'products';
require_once 'includes/header.php';

$m = new AdminFlight($pdo);
$fl = ['q' => trim($_GET['q'] ?? ''), 'category' => (int) ($_GET['category'] ?? 0), 'airline' => (int) ($_GET['airline'] ?? 0)];
$page = pageNum();
$total = $m->count($fl);
$rows = $m->search($fl, PER_PAGE, ($page - 1) * PER_PAGE);
$cats = (new AdminCategory($pdo))->all();
$airlines = $m->airlines();
?>
<div class="page-head">
    <div class="sub">Tổng: <b><?= $total ?></b> chuyến bay</div>
    <a class="btn btn-primary" href="product-form.php">+ Thêm chuyến bay</a>
</div>
<form class="toolbar" method="get">
    <input type="search" name="q" value="<?= h($fl['q']) ?>" placeholder="Tìm theo số hiệu, thành phố, hãng bay…">
    <select name="category"><option value="">Tất cả loại (điểm đến)</option>
        <?php foreach ($cats as $c): ?><option value="<?= $c['airport_id'] ?>" <?= $fl['category'] == $c['airport_id'] ? 'selected' : '' ?>><?= h($c['city']) ?> (<?= h($c['code']) ?>)</option><?php endforeach; ?></select>
    <select name="airline"><option value="">Tất cả hãng</option>
        <?php foreach ($airlines as $a): ?><option value="<?= $a['airline_id'] ?>" <?= $fl['airline'] == $a['airline_id'] ? 'selected' : '' ?>><?= h($a['name']) ?></option><?php endforeach; ?></select>
    <button class="btn btn-dark" type="submit">Tìm kiếm</button>
    <?php if ($fl['q'] !== '' || $fl['category'] || $fl['airline']): ?><a class="btn btn-outline" href="products.php">Xoá lọc</a><?php endif; ?>
</form>
<div class="table-wrap">
<?php if (!$rows): ?><div class="empty">Không tìm thấy chuyến bay nào.</div><?php else: ?>
<table>
    <tr><th>ID</th><th>Chuyến bay</th><th>Hãng</th><th>Hành trình</th><th>Khởi hành</th><th class="num">Giá vé</th><th class="num">Chỗ</th><th></th></tr>
    <?php foreach ($rows as $r): ?>
    <tr>
        <td class="muted"><?= $r['flight_id'] ?></td>
        <td><span class="code"><?= h($r['flight_no']) ?></span></td>
        <td><?= h($r['airline_name']) ?></td>
        <td><?= h($r['origin_city']) ?> → <b><?= h($r['dest_city']) ?></b></td>
        <td><?= h(formatDateTime($r['depart_time'])) ?></td>
        <td class="num"><?= formatVnd($r['price']) ?></td>
        <td class="num"><?= (int) $r['seats_left'] === 0 ? badge('Hết', 'red') : ((int) $r['seats_left'] <= 10 ? badge((string) $r['seats_left'], 'amber') : (int) $r['seats_left']) ?></td>
        <td class="actions">
            <a class="btn btn-outline btn-sm" href="product-form.php?id=<?= $r['flight_id'] ?>">Sửa</a>
            <?= deleteForm('product-delete.php', (int) $r['flight_id'], 'Xoá chuyến bay ' . $r['flight_no'] . '?') ?>
        </td>
    </tr>
    <?php endforeach; ?>
</table>
<?php endif; ?>
</div>
<?php renderPager($total, $page, 'products.php'); ?>
<?php require_once 'includes/footer.php'; ?>
