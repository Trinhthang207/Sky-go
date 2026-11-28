<?php
// admin/orders.php — QUẢN LÝ ĐƠN HÀNG: danh sách + tìm kiếm + lọc trạng thái / thanh toán
$pageTitle = 'Quản lý đơn hàng'; $activeNav = 'orders';
require_once 'includes/header.php';

$m = new AdminOrder($pdo);
$fl = ['q' => trim($_GET['q'] ?? ''), 'status' => $_GET['status'] ?? '', 'pay' => $_GET['pay'] ?? ''];
$page = pageNum();
$total = $m->count($fl);
$rows = $m->search($fl, PER_PAGE, ($page - 1) * PER_PAGE);
?>
<div class="page-head"><div class="sub">Tổng: <b><?= $total ?></b> đơn hàng</div></div>
<form class="toolbar" method="get">
    <input type="search" name="q" value="<?= h($fl['q']) ?>" placeholder="Tìm theo mã đơn, tên/email khách, số hiệu chuyến bay…">
    <select name="status"><option value="">Mọi trạng thái đơn</option>
        <?php foreach (AdminOrder::STATUS as $k => $v): ?><option value="<?= $k ?>" <?= $fl['status'] === $k ? 'selected' : '' ?>><?= h($v) ?></option><?php endforeach; ?></select>
    <select name="pay"><option value="">Mọi thanh toán</option>
        <option value="paid" <?= $fl['pay'] === 'paid' ? 'selected' : '' ?>>Đã thanh toán</option>
        <option value="unpaid" <?= $fl['pay'] === 'unpaid' ? 'selected' : '' ?>>Chưa thanh toán</option></select>
    <button class="btn btn-dark" type="submit">Lọc</button>
    <?php if ($fl['q'] !== '' || $fl['status'] !== '' || $fl['pay'] !== ''): ?><a class="btn btn-outline" href="orders.php">Xoá lọc</a><?php endif; ?>
</form>
<div class="table-wrap">
<?php if (!$rows): ?><div class="empty">Không tìm thấy đơn hàng nào.</div><?php else: ?>
<table>
    <tr><th>Mã</th><th>Khách hàng</th><th>Chuyến bay</th><th>Ngày đặt</th><th class="num">Tổng tiền</th><th>Đơn</th><th>Thanh toán</th><th></th></tr>
    <?php foreach ($rows as $o): ?>
    <tr>
        <td><a href="order-detail.php?id=<?= $o['booking_id'] ?>"><b>#<?= $o['booking_id'] ?></b></a></td>
        <td><?= h($o['full_name']) ?><div class="muted small"><?= h($o['email']) ?></div></td>
        <td><span class="code"><?= h($o['flight_no']) ?></span> <span class="small"><?= h($o['origin_code']) ?> → <?= h($o['dest_code']) ?></span></td>
        <td class="small"><?= h(formatDateTime($o['created_at'], 'd/m/Y H:i')) ?></td>
        <td class="num"><?= formatVnd($o['amount'] ?? $o['unit_price'] * max(1, (int) $o['pax'])) ?></td>
        <td><?= orderBadge($o['status']) ?></td>
        <td><?= payBadge($o['pay_status']) ?></td>
        <td class="actions">
            <a class="btn btn-outline btn-sm" href="order-detail.php?id=<?= $o['booking_id'] ?>">Chi tiết</a>
            <?= deleteForm('order-action.php', (int) $o['booking_id'], 'Xoá đơn hàng #' . $o['booking_id'] . ' cùng hành khách và thanh toán liên quan?', '<input type="hidden" name="do" value="delete">') ?>
        </td>
    </tr>
    <?php endforeach; ?>
</table>
<?php endif; ?>
</div>
<?php renderPager($total, $page, 'orders.php'); ?>
<?php require_once 'includes/footer.php'; ?>
