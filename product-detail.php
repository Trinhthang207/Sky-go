<?php
// product-detail.php — CHỨC NĂNG CHI TIẾT SẢN PHẨM (chi tiết chuyến bay)
$pageTitle = 'Chi tiết chuyến bay — SkyGo';
require_once 'includes/header.php';
require_once 'includes/flight_row.php';

$flightModel = new Flight($pdo);
$f = $flightModel->getById((int) ($_GET['id'] ?? 0));
?>
<div class="container">
<?php if (!$f): ?>
    <div class="empty-state"><h2>Không tìm thấy chuyến bay</h2><a class="btn btn-dark" href="products.php">Quay lại</a></div>
<?php else:
    $related = $flightModel->getRelated((int) $f['destination_id'], (int) $f['flight_id'], 3);
    $soldOut = (int) $f['seats_left'] <= 0;
    $max = min(Cart::MAX_QTY, (int) $f['seats_left']); ?>
    <div class="breadcrumb"><a href="index.php">Trang chủ</a> / <a href="products.php?cat=<?= (int) $f['destination_id'] ?>"><?= h($f['dest_city']) ?></a> / <?= h($f['flight_no']) ?></div>
    <div class="ticket">
        <div class="ticket-main">
            <h1><?= h($f['airline_name']) ?> · <?= h($f['flight_no']) ?></h1>
            <div class="sub"><?= h($f['origin_city']) ?> → <?= h($f['dest_city']) ?></div>
            <div class="ticket-route">
                <div><div class="city"><?= h(formatDateTime($f['depart_time'], 'H:i')) ?></div><div class="code"><?= h($f['origin_code']) ?> · <?= h($f['origin_city']) ?></div></div>
                <div class="mid">✈ <?= intdiv((int) $f['duration_min'], 60) ?>g <?= (int) $f['duration_min'] % 60 ?>p · Bay thẳng</div>
                <div style="text-align:right"><div class="city"><?= h(formatDateTime($f['arrive_time'], 'H:i')) ?></div><div class="code"><?= h($f['dest_code']) ?> · <?= h($f['dest_city']) ?></div></div>
            </div>
            <div class="meta-grid">
                <div><span>Ngày bay</span><strong><?= h(formatDateTime($f['depart_time'], 'd/m/Y')) ?></strong></div>
                <div><span>Sân bay đi</span><strong><?= h($f['origin_name']) ?></strong></div>
                <div><span>Sân bay đến</span><strong><?= h($f['dest_name']) ?></strong></div>
                <div><span>Hãng bay</span><strong><?= h($f['airline_name']) ?></strong></div>
                <div><span>Mã chuyến</span><strong><?= h($f['flight_no']) ?></strong></div>
                <div><span>Chỗ còn lại</span><strong><?= $soldOut ? 'Hết chỗ' : (int) $f['seats_left'] ?></strong></div>
            </div>
        </div>
        <div class="ticket-divider"></div>
        <form class="ticket-side" method="post" action="cart.php">
            <div class="label">Giá vé / khách</div>
            <div class="price"><?= formatVnd($f['price']) ?></div>
            <input type="hidden" name="action" value="add">
            <input type="hidden" name="flight_id" value="<?= (int) $f['flight_id'] ?>">
            <?php if ($soldOut): ?>
                <button class="btn btn-block" disabled>Hết chỗ</button>
            <?php else: ?>
                <div class="qty-stepper">
                    <button type="button" onclick="stepQty(-1)">−</button>
                    <input id="qty" name="qty" value="1" min="1" max="<?= $max ?>" readonly>
                    <button type="button" onclick="stepQty(1)">+</button>
                </div>
                <button class="btn btn-primary btn-block" type="submit">Thêm vào giỏ hàng</button>
            <?php endif; ?>
        </form>
    </div>
    <?php if ($related): ?>
        <div class="section-title"><h2>Chuyến bay khác đến <?= h($f['dest_city']) ?></h2></div>
        <?php foreach ($related as $r) { renderFlightRow($r); } ?>
    <?php endif; ?>
    <script src="assets/js/main.js"></script>
<?php endif; ?>
</div>
<?php require_once 'includes/footer.php'; ?>
