<?php
// products.php — CHỨC NĂNG SẢN PHẨM THEO LOẠI (chuyến bay theo danh mục điểm đến)
$pageTitle = 'Chuyến bay — SkyGo';
$activeNav = 'products';
require_once 'includes/header.php';
require_once 'includes/flight_row.php';

$catModel    = new Category($pdo);
$flightModel = new Flight($pdo);

$catId   = (int) ($_GET['cat'] ?? 0);
$filters = [
    'airline_id'     => (int) ($_GET['airline'] ?? 0),
    'only_available' => ($_GET['avail'] ?? '0') === '1',
    'sort'           => $_GET['sort'] ?? 'price_asc',
];

$category = $catId ? $catModel->findById($catId) : null;   // kiểm tra danh mục tồn tại
$notFound = $catId && !$category;
$flights  = $category ? $flightModel->getByCategory($catId, $filters) : [];
$airlines = $flightModel->getAirlines();
$allCats  = $catModel->getAll();
?>
<div class="container">
    <div class="breadcrumb"><a href="index.php">Trang chủ</a> / <a href="category.php">Điểm đến</a><?= $category ? ' / ' . h($category['city']) : '' ?></div>

    <?php if (!$catId): ?>
        <div class="page-head"><h1>Chọn điểm đến</h1><p>Vui lòng chọn một danh mục để xem chuyến bay.</p></div>
        <div class="grid-3" style="margin-top:20px">
            <?php foreach ($allCats as $c): ?>
                <a class="card" href="products.php?cat=<?= (int) $c['airport_id'] ?>"><div class="body"><h3><?= h($c['city']) ?></h3><p><?= (int) $c['total_flights'] ?> chuyến bay</p></div></a>
            <?php endforeach; ?>
        </div>
    <?php elseif ($notFound): ?>
        <div class="empty-state"><h2>Không tìm thấy danh mục</h2><a class="btn btn-dark" href="category.php">Về trang danh mục</a></div>
    <?php else: ?>
        <div class="page-head">
            <h1>Chuyến bay đến <?= h($category['city']) ?></h1>
            <p><?= h($category['name']) ?> (<?= h($category['code']) ?>) · <?= count($flights) ?> chuyến phù hợp</p>
        </div>
        <div class="listing-layout">
            <form class="filters" method="get">
                <input type="hidden" name="cat" value="<?= $catId ?>">
                <div class="filter-group"><h4>Hãng bay</h4>
                    <select name="airline" style="width:100%;padding:8px">
                        <option value="0">Tất cả hãng</option>
                        <?php foreach ($airlines as $a): ?>
                            <option value="<?= (int) $a['airline_id'] ?>" <?= $filters['airline_id'] === (int) $a['airline_id'] ? 'selected' : '' ?>><?= h($a['name']) ?></option>
                        <?php endforeach; ?>
                    </select></div>
                <div class="filter-group"><h4>Sắp xếp</h4>
                    <select name="sort" style="width:100%;padding:8px">
                        <option value="price_asc"  <?= $filters['sort'] === 'price_asc' ? 'selected' : '' ?>>Giá thấp → cao</option>
                        <option value="price_desc" <?= $filters['sort'] === 'price_desc' ? 'selected' : '' ?>>Giá cao → thấp</option>
                        <option value="time_asc"   <?= $filters['sort'] === 'time_asc' ? 'selected' : '' ?>>Giờ bay sớm nhất</option>
                    </select></div>
                <div class="filter-group"><label><input type="checkbox" name="avail" value="1" <?= $filters['only_available'] ? 'checked' : '' ?>> Chỉ hiện chuyến còn chỗ</label></div>
                <button class="btn btn-dark btn-block" type="submit">Áp dụng</button>
            </form>
            <div>
                <?php if (!$flights): ?>
                    <div class="empty-state">Không có chuyến bay phù hợp với bộ lọc.</div>
                <?php else: foreach ($flights as $f) { renderFlightRow($f); } endif; ?>
            </div>
        </div>
    <?php endif; ?>
</div>
<?php require_once 'includes/footer.php'; ?>
