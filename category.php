<?php
// category.php — CHỨC NĂNG TRANG DANH MỤC (danh mục = điểm đến)
$pageTitle = 'Điểm đến — SkyGo';
$activeNav = 'category';
require_once 'includes/header.php';

$keyword    = trim($_GET['q'] ?? '');
$categories = (new Category($pdo))->getAll($keyword);   // phương thức getAll()
?>
<div class="container">
    <div class="page-head">
        <h1>Danh mục điểm đến</h1>
        <p>Chọn điểm đến để xem các chuyến bay phù hợp.</p>
    </div>
    <form method="get" style="display:flex;gap:10px;margin:14px 0 22px;max-width:480px">
        <input name="q" value="<?= h($keyword) ?>" placeholder="Tìm thành phố hoặc mã sân bay…"
               style="flex:1;padding:10px 12px;border:1px solid var(--line);border-radius:6px">
        <button class="btn btn-dark" type="submit">Tìm</button>
    </form>
    <?php if (!$categories): ?>
        <div class="empty-state">Không tìm thấy điểm đến nào phù hợp.</div>
    <?php else: ?>
    <div class="grid-3">
        <?php foreach ($categories as $c): ?>
            <a class="card" href="products.php?cat=<?= (int) $c['airport_id'] ?>">
                <div class="thumb" style="background-image:url('assets/img/<?= h($c['code']) ?>.jpg')"></div>
                <div class="body">
                    <h3><?= h($c['city']) ?> <small style="color:var(--muted)">(<?= h($c['code']) ?>)</small></h3>
                    <p><?= h($c['name']) ?></p>
                    <div class="price">
                        <?= (int) $c['total_flights'] > 0
                            ? (int) $c['total_flights'] . ' chuyến · từ ' . formatVnd($c['min_price'])
                            : 'Chưa có chuyến bay' ?>
                    </div>
                </div>
            </a>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</div>
<?php require_once 'includes/footer.php'; ?>
