<?php
// cart.php — CHỨC NĂNG GIỎ HÀNG (thêm / cập nhật / xoá / tổng tiền)
$pageTitle = 'Giỏ hàng — SkyGo';
require_once 'includes/header.php';

$cart = new Cart($pdo);
$flash = ['ok' => true, 'message' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fid = (int) ($_POST['flight_id'] ?? 0);
    switch ($_POST['action'] ?? '') {
        case 'add':    $flash = $cart->add($fid, (int) ($_POST['qty'] ?? 1)); break;
        case 'update': $flash = $cart->update($fid, (int) ($_POST['qty'] ?? 0)); break;
        case 'remove': $flash = $cart->remove($fid); break;
        case 'clear':  $cart->clear(); $flash = ['ok' => true, 'message' => 'Đã xoá toàn bộ giỏ hàng.']; break;
    }
    $_SESSION['flash_cart'] = $flash;
    header('Location: cart.php'); exit;   // PRG: tránh gửi lại form khi F5
}
$flash = $_SESSION['flash_cart'] ?? null;
unset($_SESSION['flash_cart']);

$items = $cart->getItems();
$total = $cart->getTotal();
?>
<div class="container">
    <div class="page-head"><h1>Giỏ hàng của bạn</h1></div>
    <?php if ($flash && $flash['message']): ?>
        <div class="flash <?= $flash['ok'] ? 'flash-success' : 'flash-error' ?>"><?= h($flash['message']) ?></div>
    <?php endif; ?>

    <?php if (!$items): ?>
        <div class="cart-empty"><div class="icon">🛒</div><p>Giỏ hàng đang trống.</p>
            <a class="btn btn-dark" href="products.php">Tìm chuyến bay</a></div>
    <?php else: ?>
    <div class="cart-layout">
        <div>
            <?php foreach ($items as $it): ?>
            <div class="cart-item">
                <div class="thumb">✈</div>
                <div>
                    <h4><?= h($it['origin_city']) ?> → <?= h($it['dest_city']) ?></h4>
                    <div class="meta"><?= h($it['airline_name']) ?> · <?= h($it['flight_no']) ?> · <?= h(formatDateTime($it['depart_time'])) ?></div>
                    <div class="unit-price"><?= formatVnd($it['price']) ?> / khách</div>
                </div>
                <form method="post" style="display:flex;gap:6px;align-items:center">
                    <input type="hidden" name="action" value="update">
                    <input type="hidden" name="flight_id" value="<?= (int) $it['flight_id'] ?>">
                    <input type="number" name="qty" value="<?= $it['qty'] ?>" min="0" max="<?= Cart::MAX_QTY ?>" style="width:56px;padding:6px">
                    <button class="btn btn-outline btn-sm" type="submit">Cập nhật</button>
                </form>
                <div class="line-total"><?= formatVnd($it['line_total']) ?></div>
                <form method="post">
                    <input type="hidden" name="action" value="remove">
                    <input type="hidden" name="flight_id" value="<?= (int) $it['flight_id'] ?>">
                    <button class="remove" type="submit">Xoá</button>
                </form>
            </div>
            <?php endforeach; ?>
            <form method="post"><input type="hidden" name="action" value="clear">
                <button class="btn btn-outline btn-sm" type="submit">Xoá toàn bộ giỏ</button></form>
        </div>
        <aside class="cart-summary">
            <h3>Tóm tắt đơn hàng</h3>
            <div class="summary-row"><span>Số vé</span><span><?= cartCount() ?></span></div>
            <div class="summary-row"><span>Tạm tính</span><span><?= formatVnd($total) ?></span></div>
            <div class="summary-row total"><span>Tổng cộng</span><span><?= formatVnd($total) ?></span></div>
            <?php if (isLoggedIn()): ?>
                <button class="btn btn-primary btn-block" style="margin-top:16px" disabled title="Chức năng thanh toán nằm ngoài phạm vi bài này">Tiến hành đặt vé</button>
            <?php else: ?>
                <a class="btn btn-primary btn-block" style="margin-top:16px" href="login.php?redirect=cart.php">Đăng nhập để đặt vé</a>
            <?php endif; ?>
        </aside>
    </div>
    <?php endif; ?>
</div>
<?php require_once 'includes/footer.php'; ?>
