<?php
// admin/index.php — CHỨC NĂNG TRANG CHỦ QUẢN TRỊ
$pageTitle = 'Trang chủ quản trị'; $activeNav = 'dashboard';
require_once 'includes/header.php';

$dash   = new AdminDashboard($pdo);
$s      = $dash->stats();
$byStat = $dash->ordersByStatus();
$top    = $dash->topCategories();
$low    = $dash->lowSeats();
$recent = (new AdminOrder($pdo))->search([], 6, 0);
$maxSt  = max(1, max($byStat));
$maxTop = max(1, ...array_column($top, 'orders') ?: [1]);
?>
<div class="stats">
    <div class="stat"><span class="ic">💰</span><div><div class="v"><?= formatVnd($s['revenue']) ?></div><div class="l">Doanh thu đã thanh toán</div></div></div>
    <div class="stat t2"><span class="ic">🧾</span><div><div class="v"><?= $s['orders'] ?></div><div class="l">Đơn hàng (<?= $s['pending'] ?> chờ xác nhận)</div></div></div>
    <div class="stat t3"><span class="ic">✈️</span><div><div class="v"><?= $s['flights'] ?></div><div class="l">Chuyến bay · <?= $s['categories'] ?> điểm đến</div></div></div>
    <div class="stat t4"><span class="ic">👥</span><div><div class="v"><?= $s['users'] ?></div><div class="l">Khách hàng</div></div></div>
</div>

<div class="dash-grid">
    <div>
        <div class="card">
            <div class="page-head" style="margin-bottom:8px"><h2 style="margin:0">Đơn hàng mới nhất</h2><a class="btn btn-outline btn-sm" href="orders.php">Xem tất cả</a></div>
            <?php if (!$recent): ?><div class="empty">Chưa có đơn hàng.</div><?php else: ?>
            <div style="overflow-x:auto"><table>
                <tr><th>Mã</th><th>Khách hàng</th><th>Hành trình</th><th>Trạng thái</th></tr>
                <?php foreach ($recent as $o): ?>
                <tr>
                    <td><a href="order-detail.php?id=<?= $o['booking_id'] ?>"><b>#<?= $o['booking_id'] ?></b></a></td>
                    <td><?= h($o['full_name']) ?></td>
                    <td><?= h($o['origin_code']) ?> → <?= h($o['dest_code']) ?> <span class="muted small"><?= h($o['flight_no']) ?></span></td>
                    <td><?= orderBadge($o['status']) ?></td>
                </tr>
                <?php endforeach; ?>
            </table></div>
            <?php endif; ?>
        </div>
        <div class="card">
            <h2>Chuyến bay sắp hết chỗ (≤ 10)</h2>
            <?php if (!$low): ?><div class="muted">Không có chuyến bay nào sắp hết chỗ.</div><?php else: ?>
            <ul class="list-plain">
                <?php foreach ($low as $f): ?>
                <li><span><a href="product-form.php?id=<?= $f['flight_id'] ?>"><b><?= h($f['flight_no']) ?></b></a> · <?= h($f['oc']) ?> → <?= h($f['dc']) ?> · <span class="muted small"><?= h(formatDateTime($f['depart_time'], 'd/m H:i')) ?></span></span>
                    <?= $f['seats_left'] == 0 ? badge('Hết chỗ', 'red') : badge('Còn ' . $f['seats_left'], 'amber') ?></li>
                <?php endforeach; ?>
            </ul>
            <?php endif; ?>
        </div>
    </div>
    <div>
        <div class="card">
            <h2>Đơn hàng theo trạng thái</h2>
            <?php $cls = ['pending' => 'amber', 'confirmed' => 'green', 'cancelled' => 'red']; foreach ($byStat as $k => $n): ?>
            <div class="bar-row"><span><?= h(AdminOrder::STATUS[$k]) ?></span><div class="bar <?= $cls[$k] ?>"><i style="width:<?= round($n / $maxSt * 100) ?>%"></i></div><b><?= $n ?></b></div>
            <?php endforeach; ?>
        </div>
        <div class="card">
            <h2>Điểm đến được đặt nhiều nhất</h2>
            <?php foreach ($top as $t): ?>
            <div class="bar-row"><span><?= h($t['city']) ?></span><div class="bar"><i style="width:<?= round($t['orders'] / $maxTop * 100) ?>%"></i></div><b><?= $t['orders'] ?></b></div>
            <?php endforeach; ?>
        </div>
        <div class="card">
            <h2>Lối tắt</h2>
            <div style="display:flex;gap:8px;flex-wrap:wrap">
                <a class="btn btn-dark btn-sm" href="product-form.php">+ Thêm chuyến bay</a>
                <a class="btn btn-outline btn-sm" href="category-form.php">+ Thêm loại SP</a>
                <a class="btn btn-outline btn-sm" href="user-form.php">+ Thêm người dùng</a>
            </div>
        </div>
    </div>
</div>
<?php require_once 'includes/footer.php'; ?>
