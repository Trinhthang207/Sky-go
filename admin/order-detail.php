<?php
// admin/order-detail.php — CHI TIẾT ĐƠN HÀNG + cập nhật trạng thái đơn / thanh toán
$activeNav = 'orders';
require_once 'includes/bootstrap.php';
$m = new AdminOrder($pdo);
$id = (int) ($_GET['id'] ?? 0);
$o = $id ? $m->find($id) : null;
if (!$o) { flash('Đơn hàng không tồn tại.', 'err'); redirect('orders.php'); }
$pax = $m->passengers($id);
$pageTitle = 'Đơn hàng #' . $id;
require_once 'includes/header.php';
?>
<div class="page-head"><a class="btn btn-outline btn-sm" href="orders.php">← Danh sách đơn hàng</a>
    <?= deleteForm('order-action.php', $id, 'Xoá đơn hàng #' . $id . '?', '<input type="hidden" name="do" value="delete">') ?></div>
<div class="detail">
    <div class="card">
        <h2>Chuyến bay</h2>
        <dl class="kv">
            <dt>Số hiệu</dt><dd><span class="code"><?= h($o['flight_no']) ?></span> · <?= h($o['airline_name']) ?></dd>
            <dt>Hành trình</dt><dd><?= h($o['origin_city']) ?> (<?= h($o['origin_code']) ?>) → <?= h($o['dest_city']) ?> (<?= h($o['dest_code']) ?>)</dd>
            <dt>Khởi hành</dt><dd><?= h(formatDateTime($o['depart_time'])) ?></dd>
            <dt>Đến nơi</dt><dd><?= h(formatDateTime($o['arrive_time'])) ?></dd>
            <dt>Giá vé / khách</dt><dd><?= formatVnd($o['unit_price']) ?></dd>
        </dl>
    </div>
    <div class="card">
        <h2>Khách đặt vé</h2>
        <dl class="kv">
            <dt>Họ tên</dt><dd><a href="user-form.php?id=<?= $o['user_id'] ?>"><?= h($o['full_name']) ?></a></dd>
            <dt>Email</dt><dd><?= h($o['email']) ?></dd>
            <dt>Điện thoại</dt><dd><?= h($o['phone'] ?: '—') ?></dd>
            <dt>Ngày đặt</dt><dd><?= h(formatDateTime($o['created_at'], 'd/m/Y H:i')) ?></dd>
        </dl>
    </div>
    <div class="card">
        <h2>Trạng thái đơn hàng</h2>
        <p><?= orderBadge($o['status']) ?></p>
        <form method="post" action="order-action.php" style="display:flex;gap:8px;flex-wrap:wrap">
            <?= csrfField() ?><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="do" value="status">
            <select name="status" style="padding:9px 12px;border:1px solid var(--line);border-radius:8px;font:inherit">
                <?php foreach (AdminOrder::STATUS as $k => $v): ?><option value="<?= $k ?>" <?= $o['status'] === $k ? 'selected' : '' ?>><?= h($v) ?></option><?php endforeach; ?></select>
            <button class="btn btn-dark" type="submit">Cập nhật</button>
        </form>
    </div>
    <div class="card">
        <h2>Thanh toán</h2>
        <?php if ($o['payment_id']): ?>
        <dl class="kv">
            <dt>Phương thức</dt><dd><?= h($o['method']) ?></dd>
            <dt>Số tiền</dt><dd><b><?= formatVnd($o['amount']) ?></b></dd>
            <dt>Trạng thái</dt><dd><?= payBadge($o['pay_status']) ?></dd>
            <dt>Thanh toán lúc</dt><dd><?= $o['paid_at'] ? h(formatDateTime($o['paid_at'], 'd/m/Y H:i')) : '—' ?></dd>
        </dl>
        <form method="post" action="order-action.php" style="margin-top:14px">
            <?= csrfField() ?><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="do" value="payment">
            <input type="hidden" name="pay" value="<?= $o['pay_status'] === 'paid' ? 'unpaid' : 'paid' ?>">
            <button class="btn btn-outline" type="submit"><?= $o['pay_status'] === 'paid' ? 'Đánh dấu chưa thanh toán' : 'Đánh dấu đã thanh toán' ?></button>
        </form>
        <?php else: ?><p class="muted">Đơn này chưa có bản ghi thanh toán.</p><?php endif; ?>
    </div>
</div>
<div class="card" style="margin-top:18px">
    <h2>Hành khách (<?= count($pax) ?>)</h2>
    <?php if (!$pax): ?><div class="muted">Chưa có thông tin hành khách.</div><?php else: ?>
    <div style="overflow-x:auto"><table><tr><th>Họ tên</th><th>Số giấy tờ</th><th>Ngày sinh</th></tr>
    <?php foreach ($pax as $p): ?><tr><td><?= h($p['full_name']) ?></td><td><?= h($p['document_no'] ?: '—') ?></td><td><?= $p['dob'] ? h(formatDateTime($p['dob'], 'd/m/Y')) : '—' ?></td></tr><?php endforeach; ?>
    </table></div><?php endif; ?>
</div>
<?php require_once 'includes/footer.php'; ?>
