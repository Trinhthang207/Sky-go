<?php
/** Hiển thị 1 dòng chuyến bay (dùng ở products.php, index.php, product-detail.php) */
function renderFlightRow(array $f): void {
    $hrs = intdiv((int) $f['duration_min'], 60);
    $min = (int) $f['duration_min'] % 60;
    ?>
    <div class="flight-row">
        <div>
            <div class="flight-route">
                <div class="time-col"><div class="t"><?= h(formatDateTime($f['depart_time'], 'H:i')) ?></div><div class="c"><?= h($f['origin_code']) ?></div></div>
                <div class="path-line"><span class="dur"><?= $hrs ?>g <?= $min ?>p</span></div>
                <div class="time-col"><div class="t"><?= h(formatDateTime($f['arrive_time'], 'H:i')) ?></div><div class="c"><?= h($f['dest_code']) ?></div></div>
            </div>
            <div class="flight-meta"><?= h($f['airline_name']) ?> · <?= h($f['flight_no']) ?> · <?= h(formatDateTime($f['depart_time'], 'd/m/Y')) ?></div>
            <?php if ((int) $f['seats_left'] <= 0): ?>
                <span class="tag low">Hết chỗ</span>
            <?php elseif ((int) $f['seats_left'] <= 10): ?>
                <span class="tag low">Chỉ còn <?= (int) $f['seats_left'] ?> chỗ</span>
            <?php else: ?>
                <span class="tag">Còn <?= (int) $f['seats_left'] ?> chỗ</span>
            <?php endif; ?>
        </div>
        <div class="price-col">
            <div class="price"><?= formatVnd($f['price']) ?></div>
            <div class="unit">/ khách</div>
            <a href="product-detail.php?id=<?= (int) $f['flight_id'] ?>" class="btn btn-dark btn-sm" style="margin-top:8px">Xem chi tiết</a>
        </div>
    </div>
    <?php
}
