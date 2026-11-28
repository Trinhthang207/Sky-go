<?php
// index.php — CHỨC NĂNG TRANG CHỦ SITE NGƯỜI DÙNG
$pageTitle = 'SkyGo — Đặt vé máy bay giá tốt';
$activeNav = 'home';
require_once 'includes/header.php';
require_once 'includes/flight_row.php';

$categories = (new Category($pdo))->getFeatured(6);
$flights    = (new Flight($pdo))->getFeatured(5);
$allCats    = (new Category($pdo))->getAll();
?>
<section class="hero">
    <div class="container">
        <h1>Khám phá Việt Nam cùng SkyGo</h1>
        <p class="lead">Vé máy bay giá tốt đến các điểm đến yêu thích.</p>
    </div>
</section>
<div class="container">
    <form class="search-widget" method="get" action="products.php">
        <div class="search-grid">
            <div class="field"><label>Điểm đến</label>
                <select name="cat">
                    <?php foreach ($allCats as $c): ?>
                        <option value="<?= (int) $c['airport_id'] ?>"><?= h($c['city']) ?> (<?= h($c['code']) ?>)</option>
                    <?php endforeach; ?>
                </select></div>
            <div class="field"><label>Hãng bay</label>
                <select name="airline"><option value="0">Tất cả</option>
                    <?php foreach ((new Flight($pdo))->getAirlines() as $a): ?>
                        <option value="<?= (int) $a['airline_id'] ?>"><?= h($a['name']) ?></option>
                    <?php endforeach; ?>
                </select></div>
            <div class="field"><label>Sắp xếp</label>
                <select name="sort"><option value="price_asc">Giá thấp nhất</option><option value="time_asc">Giờ sớm nhất</option></select></div>
            <div class="field"><label>Tình trạng</label>
                <select name="avail"><option value="0">Tất cả</option><option value="1">Còn chỗ</option></select></div>
            <button class="btn btn-primary" type="submit">Tìm chuyến bay</button>
        </div>
    </form>

    <div class="section-title"><h2>Điểm đến nổi bật</h2><a href="category.php">Xem tất cả →</a></div>
    <div class="grid-3">
        <?php foreach ($categories as $c): ?>
            <a class="cat-card" href="products.php?cat=<?= (int) $c['airport_id'] ?>">
                <div class="thumb" style="background-image:url('assets/img/<?= h($c['code']) ?>.jpg')"></div>
                <div class="overlay"></div>
                <div class="info"><h3><?= h($c['city']) ?></h3>
                    <span><?= (int) $c['total_flights'] ?> chuyến · từ <?= formatVnd($c['min_price']) ?></span></div>
            </a>
        <?php endforeach; ?>
    </div>

    <div class="section-title"><h2>Chuyến bay giá tốt</h2><a href="products.php">Xem tất cả →</a></div>
    <?php foreach ($flights as $f) { renderFlightRow($f); } ?>
</div>
<?php require_once 'includes/footer.php'; ?>
